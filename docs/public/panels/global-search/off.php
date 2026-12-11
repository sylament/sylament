<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class SearchOffPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('vault')
            ->path('vault')
            ->globalSearch(false);
    }
}

return SearchOffPanelProvider::class;
