<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class SpaPortalPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('portal')
            ->path('portal')
            ->pages([
                Dashboard::class,
            ])
            ->spa();
    }
}

return SpaPortalPanelProvider::class;
