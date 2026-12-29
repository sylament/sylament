<?php

declare(strict_types=1);

namespace App\Panels;

use App\Sylament\Pages\Auth\WorkEmailLogin;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class AuthenticationWorkEmailPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('admin')
            ->path('admin')
            ->default()
            ->login(WorkEmailLogin::class);
    }
}

return AuthenticationWorkEmailPanelProvider::class;
