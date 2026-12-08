<?php

declare(strict_types=1);

use Doctrine\DBAL\Driver\AbstractSQLiteDriver\Middleware\EnableForeignKeys;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('doctrine', [
        'dbal' => [
            'driver' => 'pdo_sqlite',
            'memory' => true,
            'logging' => false,
            'profiling' => false,
        ],
        'orm' => [
            'use_schema_editor_api' => true,
            'mappings' => [
                'Docs' => [
                    'type' => 'attribute',
                    'is_bundle' => false,
                    'dir' => '%sylament_docs.source_root%/fixtures/Entity',
                    'prefix' => 'App\Entity',
                ],
            ],
        ],
    ]);

    // The highest priority is the innermost layer, so the pragma is on before any middleware of a
    // lower priority runs its first statement.
    $container->services()
        ->set('sylament_docs.doctrine.enable_foreign_keys', EnableForeignKeys::class)
        ->tag('doctrine.middleware', ['priority' => 100]);
};
