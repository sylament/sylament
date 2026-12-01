<?php

declare(strict_types=1);

use Sylament\Website\Session\InMemorySessionStorageFactory;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $served = $container->env() === 'prod';

    // UX signs a preview's props with this secret when a page compiles and checks them when a
    // live request arrives, so the compile and the server must read the same value. The default,
    // which is public, serves the compile only: a server without the variable fails instead of
    // signing with it.
    if (! $served) {
        $container->parameters()->set('env(APP_SECRET)', 'sylament-docs-development');
    }

    $container->extension('framework', [
        'secret' => '%env(APP_SECRET)%',
        'test' => ! $served,
        'session' => [
            'storage_factory_id' => $served ? InMemorySessionStorageFactory::class : 'session.storage.factory.mock_file',
        ],
    ]);
};
