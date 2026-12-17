<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\SignInDesk;

use Sylament\Actions\Action;
use Sylament\Panels\Enums\UserMenuPosition;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel with a topbar that puts its user menu in the sidebar footer, its profile item linking to a page.
 */
final class UserMenuSidebarPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('user-menu-sidebar')
            ->path('user-menu-sidebar')
            ->userMenu(position: UserMenuPosition::Sidebar)
            ->userMenuItems(['profile' => static fn(Action $action): Action => $action->url('/user-menu-sidebar/me')])
            ->pages([DeskHomePage::class]);
    }
}
