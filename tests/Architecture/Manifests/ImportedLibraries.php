<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture\Manifests;

use JsonException;
use Symfony\Component\Finder\Finder;
use UnexpectedValueException;

/**
 * Compares the third-party libraries each asset workspace's built `dist/` imports with what its package.json declares
 * under `symfony.importmap`, which Flex and `sylament:install` copy into the application's importmap: a library a dist
 * file imports bare without that entry resolves nowhere, and one inlined into a dist file is a second module instance
 * `importmap:audit` never sees.
 */
final class ImportedLibraries
{
    /**
     * The bare specifiers a dist file imports without its package declaring them: Stimulus, which every package
     * declares and the equality leaves out on both sides, UX Live, which its own package declares, and Sylament's own
     * shared module, which support declares as a path entry.
     */
    private const array EXEMPT = ['@hotwired/stimulus', '@symfony/ux-live-component', '@sylament/support'];

    private const string PATH_PREFIX = 'path:';

    /**
     * @return list<string> the bare specifiers the module imports, statically, as a re-export, for its side effect or
     *                      dynamically, in the order they first appear
     */
    public static function specifiersIn(string $source): array
    {
        return array_values(array_filter(self::allSpecifiersIn($source), static fn (string $specifier): bool => 1 !== preg_match('#^(?:\.|/|[a-z][a-z0-9+.-]*:)#i', $specifier)));
    }

    /**
     * @return list<string> the relative specifiers the module imports, in the order they first appear
     */
    public static function relativeSpecifiersIn(string $source): array
    {
        return array_values(array_filter(self::allSpecifiersIn($source), static fn (string $specifier): bool => str_starts_with($specifier, '.')));
    }

    /**
     * @return array<string, list<string>> each package that has an asset workspace => the bare specifiers its dist
     *                                     imports
     *
     * @throws JsonException
     */
    public static function importedSpecifiers(string $packages): array
    {
        return array_map(self::importedBy(...), self::workspaces($packages));
    }

    /**
     * @return list<string> each library a package's dist imports that its `symfony.importmap` does not declare at a
     *                      range, and each range it declares that no dist file imports
     *
     * @throws JsonException
     */
    public static function importmapMismatches(string $packages): array
    {
        $mismatches = [];

        foreach (self::workspaces($packages) as $package => $assets) {
            $imported = array_values(array_diff(self::importedBy($assets), self::EXEMPT));
            $declared = array_keys(array_filter(self::importmap($assets), static fn (string $constraint): bool => !str_starts_with($constraint, self::PATH_PREFIX)));
            $declared = array_values(array_diff($declared, ['@hotwired/stimulus']));

            foreach (array_diff($imported, $declared) as $name) {
                $mismatches[] = "{$package} imports {$name}, which its symfony.importmap declares at no range";
            }

            foreach (array_diff($declared, $imported) as $name) {
                $mismatches[] = "{$package} declares {$name} under symfony.importmap, which no dist file imports";
            }
        }

        sort($mismatches);

        return $mismatches;
    }

    /**
     * @return list<string> each versioned constraint a package declares under `symfony.importmap` that is no caret
     *                      floor
     *
     * @throws JsonException
     */
    public static function nonCaretRanges(string $packages): array
    {
        $ranges = [];

        foreach (self::workspaces($packages) as $package => $assets) {
            foreach (self::importmap($assets) as $name => $constraint) {
                if (!str_starts_with($constraint, self::PATH_PREFIX) && !str_starts_with($constraint, '^')) {
                    $ranges[] = "{$package} declares {$name} at {$constraint}";
                }
            }
        }

        sort($ranges);

        return $ranges;
    }

    /**
     * @return list<string> each name two packages declare under `symfony.importmap` at different constraints
     *
     * @throws JsonException
     */
    public static function conflictingRanges(string $packages): array
    {
        $declarations = [];

        foreach (self::workspaces($packages) as $package => $assets) {
            foreach (self::importmap($assets) as $name => $constraint) {
                $declarations[$name][$package] = $constraint;
            }
        }

        $conflicts = [];

        foreach ($declarations as $name => $byPackage) {
            if (count(array_unique($byPackage)) > 1) {
                $conflicts[] = "{$name}: " . implode(', ', array_map(static fn (string $package, string $constraint): string => "{$package} {$constraint}", array_keys($byPackage), $byPackage));
            }
        }

        sort($conflicts);

        return $conflicts;
    }

