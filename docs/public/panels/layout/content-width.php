<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Support\Enums\Width;

final class LayoutContentWidthPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('library')
            ->path('library')
            ->maxContentWidth(Width::FiveExtraLarge)
            ->simplePageMaxContentWidth(Width::Medium);
    }
}

return LayoutContentWidthPanelProvider::class;
