<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class AuthenticationLoginPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('admin')
            ->default()
            ->login()
            ->pages([
                Dashboard::class,
            ]);
    }
}

return AuthenticationLoginPanelProvider::class;
