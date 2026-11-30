<?php

declare(strict_types=1);

use Sylament\Tests\Infrastructure\WorkerDirectory;
use Sylament\Website\Output\AssetWriter;
use Sylament\Website\Output\Importmap;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\Filesystem\Filesystem;

it('loads each controller on its own, a lazy one once its element appears', function (): void {
    $compiler = dirname(__DIR__, 3) . '/sylament.com/compiler';
    $out = WorkerDirectory::path() . '/website/asset-writer';
    new Filesystem()->remove($out);

    new AssetWriter(
        projectDir: $compiler,
        importmap: new Importmap($compiler . '/config/importmap.php'),
        assetMapper: $this->createStub(AssetMapperInterface::class),
    )->writeAssets($out);

    $bootstrap = (string) file_get_contents("{$out}/public/sylament/bootstrap.js");
    preg_match('/^const eager = (\[.*?^\]);$/ms', $bootstrap, $eager);
    preg_match('/^const lazy = (\[.*?^\]);$/ms', $bootstrap, $lazy);
    $eager = array_column(json_decode($eager[1] ?? 'null', true, flags: JSON_THROW_ON_ERROR), 1, 0);
    $lazy = array_column(json_decode($lazy[1] ?? 'null', true, flags: JSON_THROW_ON_ERROR), 1, 0);

    expect(Importmap::bareSpecifiersIn($bootstrap))->toBe(['@hotwired/stimulus'])
        ->and($bootstrap)->not->toMatch('#from\s*"/sylament/#')
        ->and($eager)->toHaveKey('sylament--forms--select', '/sylament/forms/controllers/select_controller.js')
        ->toHaveKey('sylament--support--core', '/sylament/support/controllers/core_controller.js')
        ->not->toHaveKey('sylament--forms--file-upload')
        ->and($lazy)->toBe(['sylament--forms--file-upload' => '/sylament/forms/controllers/file_upload_controller.js'])
        ->and(array_filter([...array_keys($eager), ...array_keys($lazy)], static fn (string $identifier): bool => str_ends_with($identifier, '--live')))->toBe([]);
});
