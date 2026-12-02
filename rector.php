<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use Rector\DeadCode\Rector\ClassMethod\RemoveEmptyClassMethodRector;
use Rector\Php85\Rector\Property\AddOverrideAttributeToOverriddenPropertiesRector;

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
        AddOverrideAttributeToOverriddenPropertiesRector::class,
        // The anonymous pages' empty mount() signatures are the route placeholders the test mounts.
        RemoveEmptyClassMethodRector::class => [__DIR__ . '/tests/Packages/Panels/Routing/PanelRouteLoaderTest.php'],
    ]);
