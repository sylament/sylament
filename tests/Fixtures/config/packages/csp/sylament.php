<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

// A palette the shipped stylesheet lacks, so `sylament_styles()` emits the `<style>` the nonce lands on.
return static function (ContainerConfigurator $container): void {
    $container->extension('sylament', [
        'colors' => [
            'brand' => '#7c3aed',
        ],
    ]);
};
