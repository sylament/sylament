<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Support\Colors\Color;

final class CustomerPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('customer')
            ->path('customer')
            ->colors([
                'primary' => Color::Teal,
            ]);
    }
}

return CustomerPanelProvider::class;
