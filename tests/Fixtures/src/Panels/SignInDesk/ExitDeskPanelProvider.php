<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\SignInDesk;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * A login panel behind the fixture kernel's `exit_desk` firewall, whose `logout.path` names the `sign-out` route this
 * panel's `routes()` adds rather than its own `auth.logout` route.
 */
final class ExitDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('exit-desk')
            ->path('exit-desk')
            ->login()
            ->routes(static function (RoutingConfigurator $routes): void {
                $routes->add('sign-out', '/sign-out')->methods(['GET', 'POST']);
            })
            ->pages([DeskHomePage::class]);
    }
}
