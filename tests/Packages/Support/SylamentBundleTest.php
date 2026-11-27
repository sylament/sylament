<?php

declare(strict_types=1);

use Sylament\Infolists\SylamentInfolistsBundle;
use Sylament\Support\SylamentBundle;
use Sylament\Support\SylamentSupportBundle;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;

it("prepends each bundle's built assets into AssetMapper under its workspace's name, and nothing for a bundle without a workspace", function (): void {
    $bundles = array_filter($this::$kernel->getBundles(), static fn (object $bundle): bool => $bundle instanceof SylamentBundle);
    $prepended = [];
    $expected = [];

    foreach ($bundles as $name => $bundle) {
        $extension = $bundle->getContainerExtension();
        assert($extension instanceof PrependExtensionInterface);

        $container = new ContainerBuilder();
        $extension->prepend($container);

        $paths = $container->getExtensionConfig('framework')[0]['asset_mapper']['paths'] ?? [];
        $prepended[$name] = array_combine(array_map(realpath(...), array_keys($paths)), $paths);

        $workspace = $bundle->getPath() . '/assets';
        $expected[$name] = is_file("{$workspace}/package.json")
            ? [realpath("{$workspace}/dist") => json_decode((string) file_get_contents("{$workspace}/package.json"), true, flags: JSON_THROW_ON_ERROR)['name']]
            : [];
    }

    expect(array_map(get_class(...), $bundles))->toContain(SylamentSupportBundle::class, SylamentInfolistsBundle::class)
        ->and($expected['SylamentSupportBundle'])->toBe([dirname(__DIR__, 3) . '/packages/support/assets/dist' => '@sylament/support'])
        ->and($expected['SylamentInfolistsBundle'])->toBe([])
        ->and($prepended)->toBe($expected);
});
