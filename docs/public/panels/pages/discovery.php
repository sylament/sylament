<?php

declare(strict_types=1);

namespace App\Panels;

use App\Sylament\Pages\Maintenance;
use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class PagesDiscoveryPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('operations')
            ->path('operations')
            ->discoverPages(
                in: __DIR__ . '/../Sylament/Pages',
                for: 'App\Sylament\Pages',
            )
            ->pages([
                Dashboard::class,
                Maintenance::class,
            ]);
    }
}

return PagesDiscoveryPanelProvider::class;
