<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class CatalogPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('catalog')
            ->path('catalog')
            ->unsavedChangesAlerts();
    }
}

return CatalogPanelProvider::class;
