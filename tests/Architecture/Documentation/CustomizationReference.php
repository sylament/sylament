<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture\Documentation;

use Closure;
use LogicException;
use PhpParser\Node\Stmt\ClassMethod;
use PhpParser\NodeFinder;
use PhpParser\NodeTraverser;
use PhpParser\NodeVisitor\NameResolver;
use PhpParser\ParserFactory;
use Sylament\Tests\Architecture\CaseExactPaths;
use Sylament\Tests\Architecture\Manifests\PackageManifest;
use Sylament\Tests\Architecture\Source\RenderHookNames;
use Sylament\Tests\Architecture\Source\ShippedSource;
use Sylament\Tests\Architecture\Styles\PaletteCopies;
use Sylament\Tests\Architecture\Templates\TemplateBlocks;
use Symfony\Component\Finder\Finder;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\UX\LiveComponent\Attribute\LiveAction;
use Twig\Environment;
use Twig\Source;
use UnexpectedValueException;

/**
 * Reads the reference tables of the customization pages, whose first column holds one name in backticks per row, and
 * the code that declares those names, for the scan that keeps the two in step: render-hook constants, blocks,
 * controller identifiers, live actions and tokens both ways, and classes and catalogue keys one way.
 */
final class CustomizationReference
{
    private const string PALETTE_TOKEN = '/^--sy-[a-z]+-\d+$/';

    /**
     * @param string $path under `docs/public/`, spelled as it is on disk
     */
    public static function page(string $path): string
    {
        $file = FieldFeatures::sourceRoot() . '/' . $path;
        $markdown = new CaseExactPaths()->exists($file) ? file_get_contents($file) : false;

        if ($markdown === false) {
            throw new UnexpectedValueException("Unable to read docs/public/{$path}.");
        }

        return $markdown;
    }

    /**
     * @return array<string, list<string>> each render-hook class's constant names, by short class name
     */
    public static function hookConstants(): array
    {
        $constants = [];

        foreach (array_keys(RenderHookNames::constants(RenderHookNames::packagesDirectory())) as $constant) {
            [$class, $name] = explode('::', $constant, 2) + ['', ''];
            $constants[$class][] = $name;
        }

        return $constants;
    }

    /**
     * @return array<string, list<string>> the blocks each package's shipped templates declare, by package directory
     *                                     name, without a tag's slot printed by its own block, which keeps the slot's
     *                                     name (`TemplateBlocks::SLOT_BLOCKS`) and is the tag's to document
     */
    public static function declaredBlocks(Environment $twig): array
    {
        $directory = TemplateBlocks::packagesDirectory();
        $blocks = [];

        foreach (TemplateBlocks::shipped() as $file) {
            $module = $twig->parse($twig->tokenize(new Source((string) file_get_contents("{$directory}/{$file}"), $file, "{$directory}/{$file}")));
            $package = explode('/', $file, 2)[0];
            $blocks[$package] = array_values(array_unique([...$blocks[$package] ?? [], ...array_diff(TemplateBlocks::declaredBlocks($module), TemplateBlocks::SLOT_BLOCKS[$file] ?? [])]));
        }

        return $blocks;
    }

    /**
     * Each identifier as StimulusBundle's `ControllersMapGenerator` names a package's controller: the manifest's `name`
     * without its `@`, `/` and the controller's key, with `_` turned into `-` and `/` into `--`.
     *
     * @return list<string> every controller identifier of a package's `assets/package.json` `symfony.controllers`, sorted
     *
     * @throws LogicException for a controller that sets its own `name`, which StimulusBundle registers in place of the derived one
     */
    public static function controllerIdentifiers(): array
    {
        $identifiers = [];

        foreach (glob(dirname(__DIR__, 3) . '/packages/*/assets/package.json') ?: [] as $path) {
            $manifest = PackageManifest::read($path);
            $symfony = $manifest['symfony'] ?? [];
            $controllers = is_array($symfony) ? $symfony['controllers'] ?? [] : [];

            if (!is_string($manifest['name'] ?? null) || !is_array($controllers)) {
                throw new UnexpectedValueException("{$path} holds no string `name` or no `symfony.controllers` object.");
            }

            foreach ($controllers as $key => $controller) {
                if (is_array($controller) && array_key_exists('name', $controller)) {
                    throw new LogicException("The controller {$key} of {$path} sets its own name, which the scan does not read.");
                }

                $identifiers[] = str_replace(['_', '/'], ['-', '--'], mb_substr($manifest['name'], 1) . '/' . $key);
            }
        }

        sort($identifiers);

        return $identifiers;
    }

