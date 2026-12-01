<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Discovery;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel that discovers the alpha resources by a differently written namespace and every page under alpha, after a plugin
 * has listed one of those resources.
 */
final class DiscoverAlphaPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('discover-alpha')
            ->path('discover-alpha')
            ->plugins([DiscoverLedgerPlugin::make()])
            ->discoverResources(in: __DIR__ . '/Alpha/Resources', for: '\\sylament\\tests\\fixtures\\panels\\discovery\\alpha\\resources\\')
            ->discoverPages(in: __DIR__ . '/Alpha', for: 'Sylament\\Tests\\Fixtures\\Panels\\Discovery\\Alpha');
    }
}
