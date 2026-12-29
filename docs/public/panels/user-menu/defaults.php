<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Actions\Action;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

use function Symfony\Component\Translation\t;

final class UserMenuDefaultsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('clinic')
            ->path('clinic')
            ->userMenuItems([
                'profile' => fn(Action $action): Action => $action
                    ->label(t('My account'))
                    ->url('/account'),
                'logout' => fn(Action $action): Action => $action
                    ->label(t('Log out'))
                    ->color('danger'),
            ]);
    }
}

return UserMenuDefaultsPanelProvider::class;