    /**
     * @return list<string> the name of every method of a package's `src/` that carries `#[LiveAction]`, sorted
     */
    public static function liveActions(): array
    {
        $packagesDirectory = dirname(__DIR__, 3) . '/packages';
        $parser = new ParserFactory()->createForHostVersion();
        $names = [];

        foreach (ShippedSource::files() as $file) {
            $statements = $parser->parse((string) file_get_contents("{$packagesDirectory}/{$file}")) ?? [];
            new NodeTraverser(new NameResolver())->traverse($statements);

            foreach (new NodeFinder()->findInstanceOf($statements, ClassMethod::class) as $method) {
                foreach ($method->attrGroups as $group) {
                    foreach ($group->attrs as $attribute) {
                        if ($attribute->name->toString() === LiveAction::class) {
                            $names[] = $method->name->toString();
                        }
                    }
                }
            }
        }

        $names = array_values(array_unique($names));
        sort($names);

        return $names;
    }

    /**
     * @return list<string> every `--sy-` token support's `core.css` declares on `:root` in `@layer theme`, the palettes'
     *                      `--sy-<palette>-<shade>` excepted
     */
    public static function tokens(): array
    {
        if (preg_match('/@layer theme\s*\{\s*:root\s*\{(?<declarations>.*?)\}\s*\}/s', PaletteCopies::stylesheet('support', 'core.css'), $block) !== 1) {
            throw new UnexpectedValueException('No `@layer theme { :root { … } }` block in core.css.');
        }

        preg_match_all('/(?<![\w-])(--sy-[a-z0-9-]+)\s*:/', $block['declarations'], $matches);

        return self::withoutPalettes(array_values(array_unique($matches[1])));
    }

    /**
     * @return string every shipped template, PHP file, TypeScript file and stylesheet of the packages, one after another
     */
    public static function classSources(): string
    {
        $packagesDirectory = dirname(__DIR__, 3) . '/packages';
        $directories = [...glob($packagesDirectory . '/*/templates') ?: [], ...glob($packagesDirectory . '/*/src') ?: [], ...glob($packagesDirectory . '/*/assets/src') ?: []];
        $sources = '';

        foreach (Finder::create()->files()->in($directories)->name(['*.twig', '*.php', '*.ts', '*.css']) as $file) {
            $sources .= $file->getContents() . "\n";
        }

        return $sources;
    }

    /**
     * @return array<string, list<string>> the keys of every package's English catalogues, by domain
     */
    public static function catalogueKeys(): array
    {
        $loader = new YamlFileLoader();
        $keys = [];

        foreach (glob(dirname(__DIR__, 3) . '/packages/*/translations/*.en.yaml') ?: [] as $path) {
            if (preg_match('/^(?:validators\.en\.yaml|(?<domain>[a-z0-9-]+)\+intl-icu\.en\.yaml)$/', basename($path), $file) !== 1) {
                throw new LogicException("{$path} is not named <domain>+intl-icu.en.yaml or validators.en.yaml.");
            }

            $domain = ($file['domain'] ?? '') !== '' ? $file['domain'] : 'validators';
            $keys[$domain] = [...$keys[$domain] ?? [], ...array_map(strval(...), array_keys($loader->load($path, 'en', $domain)->all($domain)))];
        }

        return $keys;
    }

    /**
     * Where the `Constant` tables of the render-hooks page differ from the constants of the class each `##` section
     * names first, as a fully qualified name in backticks: the tables of a section, those of its `###`s included, list
     * exactly that class's constants, and a class no section names is reported whole.
     *
     * @param string                      $page      the page's path under `docs/public/`
     * @param array<string, list<string>> $constants each render-hook class's constant names, by short class name
     *
     * @return list<string>
     */
    public static function hookMismatches(string $page, string $markdown, array $constants): array
    {
        $mismatches = [];
        $named = [];

        foreach (self::listed($markdown, 'Constant') as ['anchor' => $anchor, 'text' => $text, 'names' => $names]) {
            $where = self::where($page, $anchor);

            if (preg_match('/`Sylament\\\\(?:\w+\\\\)+(\w+RenderHook)`/', $text, $class) !== 1 || !isset($constants[$class[1]])) {
                $mismatches[] = "{$where}: names no render-hook class whose constants its tables list";

                continue;
            }

            $named[$class[1]] = true;
            $mismatches = [...$mismatches, ...self::differences($where, $names, $constants[$class[1]], $class[1])];
        }

        foreach (array_keys(array_diff_key($constants, $named)) as $class) {
            $mismatches[] = "{$page}: no section names {$class}, so none lists its constants";
        }

        return $mismatches;
    }

