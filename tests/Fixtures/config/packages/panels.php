<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Panels\Doctrine\StandingType;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('doctrine', [
        'dbal' => [
            'types' => [
                StandingType::NAME => StandingType::class,
            ],
        ],
    ]);
};
