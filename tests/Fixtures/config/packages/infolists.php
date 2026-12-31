<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Infolists\Doctrine\PosterStampType;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('doctrine', ['dbal' => ['types' => [PosterStampType::NAME => PosterStampType::class]]]);
};
