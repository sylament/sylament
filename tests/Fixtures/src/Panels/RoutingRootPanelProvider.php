<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Pages\NotesPage;
use Symfony\Component\Routing\Loader\Configurator\RoutingConfigurator;

/**
 * A panel with no page at its root and a route of its own there, which takes the home route's place.
 */
final class RoutingRootPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('routing-root')
            ->path('routing-root')
            ->pages([NotesPage::class])
            ->routes(static function (RoutingConfigurator $routes): void {
                $routes->add('overview', '/')->controller(RoutingReportController::class)->defaults(['year' => 2026])->methods(['GET']);
            });
    }
}