    /**
     * @return list<string> each third-party name a package declares under `symfony.importmap` as a `path:` entry
     *
     * @throws JsonException
     */
    public static function thirdPartyPathEntries(string $packages): array
    {
        $entries = [];

        foreach (self::workspaces($packages) as $package => $assets) {
            foreach (self::importmap($assets) as $name => $constraint) {
                if (str_starts_with($constraint, self::PATH_PREFIX) && !str_starts_with($name, '@sylament/')) {
                    $entries[] = "{$package} declares {$name} as {$constraint}";
                }
            }
        }

        sort($entries);

        return $entries;
    }

    /**
     * @return list<string> each dist JavaScript file that carries a licence banner, relative to the packages directory
     */
    public static function bannerCarriers(string $packages): array
    {
        $carriers = [];

        foreach (self::workspaces($packages) as $assets) {
            foreach (self::distFiles($assets) as $path => $source) {
                if (str_contains($source, '/*!') || str_contains($source, '@license')) {
                    $carriers[] = mb_substr($path, mb_strlen($packages) + 1);
                }
            }
        }

        sort($carriers);

        return $carriers;
    }

    /**
     * @return array<string, string> each package that has an asset workspace => that workspace's directory
     *
     * @throws UnexpectedValueException when no package has an asset workspace, so every scan would pass vacuously
     */
    public static function workspaces(string $packages): array
    {
        $workspaces = [];

        foreach (glob("{$packages}/*/assets/package.json") ?: [] as $manifest) {
            $workspaces[basename(dirname($manifest, 2))] = dirname($manifest);
        }

        if ([] === $workspaces) {
            throw new UnexpectedValueException("No package under {$packages} has an assets/package.json.");
        }

        ksort($workspaces);

        return $workspaces;
    }

    /**
     * @return list<string>
     */
    private static function importedBy(string $assets): array
    {
        $specifiers = [];

        foreach (self::distFiles($assets) as $source) {
            $specifiers = [...$specifiers, ...self::specifiersIn($source)];
        }

        return array_values(array_unique($specifiers));
    }

    /**
     * @return array<string, string> each dist JavaScript file's path => its source
     *
     * @throws UnexpectedValueException when the workspace's src/ holds TypeScript but its dist/ no JavaScript, which
     *                                  would compare nothing
     */
    public static function distFiles(string $assets): array
    {
        $files = [];

        if (is_dir("{$assets}/dist")) {
            foreach (Finder::create()->files()->in("{$assets}/dist")->name('*.js')->sortByName() as $file) {
                $files[$file->getPathname()] = $file->getContents();
            }
        }

        if ([] === $files && is_dir("{$assets}/src") && Finder::create()->files()->in("{$assets}/src")->name('*.ts')->hasResults()) {
            throw new UnexpectedValueException("{$assets} has no built JavaScript in dist/: run pnpm build.");
        }

        return $files;
    }

    /**
     * @return list<string> every specifier the module imports, statically, as a re-export, for its side effect or
     *                      dynamically, in the order they first appear
     */
    private static function allSpecifiersIn(string $source): array
    {
        preg_match_all('/\b(?:import\s*\(\s*|import\s*|from\s*)(["\'])([^"\'\s]+)\1/', $source, $matches);

        return array_values(array_unique($matches[2]));
    }

    /**
     * @return array<string, string> each name the workspace declares under `symfony.importmap` => its constraint
     *
     * @throws JsonException
     */
    private static function importmap(string $assets): array
    {
        $manifest = PackageManifest::read("{$assets}/package.json");
        $symfony = $manifest['symfony'] ?? [];
        $importmap = is_array($symfony) ? $symfony['importmap'] ?? [] : [];

        if (!is_array($importmap)) {
            throw new UnexpectedValueException("{$assets}/package.json declares a symfony.importmap that is no object.");
        }

        $entries = [];

        foreach ($importmap as $name => $constraint) {
            if (!is_string($name) || !is_string($constraint)) {
                throw new UnexpectedValueException("{$assets}/package.json declares a symfony.importmap entry that is no name and string constraint.");
            }

            $entries[$name] = $constraint;
        }

        return $entries;
    }
}
