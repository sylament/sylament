<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class LayoutRailPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('warehouse')
            ->path('warehouse')
            ->sidebarCollapsibleOnDesktop()
            ->collapsedSidebarWidth('3.5rem');
    }
}

return LayoutRailPanelProvider::class;
