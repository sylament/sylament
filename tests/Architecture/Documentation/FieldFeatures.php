<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture\Documentation;

use Closure;
use Sylament\Forms\Components\Field;
use Sylament\Schemas\Components\Contracts\HasValidationConstraints;
use Sylament\Tests\Infrastructure\ComponentRegistry;
use Sylament\Website\Page\FieldFeatures as FieldFeatureTags;
use Sylament\Website\Page\PageParser;

/**
 * Reads the forms docs for the field-features scan: the `##` sections of Field features and Validation against the
 * compiler's section map (`Sylament\Website\Page\FieldFeatures`), the fields each mapped section names, and the
 * component each field's page names.
 */
final class FieldFeatures
{
    public static function sourceRoot(): string
    {
        return DocumentationFiles::repositoryRoot() . '/docs/public';
    }

    /**
     * @return array<string, string> the markdown of each page a group's common section is on, by its path under `docs/public/`
     */
    public static function sectionPages(): array
    {
        $pages = [];

        foreach (FieldFeatureTags::GROUPS as ['target' => $target]) {
            $page = explode('#', $target, 2)[0];
            $pages[$page] = (string) file_get_contents(self::sourceRoot() . '/' . $page);
        }

        return $pages;
    }

    /**
     * The registered fields that have the trait, through their parents included, or that are the class.
     *
     * @param class-string $traitOrClass
     *
     * @return list<string> short class names, sorted
     */
    public static function fieldsWith(string $traitOrClass): array
    {
        $fields = trait_exists($traitOrClass)
            ? array_keys(array_filter(ComponentRegistry::componentsUsing($traitOrClass), static fn(string $class): bool => is_subclass_of($class, Field::class)))
            : array_keys(array_filter(self::fields(), static fn(string $class): bool => is_a($class, $traitOrClass, true)));
        sort($fields);

        return $fields;
    }

    /**
     * Read through `Field`'s contract, which only fields implement among the registered components.
     *
     * @return array<string, class-string> every registered field, by short class name
     */
    public static function fields(): array
    {
        return array_filter(ComponentRegistry::componentsImplementing(HasValidationConstraints::class), static fn(string $class): bool => is_subclass_of($class, Field::class));
    }

    /**
     * @return array<class-string, string> each registered field whose kebab-case page exists under `docs/public/forms/`,
     *                                     with the page's path under `docs/public/`
     */
    public static function fieldPages(): array
    {
        $pages = [];

        foreach (self::fields() as $field => $class) {
            $path = 'forms/' . mb_strtolower((string) preg_replace('/(?<!^)[A-Z]/', '-$0', $field)) . '.md';

            if (is_file(self::sourceRoot() . '/' . $path)) {
                $pages[$class] = $path;
            }
        }

        return $pages;
    }

    /**
     * The component a page names in its frontmatter, as the compiler reads it.
     *
     * @param string $path under `docs/public/`
     */
    public static function componentOf(string $path): ?string
    {
        return new PageParser()->parse(self::sourceRoot(), $path)->component;
    }

    /**
     * Where a section's fields differ from the code: every section is either a group's common
     * section or one the map names, and for each trait or class of a mapped section, the first line that names its
     * method names, as inline code, exactly the fields that have it, or, when it reads "Every Sylament field except", exactly
     * the fields that lack it.
     *
     * @param array<string, array{label: string, traits: array<class-string, string>}> $sections
     * @param list<string>                        $common     each group's common section, as `<page>#<anchor>`
     * @param array<string, string>               $pages      the markdown of each page, by its path under `docs/public/`
     * @param Closure(class-string): list<string> $fieldsWith
     * @param list<string>                        $fields     every registered field's short class name
     *
     * @return list<string>
     */
    public static function sectionMismatches(array $sections, array $common, array $pages, Closure $fieldsWith, array $fields): array
    {
        $mismatches = [];

        foreach ($pages as $page => $markdown) {
            preg_match_all('/^## (.+)$/m', $markdown, $headings);

            foreach ($headings[1] as $heading) {
                $target = $page . '#' . DocumentationFiles::slug($heading);

                if (! isset($sections[$target]) && ! in_array($target, $common, true)) {
                    $mismatches[] = "{$target}: neither a group's common section nor one the map names";
                }
            }
        }

        foreach ($common as $target) {
            [$page, $anchor] = explode('#', $target, 2);

            if (self::section($pages[$page] ?? '', $anchor) === null) {
                $mismatches[] = "{$target}: no such section";
            }
        }

        foreach ($sections as $target => ['traits' => $traits]) {
            [$page, $anchor] = explode('#', $target, 2);
            $section = self::section($pages[$page] ?? '', $anchor);

            if ($section === null) {
                $mismatches[] = "{$target}: no such section";

                continue;
            }

            foreach ($traits as $trait => $method) {
                $line = array_find(explode("\n", $section), static fn(string $line): bool => str_contains($line, "`{$method}`"));
                $named = $line === null ? [] : self::classNames($line);

                if ($line !== null && str_contains($line, 'Every Sylament field except ')) {
                    $named = array_values(array_diff($fields, $named));
                    sort($named);
                }

                $expected = $fieldsWith($trait);

                if ($named !== $expected) {
                    $mismatches[] = sprintf('%s: the line naming `%s` names [%s], the code gives it to [%s]', $target, $method, implode(', ', $named), implode(', ', $expected));
                }
            }
        }

        return $mismatches;
    }

    /**
     * Where a field page does not name its field as its `component`, from which the compiler writes its feature tags.
     *
     * @param array<class-string, string> $fieldPages  each field's page, by the field's class
     * @param Closure(string): ?string    $componentOf the component a page names, by its path
     *
     * @return list<string>
     */
    public static function componentMismatches(array $fieldPages, Closure $componentOf): array
    {
        $mismatches = [];

        foreach ($fieldPages as $field => $path) {
            $component = $componentOf($path);

            if ($component !== $field) {
                $mismatches[] = sprintf('%s: its component is %s, the page documents %s', $path, $component ?? 'missing', $field);
            }
        }

        return $mismatches;
    }

    /**
     * The lines of the `##` section whose anchor is the one given, up to the next `##`.
     */
    private static function section(string $markdown, string $anchor): ?string
    {
        foreach (preg_split('/^(?=## )/m', $markdown) ?: [] as $part) {
            if (str_starts_with($part, '## ') && DocumentationFiles::slug(mb_substr(strtok($part, "\n") ?: '', 3)) === $anchor) {
                return $part;
            }
        }

        return null;
    }

    /**
     * @return list<string> the class names a line writes as inline code, sorted
     */
    private static function classNames(string $line): array
    {
        preg_match_all('/`([A-Z][A-Za-z]+)`/', $line, $matches);
        $names = array_values(array_unique($matches[1]));
        sort($names);

        return $names;
    }
}
