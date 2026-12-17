<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Actions\Action;
use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class InstallationSsoPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('staff')
            ->path('staff')
            ->userMenuItems([
                'logout' => Action::make('logout')
                    ->label('Sign out')
                    ->url('https://sso.example.com/logout'),
            ])
            ->pages([
                Dashboard::class,
            ]);
    }
}

return InstallationSsoPanelProvider::class;
