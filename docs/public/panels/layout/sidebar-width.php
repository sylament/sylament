<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class LayoutSidebarWidthPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('directory')
            ->path('directory')
            ->sidebarWidth('20rem');
    }
}

return LayoutSidebarWidthPanelProvider::class;
