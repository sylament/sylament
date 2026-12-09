<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Support\Colors\Color;

final class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('admin')
            ->default()
            ->colors([
                'primary' => Color::Plum,
            ])
            ->discoverResources(in: dirname(__DIR__) . '/Sylament/Resources', for: 'App\Sylament\Resources')
            ->discoverPages(in: dirname(__DIR__) . '/Sylament/Pages', for: 'App\Sylament\Pages')
            ->pages([
                Dashboard::class,
            ]);
    }
}

return AdminPanelProvider::class;
