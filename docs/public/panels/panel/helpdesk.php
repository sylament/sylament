<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class HelpdeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('helpdesk')
            ->path('helpdesk')
            ->pages([
                Dashboard::class,
            ]);
    }
}

return HelpdeskPanelProvider::class;
