<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture;

use Sylament\Tests\Architecture\Manifests\ImportedLibraries;
use Sylament\Tests\Architecture\Manifests\PackageManifest;
use Symfony\Component\Yaml\Yaml;

/**
 * Guards the package's declared dependencies, which nothing else in this suite can
 * see: the monorepo resolves every package out of one root vendor, so the `Select`
 * the Unit tests build autoloads whether or not this package's manifest names
 * `sylament/forms` — the line could go away without a single failure here, and break
 * only the split repo.
 *
 * `sylament/forms` is a hard require because `AttachAction`/`AssociateAction` build a
 * `Select` unconditionally — the guarded-soft-dependency shape the table context uses
 * does not transfer to a class a return type resolves. `sylament/tables` and
 * `sylament/notifications` stay suggestions, each behind a real guard.
 *
 * It lives in the Architecture bucket rather than mirroring `src/` because it reads a
 * file rather than exercising a class.
 */

it('requires the three sylament packages its src resolves unconditionally', function (): void {
    expect(PackageManifest::of('actions')['require'])
        ->toHaveKey('sylament/forms', 'self.version')
        ->toHaveKey('sylament/schemas', 'self.version')
        ->toHaveKey('sylament/support', 'self.version');
});

it("requires the two sylament packages schemas' src resolves", function (): void {
    expect(PackageManifest::of('schemas')['require'])
        ->toHaveKey('sylament/actions', 'self.version')
        ->toHaveKey('sylament/support', 'self.version');
});

it('keeps the two guarded integrations as suggestions', function (): void {
    $manifest = PackageManifest::of('actions');

    expect($manifest['suggest'])
        ->toHaveKeys(['sylament/notifications', 'sylament/tables'])
        ->and($manifest['require'])
        ->not->toHaveKey('sylament/notifications')
        ->not->toHaveKey('sylament/tables');
});

it("requires forms at its own version from tables, whose src resolves it unconditionally", function (): void {
    expect(PackageManifest::of('tables')['require'])->toHaveKey('sylament/forms', 'self.version');
});

it("keeps tables' markdown converter a suggestion, behind the guard markdown() throws from", function (): void {
    $manifest = PackageManifest::of('tables');

    expect($manifest['suggest'])
        ->toHaveKey('league/commonmark')
        ->and($manifest['require'])
        ->not->toHaveKey('league/commonmark');
});

it("keeps the HTML sanitizer a requirement of tables, whose columns and summarizers the container cannot build without it and whose src names it nowhere", function (): void {
    expect(PackageManifest::of('tables')['require'])->toHaveKey('symfony/html-sanitizer');
});

it("keeps the HTML sanitizer a requirement of infolists, whose entries the container cannot build without it and whose src names it nowhere", function (): void {
    expect(PackageManifest::of('infolists')['require'])->toHaveKey('symfony/html-sanitizer');
});

it("keeps flysystem a requirement of tables, whose image columns read their disk through support's registry and whose src names it nowhere", function (): void {
    expect(PackageManifest::of('tables')['require'])->toHaveKey('league/flysystem');
});

it("keeps flysystem a requirement of infolists, whose image entries read their disk through support's registry and whose src names it nowhere", function (): void {
    expect(PackageManifest::of('infolists')['require'])->toHaveKey('league/flysystem');
});

it("keeps DoctrineBundle a requirement of schemas, whose listener nothing connects without it and whose src names it nowhere", function (): void {
    expect(PackageManifest::of('schemas')['require'])->toHaveKey('doctrine/doctrine-bundle');
});

it("keeps support's markdown converter a suggestion, behind the guard markdown() throws from", function (): void {
    $manifest = PackageManifest::of('support');

    expect($manifest['suggest'])
        ->toHaveKey('league/commonmark')
        ->and($manifest['require'])
        ->not->toHaveKey('league/commonmark');
});

it("keeps support's HTML sanitizer a suggestion, since support builds no component that formats a state", function (): void {
    $manifest = PackageManifest::of('support');

    expect($manifest['suggest'])
        ->toHaveKey('symfony/html-sanitizer')
        ->and($manifest['require'])
        ->not->toHaveKey('symfony/html-sanitizer');
});

it('keeps the CSS selector component a suggestion of each package whose tester filters a render by CSS, and not a requirement', function (string $package): void {
    $manifest = PackageManifest::of($package);

    expect($manifest['suggest'])
        ->toHaveKey('symfony/css-selector')
        ->and($manifest['require'])
        ->not->toHaveKey('symfony/css-selector');
})->with(['actions', 'tables']);

it('keeps MakerBundle a suggestion of each package whose makers it runs, since the makers register only when it is in the kernel', function (string $package): void {
    $manifest = PackageManifest::of($package);

    expect($manifest['suggest'])
        ->toHaveKey('symfony/maker-bundle')
        ->and($manifest['require'])
        ->not->toHaveKey('symfony/maker-bundle');
})->with(['support', 'panels', 'forms', 'tables', 'schemas', 'infolists']);