    /**
     * Where the `Block` tables of the templates page differ from the blocks the templates declare, compared per
     * package: a `##` section's tables, those of its `###`s included and of a task section as of a reference one,
     * belong to the package of the first template the section names as `@Sylament<Pkg>/` or `<twig:Sylament<Pkg>:`;
     * a package's sections together list exactly the blocks its templates declare, save each block another page homes,
     * which the code still declares, no table lists and its home section names in backticks. A block named only in
     * prose is not listed.
     *
     * @param string                      $page     the page's path under `docs/public/`
     * @param array<string, list<string>> $declared each package's blocks, by package directory name
     * @param array<string, string>       $homes    each block another page homes, with its `<page>#<anchor>` under `docs/public/`
     * @param Closure(string): string     $pages    the markdown of a page, by its path under `docs/public/`
     *
     * @return list<string>
     */
    public static function blockMismatches(string $page, string $markdown, array $declared, array $homes, Closure $pages): array
    {
        $mismatches = [];
        $listed = [];

        foreach (self::listed($markdown, 'Block') as ['anchor' => $anchor, 'text' => $text, 'names' => $names]) {
            $where = self::where($page, $anchor);
            $package = preg_match('/(?:@!?|<twig:)Sylament(\w+)[\/:]/', $text, $match) === 1 ? mb_strtolower($match[1]) : '';

            if (!isset($declared[$package])) {
                $mismatches[] = "{$where}: names no template of a package before its first block";

                continue;
            }

            $listed[$package] = [...$listed[$package] ?? [], ...$names];

            foreach (array_diff($names, $declared[$package]) as $name) {
                $mismatches[] = "{$where}: lists `{$name}`, which the {$package} templates lack";
            }
        }

        foreach ($declared as $package => $blocks) {
            foreach (array_diff($blocks, $listed[$package] ?? [], array_keys($homes)) as $block) {
                $mismatches[] = "{$page}: lacks `{$block}` of the {$package} templates";
            }
        }

        return [...$mismatches, ...self::homeMismatches($page, array_merge([], ...array_values($listed)), array_merge([], ...array_values($declared)), $homes, $pages)];
    }

    /**
     * Where the `Identifier` tables of a page differ from the identifiers StimulusBundle registers.
     *
     * @param string       $page        the page's path under `docs/public/`
     * @param list<string> $identifiers
     *
     * @return list<string>
     */
    public static function identifierMismatches(string $page, string $markdown, array $identifiers): array
    {
        return self::pageMismatches($page, $markdown, 'Identifier', $identifiers, "the packages' controllers");
    }

    /**
     * Where the `Live action` tables of a page differ from the `#[LiveAction]` methods, each listed name read without
     * its `()`: the tables list every live action save those another page homes, each of which is still a live action,
     * is in no table and its home section names in backticks.
     *
     * @param string                  $page        the page's path under `docs/public/`
     * @param list<string>            $liveActions
     * @param array<string, string>   $homes       each live action another page homes, with its `<page>#<anchor>` under `docs/public/`
     * @param Closure(string): string $pages       the markdown of a page, by its path under `docs/public/`
     *
     * @return list<string>
     */
    public static function liveActionMismatches(string $page, string $markdown, array $liveActions, array $homes, Closure $pages): array
    {
        $listed = [];
        $mismatches = [];

        foreach (self::listed($markdown, 'Live action') as ['anchor' => $anchor, 'names' => $names]) {
            $names = array_map(static fn(string $name): string => (string) preg_replace('/\(\)$/', '', $name), $names);
            $listed = [...$listed, ...$names];
            $where = self::where($page, $anchor);

            foreach (array_diff($names, $liveActions) as $name) {
                $mismatches[] = "{$where}: lists `{$name}()`, which no #[LiveAction] method is";
            }
        }

        foreach (array_diff($liveActions, $listed, array_keys($homes)) as $name) {
            $mismatches[] = "{$page}: lacks the live action `{$name}()`";
        }

        return [...$mismatches, ...self::homeMismatches($page, $listed, $liveActions, $homes, $pages)];
    }

