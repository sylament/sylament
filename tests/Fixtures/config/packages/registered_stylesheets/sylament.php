<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

// Two app-wide sheets, listed against alphabetical order, so a head shows the configuration's order.
return static function (ContainerConfigurator $container): void {
    $container->extension('sylament', [
        'stylesheets' => [
            'fixtures/zeta' => ['app-wide-zeta' => 'styles/stylesheets/app-wide-zeta.css'],
            'fixtures/alpha' => ['app-wide-alpha' => 'styles/stylesheets/app-wide-alpha.css'],
        ],
    ]);
};
