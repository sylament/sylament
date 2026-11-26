<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Panels\CspNonceExtension;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->services()
        ->set('csp.nonce_extension', CspNonceExtension::class)
            ->tag('twig.extension');
};
