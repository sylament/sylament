<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Actions\Action;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class UserMenuLinkPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('helpdesk')
            ->path('helpdesk')
            ->userMenuItems([
                Action::make('documentation')
                    ->url('https://docs.example.com'),
            ]);
    }
}

return UserMenuLinkPanelProvider::class;
