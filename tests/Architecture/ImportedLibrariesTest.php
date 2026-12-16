<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture;

use Sylament\Tests\Architecture\Manifests\ImportedLibraries;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\Filesystem\Filesystem;
use UnexpectedValueException;

use function dirname;

it('reads the bare specifiers a built module imports', function (string $source, array $specifiers): void {
    expect(ImportedLibraries::specifiersIn($source))->toBe($specifiers);
})->with([
    'a static import' => ["import Sortable from \"sortablejs\";\n", ['sortablejs']],
    'a multi-line named import' => ["import {\n  computePosition,\n  flip\n} from \"@floating-ui/dom\";\n", ['@floating-ui/dom']],
    'a re-export' => ["export { a } from 'lib-a';\nexport * from 'lib-b';\n", ['lib-a', 'lib-b']],
    'a side-effect import' => ["import \"filepond/side-effect\";\n", ['filepond/side-effect']],
    'a dynamic import' => ["const m = await import( 'cropperjs' );\n", ['cropperjs']],
    'a minified import' => ['import{a as b}from"lib-c";import"lib-d";', ['lib-c', 'lib-d']],
    'a relative or absolute import' => ["import { a } from \"../utils/cloak.js\";\nimport b from \"/x.js\";\nimport c from \"https://cdn.example/c.js\";\n", []],
    'a string beside the word from' => ["const s = \"data from\" + \"x\";\n", []],
]);

it('reports each clause a planted workspace breaks', function (): void {
    $packages = WorkerDirectory::path() . '/' . uniqid('imported-libraries-', true);
    $filesystem = new Filesystem();
    $manifest = static fn(array $importmap): string => json_encode(['name' => 'planted', 'symfony' => ['importmap' => $importmap]], JSON_THROW_ON_ERROR);

    try {
        $filesystem->dumpFile("{$packages}/alpha/assets/package.json", $manifest(['@hotwired/stimulus' => '^3.0.0', 'lib-declared' => '^1.0.0', 'lib-shared' => '^2.0.0', 'lib-local' => 'path:%PACKAGE%/vendor/lib.js']));
        $filesystem->dumpFile("{$packages}/alpha/assets/dist/controllers/a_controller.js", "import { Controller } from \"@hotwired/stimulus\";\nimport \"lib-undeclared\";\nimport s from \"lib-shared\";\n");
        $filesystem->dumpFile("{$packages}/beta/assets/package.json", $manifest(['@hotwired/stimulus' => '^3.0.0', 'lib-shared' => '^2.1.0', 'lib-exact' => '1.4.0', '@sylament/beta' => 'path:%PACKAGE%/dist/index.js']));
        $filesystem->dumpFile("{$packages}/beta/assets/dist/controllers/b_controller.js", "/*! lib-shared 2.1.0 | MIT License */\nimport { resolveLiveHost } from \"@sylament/support\";\nimport s from \"lib-shared\";\nimport e from \"lib-exact\";\n");
        $filesystem->dumpFile("{$packages}/gamma/assets/src/styles/index.css", '');

        expect(ImportedLibraries::importmapMismatches($packages))->toBe([
            'alpha declares lib-declared under symfony.importmap, which no dist file imports',
            'alpha imports lib-undeclared, which its symfony.importmap declares at no range',
        ])
            ->and(ImportedLibraries::conflictingRanges($packages))->toBe(['lib-shared: alpha ^2.0.0, beta ^2.1.0'])
            ->and(ImportedLibraries::nonCaretRanges($packages))->toBe(['beta declares lib-exact at 1.4.0'])
            ->and(ImportedLibraries::thirdPartyPathEntries($packages))->toBe(['alpha declares lib-local as path:%PACKAGE%/vendor/lib.js'])
            ->and(ImportedLibraries::bannerCarriers($packages))->toBe(['beta/assets/dist/controllers/b_controller.js']);
    } finally {
        $filesystem->remove($packages);
    }
});

it('refuses a scan with no workspace or a TypeScript workspace without built JavaScript, and scans a stylesheet-only one', function (): void {
    $packages = WorkerDirectory::path() . '/' . uniqid('imported-libraries-', true);
    $filesystem = new Filesystem();

    try {
        $filesystem->mkdir("{$packages}/alpha/assets/dist");

        expect(static fn(): array => ImportedLibraries::importmapMismatches($packages))->toThrow(UnexpectedValueException::class, 'has an assets/package.json');

        $filesystem->dumpFile("{$packages}/alpha/assets/package.json", json_encode(['name' => 'planted'], JSON_THROW_ON_ERROR));
        $filesystem->dumpFile("{$packages}/alpha/assets/src/styles/index.css", '');
        $filesystem->dumpFile("{$packages}/alpha/assets/dist/styles/index.css", '');

        expect(ImportedLibraries::importmapMismatches($packages))->toBe([]);

        $filesystem->dumpFile("{$packages}/alpha/assets/src/controllers/a_controller.ts", '');

        expect(static fn(): array => ImportedLibraries::importmapMismatches($packages))->toThrow(UnexpectedValueException::class, 'has no built JavaScript in dist/');
    } finally {
        $filesystem->remove($packages);
    }
});

describe('the built dist of every asset workspace', function (): void {
    $packages = dirname(__DIR__, 2) . '/packages';

    it('imports exactly the libraries its symfony.importmap declares at a range', function () use ($packages): void {
        $mismatches = ImportedLibraries::importmapMismatches($packages);

        expect($mismatches)->toBe([], "A dist file imports a library its package does not declare, or a package declares one no dist file imports: declare each under symfony.importmap at a caret range and import it bare (.claude/rules/frontend/assets.md):\n" . implode("\n", $mismatches));
    });

    it('declares a library two packages share at one range', function () use ($packages): void {
        $conflicts = ImportedLibraries::conflictingRanges($packages);

        expect($conflicts)->toBe([], "Two packages declare one library at different ranges, and the application's importmap holds one entry for it:\n" . implode("\n", $conflicts));
    });

    it('declares every library at a caret floor', function () use ($packages): void {
        $ranges = ImportedLibraries::nonCaretRanges($packages);

        expect($ranges)->toBe([], "A package declares a library at a range that is no caret floor (.claude/rules/frontend/assets.md):\n" . implode("\n", $ranges));
    });

    it('declares no third-party library as a path entry', function () use ($packages): void {
        $entries = ImportedLibraries::thirdPartyPathEntries($packages);

        expect($entries)->toBe([], "A package declares a third-party library as a path entry, which importmap:audit never sees:\n" . implode("\n", $entries));
    });

    it('inlines no third-party library', function () use ($packages): void {
        $carriers = ImportedLibraries::bannerCarriers($packages);

        expect($carriers)->toBe([], "A dist file carries a license banner, so a library is inlined into it, a second module instance the application's importmap never sees:\n" . implode("\n", $carriers));
    });
});
