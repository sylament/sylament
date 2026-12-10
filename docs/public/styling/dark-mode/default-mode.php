<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Enums\ThemeMode;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class NewsroomPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('newsroom')
            ->path('newsroom')
            ->defaultThemeMode(ThemeMode::Dark);
    }
}

return NewsroomPanelProvider::class;
