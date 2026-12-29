<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class AccountEmailChangePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('customers')
            ->path('customers')
            ->login()
            ->profile()
            ->emailChangeVerification()
            ->pages([
                Dashboard::class,
            ]);
    }
}

return AccountEmailChangePanelProvider::class;
