<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture;

use Sylament\Tests\Architecture\Manifests\SharedModule;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\Filesystem\Filesystem;

use function dirname;

it('reads the names a declaration file exports and the modules it re-exports whole', function (): void {
    expect(SharedModule::declarationExports("export type * from \"../types/events.js\";\nexport { a, type B, c as d } from \"./a.js\";\nexport {\n  e,\n} from './e.js';\nexport * from './f.js';\n"))->toBe([
        'named' => ['a', 'B', 'd', 'e'],
        'star' => ['../types/events.js', './f.js'],
    ]);
});

it('reports each copy, escaping import and divergent build script a planted tree holds', function (): void {
    $packages = WorkerDirectory::path() . '/' . uniqid('shared-module-', true);
    $filesystem = new Filesystem();
    $manifest = json_encode(['name' => 'planted'], JSON_THROW_ON_ERROR);

    try {
        foreach (['support', 'alpha', 'beta'] as $package) {
            $filesystem->dumpFile("{$packages}/{$package}/assets/package.json", $manifest);
            $filesystem->dumpFile("{$packages}/{$package}/assets/scripts/build-js.mjs", 'beta' === $package ? "// edited\n" : "// build\n");
        }

        $filesystem->dumpFile("{$packages}/support/assets/src/utils/live_host.ts", '');
        $filesystem->dumpFile("{$packages}/support/assets/dist/controllers/a_controller.js", "import { a } from \"../utils/live_host.js\";\n");
        $filesystem->dumpFile("{$packages}/alpha/assets/src/utils/live_host.ts", '');
        $filesystem->dumpFile("{$packages}/alpha/assets/src/utils/select.ts", '');
        $filesystem->dumpFile("{$packages}/alpha/assets/dist/controllers/b_controller.js", "import { a } from \"../../../../support/assets/dist/utils/live_host.js\";\nimport { b } from \"../utils/select.js\";\n");
        $filesystem->remove("{$packages}/alpha/assets/scripts");

        expect(SharedModule::copiedUtilities($packages))->toBe(['alpha/assets/src/utils/live_host.ts'])
            ->and(SharedModule::relativeImportsLeavingPackage($packages))->toBe(['alpha/assets/dist/controllers/b_controller.js imports ../../../../support/assets/dist/utils/live_host.js'])
            ->and(SharedModule::divergentBuildScripts($packages))->toBe(['alpha has no assets/scripts/build-js.mjs', "beta/assets/scripts/build-js.mjs differs from support's"]);
    } finally {
        $filesystem->remove($packages);
    }
});

describe('the shared module of the asset workspaces', function (): void {
    $packages = dirname(__DIR__, 2) . '/packages';

    it('holds every shared utility once, in support', function () use ($packages): void {
        $copies = SharedModule::copiedUtilities($packages);

        expect($copies)->toBe([], "A workspace other than support holds a utility named like one of support's, a second module instance of it: import it from @sylament/support instead (.claude/rules/frontend.md):\n" . implode("\n", $copies));
    });

    it('imports no file of another package by path', function () use ($packages): void {
        $imports = SharedModule::relativeImportsLeavingPackage($packages);

        expect($imports)->toBe([], "A dist file imports another package's file by a relative path, which the application serves under a second URL: import it from @sylament/support instead:\n" . implode("\n", $imports));
    });

    it('declares exactly the public exports of @sylament/support', function () use ($packages): void {
        $declaration = file_get_contents("{$packages}/support/assets/dist/utils/index.d.ts");

        expect($declaration)->toBeString()
            ->and(SharedModule::declarationExports((string) $declaration))->toBe([
                'named' => ['resolveLiveHost', 'callSchemaComponentMethod', 'uploadSchemaComponentFile'],
                'star' => ['../types/events.js'],
            ])
            ->and((string) $declaration)->not->toContain('uncloak')
            ->and((string) $declaration)->not->toContain('ReorderAnnouncer')
            ->and((string) $declaration)->not->toContain('readMoveControl')
            ->and((string) $declaration)->not->toContain('orderBeforeDrag');
    });

    it('builds every workspace with one build script', function () use ($packages): void {
        $divergent = SharedModule::divergentBuildScripts($packages);

        expect($divergent)->toBe([], "A workspace's build script differs from support's: change scripts/build-js.mjs in every workspace at once (.claude/rules/frontend.md):\n" . implode("\n", $divergent));
    });
});
