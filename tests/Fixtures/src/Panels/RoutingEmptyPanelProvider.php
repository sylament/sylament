<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel with no page and no navigation, so its home route has nowhere to redirect but itself.
 */
final class RoutingEmptyPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('routing-empty')
            ->path('routing-empty');
    }
}
