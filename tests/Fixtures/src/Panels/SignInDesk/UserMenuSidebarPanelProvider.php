<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\SignInDesk;

use Sylament\Panels\Enums\UserMenuPosition;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel with a topbar that puts its user menu in the sidebar footer.
 */
final class UserMenuSidebarPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('user-menu-sidebar')
            ->path('user-menu-sidebar')
            ->userMenu(position: UserMenuPosition::Sidebar)
            ->pages([DeskHomePage::class]);
    }
}
