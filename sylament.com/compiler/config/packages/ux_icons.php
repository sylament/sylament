<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('ux_icons', [
        'icon_dir' => '%kernel.project_dir%/assets/icons',
        'iconify' => [
            'enabled' => false,
        ],
    ]);
};
