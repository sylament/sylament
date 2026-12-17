<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\SignInDesk;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel that turns its user menu off.
 */
final class UserMenuOffPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('user-menu-off')
            ->path('user-menu-off')
            ->userMenu(false)
            ->pages([DeskHomePage::class]);
    }
}
