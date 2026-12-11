<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Support\Enums\Width;

final class LayoutWidePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('metrics')
            ->path('metrics')
            ->maxContentWidth(Width::Full);
    }
}

return LayoutWidePanelProvider::class;
