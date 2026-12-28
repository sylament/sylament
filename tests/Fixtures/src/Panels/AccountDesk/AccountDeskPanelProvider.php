<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel with every account page, whose users are stored {@see \Sylament\Tests\Fixtures\Entity\Account}s, behind the
 * fixture kernel's `account_desk` firewall, whose `access_control` opens the guest pages and asks `ROLE_USER` of the rest.
 */
final class AccountDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('account-desk')
            ->path('account-desk')
            ->login()
            ->registration()
            ->passwordReset()
            ->emailVerification(isRequired: false)
            ->emailChangeVerification()
            ->profile()
            ->pages([AccountHomePage::class]);
    }
}
