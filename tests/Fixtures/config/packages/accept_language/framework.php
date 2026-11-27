<?php

declare(strict_types=1);

use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;

return static function (ContainerConfigurator $container): void {
    $container->extension('framework', [
        'set_locale_from_accept_language' => true,
        'enabled_locales' => ['en', 'sk', 'pt_BR', 'ar'],
    ]);
};
