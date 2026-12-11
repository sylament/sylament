<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Support\Colors\Color;

final class EditorialPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('editorial')
            ->path('editorial')
            ->colors([
                'primary' => Color::Plum,
            ])
            ->discoverResources(in: dirname(__DIR__) . '/Sylament/Editorial/Resources', for: 'App\Sylament\Editorial\Resources')
            ->discoverPages(in: dirname(__DIR__) . '/Sylament/Editorial/Pages', for: 'App\Sylament\Editorial\Pages')
            ->pages([
                Dashboard::class,
            ]);
    }
}

return EditorialPanelProvider::class;
