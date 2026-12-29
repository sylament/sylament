<?php

declare(strict_types=1);

namespace App\Panels;

use App\AvatarProviders\SilhouetteAvatarProvider;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class UserMenuAvatarPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('members')
            ->path('members')
            ->defaultAvatarProvider(SilhouetteAvatarProvider::class);
    }
}

return UserMenuAvatarPanelProvider::class;
