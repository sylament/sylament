<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel on one domain, `host.routing.test`, which no other test sends: the dashboard at its root
 * and the report route {@see RoutingDomainsPanelProvider} also mounts, so a link to that panel is
 * minted from another panel's host, and a route it imports from {@see RoutingImportedController}'s
 * attributes.
 */
final class RoutingHostPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('routing-host')
            ->path('routing-host')
            ->domain('host.routing.test')
            ->pages([Dashboard::class])
            ->routes(RoutingReportController::routes())
            ->routes(RoutingImportedController::routes());
    }
}
