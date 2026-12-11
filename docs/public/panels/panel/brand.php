<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class StorefrontPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('storefront')
            ->path('storefront')
            ->brandName('Storefront')
            ->brandLogo('/images/storefront-logo.svg');
    }
}

return StorefrontPanelProvider::class;