    /**
     * Where the tokens a page names differ from those `core.css` declares: every code span outside a fenced block that
     * is one whole `--sy-` name, in a table or in prose, since a section of one token names it without a table, a
     * family written with `<…>` and the palettes' `--sy-<palette>-<shade>` excepted.
     *
     * @param string       $page   the page's path under `docs/public/`
     * @param list<string> $tokens
     *
     * @return list<string>
     */
    public static function tokenMismatches(string $page, string $markdown, array $tokens): array
    {
        preg_match_all('/`(--sy-[a-z0-9-]+)`/', self::withoutFences($markdown), $matches);

        return self::differences($page, self::withoutPalettes(array_values(array_unique($matches[1]))), $tokens, "core.css's theme `:root`");
    }

    /**
     * Where a page names a class no shipped file writes: every code span outside a fenced block that is `sy` or starts
     * with `sy-` occurs in the sources as a whole class, and a family or a prefix (a span holding `<…>` or `*`, or
     * ending in `-`) occurs by its stem, the text before the placeholder.
     *
     * @param string $page the page's path under `docs/public/`
     *
     * @return list<string>
     *
     * @throws LogicException for a page that names no class, on which the scan would pass on nothing
     */
    public static function classMismatches(string $page, string $markdown, string $sources): array
    {
        $mismatches = [];
        $seen = [];

        foreach (self::sections($markdown) as ['anchor' => $anchor, 'text' => $text]) {
            preg_match_all('/`(sy(?:-[^`\s]*)?)`/', $text, $matches);

            foreach (array_diff(array_unique($matches[1]), array_keys($seen)) as $name) {
                $seen[$name] = true;
                $stem = preg_split('/[<*]/', $name)[0] ?? $name;
                $pattern = $stem !== $name || str_ends_with($name, '-')
                    ? '/(?<![\w-])' . preg_quote($stem, '/') . '/'
                    : '/(?<![\w-])' . preg_quote($name, '/') . '(?![\w-])/';

                if (preg_match($pattern, $sources) !== 1) {
                    $mismatches[] = self::where($page, $anchor) . ": names `{$name}`, which no shipped template, PHP, TypeScript or stylesheet file writes";
                }
            }
        }

        if ($seen === []) {
            throw new LogicException("{$page} names no `sy-` class, so the scan would pass on nothing.");
        }

        return $mismatches;
    }

    /**
     * Where a page lists a key its section's domain lacks: a `##` section holding a `Key` or `Message id` table names
     * its domain in its first "`<domain>` domain", and every name of those tables is a key of that domain's English
     * catalogues.
     *
     * @param string                      $page       the page's path under `docs/public/`
     * @param array<string, list<string>> $catalogues each domain's keys
     *
     * @return list<string>
     *
     * @throws LogicException for a page that lists no key, on which the scan would pass on nothing
     */
    public static function keyMismatches(string $page, string $markdown, array $catalogues): array
    {
        $mismatches = [];
        $listed = 0;

        foreach (self::sections($markdown) as ['anchor' => $anchor, 'text' => $text]) {
            $keys = [...self::tableNames($text, 'Key'), ...self::tableNames($text, 'Message id')];

            if ($keys === []) {
                continue;
            }

            $listed += count($keys);
            $where = self::where($page, $anchor);
            $domain = preg_match('/`([a-z][a-z-]*)` domain\b/', $text, $match) === 1 ? $match[1] : '';

            if (!isset($catalogues[$domain])) {
                $mismatches[] = "{$where}: names no domain a catalogue holds before its keys";

                continue;
            }

            foreach (array_diff($keys, $catalogues[$domain]) as $key) {
                $mismatches[] = "{$where}: lists `{$key}`, which the {$domain} domain lacks";
            }
        }

        if ($listed === 0) {
            throw new LogicException("{$page} lists no key, so the scan would pass on nothing.");
        }

        return $mismatches;
    }

    /**
     * Compares the names of every table of a kind on a page with the names the code declares, reporting a stale name at
     * its section and a missing one at the page.
     *
     * @param list<string> $declared
     *
     * @return list<string>
     */
    private static function pageMismatches(string $page, string $markdown, string $kind, array $declared, string $source): array
    {
        $listed = [];
        $mismatches = [];

        foreach (self::listed($markdown, $kind) as ['anchor' => $anchor, 'names' => $names]) {
            $listed = [...$listed, ...$names];

            foreach (array_diff($names, $declared) as $name) {
                $mismatches[] = self::where($page, $anchor) . ": lists `{$name}`, which {$source} lack";
            }
        }

        foreach (array_diff($declared, $listed) as $name) {
            $mismatches[] = "{$page}: lacks `{$name}` of {$source}";
        }

        return $mismatches;
    }

