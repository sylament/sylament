<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel with no page whose first navigation item is a parent without a URL, so its home route has no URL to redirect to.
 */
final class RoutingParentPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('routing-parent')
            ->path('routing-parent')
            ->navigationItems([
                NavigationItem::make('Catalogue')->icon('heroicons:home')->childItems([
                    NavigationItem::make('Entries')->url('/catalogue/entries'),
                ]),
            ]);
    }
}
