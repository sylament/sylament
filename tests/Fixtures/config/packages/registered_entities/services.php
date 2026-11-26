<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

// An application's `src/` glob registers its entities, which DoctrineBundle's autoconfiguration then excludes as abstract.
return static function (ContainerConfigurator $container): void {
    $container->services()
        ->defaults()
            ->autowire()
            ->autoconfigure()
        ->load('Sylament\\Tests\\Fixtures\\Entity\\', '../../../src/Entity/');
};