    /**
     * @param list<string> $listed
     * @param list<string> $declared
     *
     * @return list<string> each listed name the code lacks, then each declared name the page lacks
     */
    private static function differences(string $where, array $listed, array $declared, string $source): array
    {
        return [
            ...array_map(static fn(string $name): string => "{$where}: lists `{$name}`, which {$source} lacks", array_values(array_diff($listed, $declared))),
            ...array_map(static fn(string $name): string => "{$where}: lacks `{$name}` of {$source}", array_values(array_diff($declared, $listed))),
        ];
    }

    /**
     * @param list<string>            $listed   the names the page's tables list
     * @param list<string>            $declared the names the code declares
     * @param array<string, string>   $homes    each name another page homes, with its `<page>#<anchor>`
     * @param Closure(string): string $pages
     *
     * @return list<string> each home whose name the code lacks, the page's tables list too, or its home section does not
     *                      name in backticks, with or without `()`
     */
    private static function homeMismatches(string $page, array $listed, array $declared, array $homes, Closure $pages): array
    {
        $mismatches = [];

        foreach ($homes as $name => $home) {
            [$homePage, $anchor] = explode('#', $home, 2) + ['', ''];
            $section = array_find(self::sections($pages($homePage)), static fn(array $section): bool => $section['anchor'] === $anchor);

            if (!in_array($name, $declared, true)) {
                $mismatches[] = "{$home}: homes `{$name}`, which the code no longer declares";
            }

            if (in_array($name, $listed, true)) {
                $mismatches[] = "{$page}: lists `{$name}`, which {$home} homes";
            }

            if ($section === null || preg_match('/`' . preg_quote($name, '/') . '(?:\(\))?`/', $section['text']) !== 1) {
                $mismatches[] = "{$home}: names no `{$name}` there";
            }
        }

        return $mismatches;
    }

    /**
     * @return list<array{anchor: string, text: string, names: list<string>}> each section holding a table of the kind,
     *                                                                         with the names its tables list
     */
    private static function listed(string $markdown, string $kind): array
    {
        $listed = [];

        foreach (self::sections($markdown) as $section) {
            $names = self::tableNames($section['text'], $kind);

            if ($names !== []) {
                $listed[] = [...$section, 'names' => $names];
            }
        }

        return $listed;
    }

    /**
     * @return list<array{anchor: string, text: string}> the text before the first `##`, under the anchor `''`, then each
     *                                                    `##` section with its `###`s, fenced blocks removed
     */
    private static function sections(string $markdown): array
    {
        $sections = [];

        foreach (preg_split('/^(?=## )/m', self::withoutFences($markdown)) ?: [] as $part) {
            $sections[] = [
                'anchor' => str_starts_with($part, '## ') ? DocumentationFiles::slug(mb_substr(explode("\n", $part, 2)[0], 3)) : '',
                'text' => $part,
            ];
        }

        return $sections;
    }

    /**
     * @return list<string> the first-column names of every table in the text whose header's first cell is the kind
     *
     * @throws LogicException for a row of such a table whose first cell is not one name in backticks, which the scan would skip
     */
    private static function tableNames(string $text, string $kind): array
    {
        $names = [];
        $header = null;

        foreach (explode("\n", $text) as $line) {
            if (!str_starts_with($line, '|')) {
                $header = null;

                continue;
            }

            if ($header === null) {
                $header = mb_trim(explode('|', $line)[1] ?? '');

                continue;
            }

            if ($header !== $kind || preg_match('/^\|\s*:?-{3,}/', $line) === 1) {
                continue;
            }

            if (preg_match('/^\|\s*`([^`]+)`\s*\|/', $line, $match) !== 1) {
                throw new LogicException("The scan reads one name in backticks from the first cell of a `{$kind}` table, and this row holds another: {$line}");
            }

            $names[] = $match[1];
        }

        return $names;
    }

    /**
     * @param list<string> $tokens
     *
     * @return list<string>
     */
    private static function withoutPalettes(array $tokens): array
    {
        return array_values(array_filter($tokens, static fn(string $token): bool => preg_match(self::PALETTE_TOKEN, $token) !== 1));
    }

    private static function withoutFences(string $markdown): string
    {
        return (string) preg_replace('/^(`{3,}|~{3,}).*?^\1/ms', '', $markdown);
    }

    private static function where(string $page, string $anchor): string
    {
        return $anchor === '' ? $page : "{$page}#{$anchor}";
    }
}
