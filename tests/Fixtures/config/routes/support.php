<?php

declare(strict_types=1);

use Sylament\Tests\Fixtures\Support\RegisterRenderHookController;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

return static function (RoutingConfigurator $routes): void {
    $routes->add('sylament_tests_support_register_render_hook', '/_tests/support/register-render-hook')
        ->controller(RegisterRenderHookController::class)
        ->methods(['GET']);
};