/**
 * Support's `index.css`, the source entry a custom theme compiles, imports every package's styles, so it resolves only
 * from an install that has them all; `panels` declares each one rather than inheriting it through a sibling.
 */
it('requires every other Sylament package from panels', function (): void {
    $packages = array_map(basename(...), glob(dirname(__DIR__, 2) . '/packages/*', GLOB_ONLYDIR) ?: []);
    $siblings = array_values(array_map(static fn(string $package): string => "sylament/{$package}", array_diff($packages, ['panels'])));

    expect($siblings)->toContain('sylament/forms', 'sylament/support')
        ->and(PackageManifest::of('panels')['require'])->toHaveKeys($siblings);
});

it('splits every package in CI', function (): void {
    $root = dirname(__DIR__, 2);
    $packages = array_map(basename(...), glob($root . '/packages/*', GLOB_ONLYDIR) ?: []);
    $workflow = Yaml::parseFile($root . '/.github/workflows/ci.yml');

    expect($workflow['jobs']['split-monorepo']['strategy']['matrix']['package'] ?? null)
        ->toEqualCanonicalizing($packages, 'A package missing from the split-monorepo matrix in .github/workflows/ci.yml is never published to its split repository.');
});

it("keeps ux-turbo a suggestion of panels, behind the guard spa() throws from", function (): void {
    $manifest = PackageManifest::of('panels');

    expect($manifest['suggest'])
        ->toHaveKey('symfony/ux-turbo')
        ->and($manifest['require'])
        ->not->toHaveKey('symfony/ux-turbo');
});

/**
 * `sylament_styles()` links the toolkit stylesheet, so `core` autoimports nothing: an autoimport in a new install's
 * `controllers.json` would link the sheet a second time on every page, after the application's own CSS.
 */
it("loads support's core controller eagerly, autoimporting no stylesheet", function (): void {
    $core = PackageManifest::assets('support')['symfony']['controllers']['core'] ?? null;

    expect($core)->toMatchArray([
        'fetch' => 'eager',
        'enabled' => true,
    ])
        ->and($core)->not->toHaveKey('autoimport');
});

/**
 * The shell's drawer, theme switcher, global search keys and unsaved-changes guard each run only where StimulusBundle
 * loads their controller up front: a missing, lazy or disabled block leaves the page rendering without that behavior,
 * and no error says so.
 */
it("loads every panels controller eagerly", function (): void {
    $controllers = PackageManifest::assets('panels')['symfony']['controllers'] ?? [];
    $shipped = array_map(static fn(string $path): string => str_replace('_', '-', basename($path, '_controller.ts')), glob(dirname(__DIR__, 2) . '/packages/panels/assets/src/controllers/*_controller.ts') ?: []);

    expect(array_keys($controllers))->toEqualCanonicalizing($shipped)
        ->and(array_keys(array_filter($controllers, static fn(array $controller): bool => ($controller['fetch'] ?? null) !== 'eager' || ($controller['enabled'] ?? null) !== true)))->toBe([]);
});

/**
 * The split publishes each package's `assets/src/styles`, which a custom theme compiles, and nothing else under
 * `assets/src`: the TypeScript there needs `node_modules` an install never has. `.gitattributes` lists what stays out,
 * so a new directory beside `styles` would ship unless it is listed too.
 */
it('export-ignores every assets/src directory of each package but styles', function (): void {
    $leaks = [];

    foreach (glob(dirname(__DIR__, 2) . '/packages/*/assets/src', GLOB_ONLYDIR) ?: [] as $source) {
        $package = dirname($source, 2);
        $ignored = [];

        foreach (file("{$package}/.gitattributes", FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [] as $line) {
            $fields = preg_split('/\s+/', mb_trim($line)) ?: [];

            if (in_array('export-ignore', $fields, true)) {
                $ignored[] = $fields[0];
            }
        }

        foreach (glob("{$source}/*", GLOB_ONLYDIR) ?: [] as $directory) {
            $entry = '/assets/src/' . basename($directory);

            if (in_array($entry, $ignored, true) === ($entry === '/assets/src/styles')) {
                $leaks[] = basename($package) . $entry;
            }
        }
    }

    expect($leaks)->toBe([]);
});

it('requires the Composer package that serves each Sylament or UX module a dist file imports', function (): void {
    $servedBy = ['@symfony/ux-live-component' => 'symfony/ux-live-component', '@sylament/support' => 'sylament/support'];
    $checked = [];
    $missing = [];

    foreach (ImportedLibraries::importedSpecifiers(dirname(__DIR__, 2) . '/packages') as $package => $specifiers) {
        foreach (array_intersect_key($servedBy, array_flip($specifiers)) as $specifier => $composerPackage) {
            $checked[] = "{$package} {$composerPackage}";

            if (!array_key_exists($composerPackage, PackageManifest::of($package)['require'])) {
                $missing[] = "{$package}'s dist imports {$specifier}, which its composer.json does not require as {$composerPackage}";
            }
        }
    }

    expect($checked)->toContain('support symfony/ux-live-component', 'forms sylament/support')
        ->and($missing)->toBe([], implode("\n", $missing));
});
