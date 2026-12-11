<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class LayoutNoTopbarPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('console')
            ->path('console')
            ->topbar(false);
    }
}

return LayoutNoTopbarPanelProvider::class;
