<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassMethod\RemoveEmptyClassMethodRector;
use Rector\CodeQuality\Rector\Concat\DirnameDirConcatStringToDirectStringPathRector;
use Rector\Php85\Rector\Property\AddOverrideAttributeToOverriddenPropertiesRector;
use Rector\PHPUnit\CodeQuality\Rector\Class_\AddSeeTestAnnotationRector;

return RectorConfig::configure()
    ->withPaths([
        __DIR__ . '/packages/*/src',
        __DIR__ . '/tests',
        __DIR__ . '/apps/website/bin/docs',
        __DIR__ . '/apps/website/bin/smoke',
        __DIR__ . '/apps/website/config',
        __DIR__ . '/apps/website/public/index.php',
        __DIR__ . '/apps/website/src',
        __DIR__ . '/docs/public',
    ])
    ->withPhpSets()
    ->withPreparedSets(
        deadCode: true,
        codeQuality: true,
        codingStyle: true,
        typeDeclarations: true,
        privatization: true,
        rectorPreset: true,
        phpunitCodeQuality: true,
        doctrineCodeQuality: true,
    )
    ->withImportNames()
    ->withSkip([
        // A testing page's example tests a component another page's example declares, which the rule would edit.
        AddSeeTestAnnotationRector::class => [__DIR__ . '/docs/public'],
        AddOverrideAttributeToOverriddenPropertiesRector::class,
        // The anonymous pages' empty mount() signatures are the route placeholders the test mounts.
        RemoveEmptyClassMethodRector::class => [__DIR__ . '/tests/Packages/Panels/Routing/PanelRouteLoaderTest.php'],
        // The installation page shows the panel provider exactly as sylament:install writes it, which InstallCommandTest pins.
        DirnameDirConcatStringToDirectStringPathRector::class => [
            __DIR__ . '/docs/public/getting-started/installation/panel-provider.php',
            __DIR__ . '/docs/public/panels/panel/editorial-panel-provider.php',
        ],
    ]);
