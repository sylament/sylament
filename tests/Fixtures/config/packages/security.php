<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Infrastructure\UserProvider;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('security', [
        'providers' => [
            'users' => ['id' => UserProvider::class],
        ],
        'firewalls' => [
            'main' => [
                'lazy' => true,
                'provider' => 'users',
            ],
        ],
    ]);
};
