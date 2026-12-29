<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class AccountSlugsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('customers')
            ->path('customers')
            ->login()
            ->registration()
            ->registrationRouteSlug('sign-up')
            ->passwordReset()
            ->passwordResetRoutePrefix('forgotten-password')
            ->pages([
                Dashboard::class,
            ]);
    }
}

return AccountSlugsPanelProvider::class;
