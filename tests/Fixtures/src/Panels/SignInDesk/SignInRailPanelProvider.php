<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\SignInDesk;

use Sylament\Panels\Enums\UserMenuPosition;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel that draws its user menu in the sidebar, behind the fixture kernel's `signin_desk` firewall and its admin rule,
 * whose `^/signin-desk` patterns its path matches, so a user signed in on the sign-in desk reaches it with Sign out.
 */
final class SignInRailPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('signin-desk-rail')
            ->path('signin-desk-rail')
            ->userMenu(position: UserMenuPosition::Sidebar)
            ->pages([DeskHomePage::class]);
    }
}
