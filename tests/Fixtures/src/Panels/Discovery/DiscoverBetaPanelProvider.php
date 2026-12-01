<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Discovery;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A second panel that discovers another namespace.
 */
final class DiscoverBetaPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('discover-beta')
            ->path('discover-beta')
            ->discoverResources(in: __DIR__ . '/Beta/Resources', for: 'Sylament\\Tests\\Fixtures\\Panels\\Discovery\\Beta\\Resources')
            ->discoverPages(in: __DIR__ . '/Beta/Pages', for: 'Sylament\\Tests\\Fixtures\\Panels\\Discovery\\Beta\\Pages');
    }
}
