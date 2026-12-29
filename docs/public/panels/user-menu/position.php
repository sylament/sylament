<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Enums\UserMenuPosition;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class UserMenuPositionPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('studio')
            ->path('studio')
            ->userMenu(position: UserMenuPosition::Sidebar);
    }
}

return UserMenuPositionPanelProvider::class;
