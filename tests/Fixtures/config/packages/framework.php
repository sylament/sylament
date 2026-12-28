<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('framework', [
        'secret' => 'SECRET',
        'default_locale' => 'en',
        'test' => true,
        'csrf_protection' => true,
        'session' => [
            'storage_factory_id' => 'session.storage.factory.mock_file',
        ],
        'assets' => [
            'enabled' => true,
        ],
        'asset_mapper' => [
            'paths' => ['assets/'],
        ],
        'mailer' => [
            'dsn' => 'null://null',
            'headers' => ['From' => 'Fixtures <fixtures@example.com>'],
        ],
        'translator' => [
            'enabled' => true,
            'fallbacks' => ['en'],
        ],
    ]);
};
