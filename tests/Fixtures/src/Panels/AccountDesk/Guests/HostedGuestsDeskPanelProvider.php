<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Guests;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\AccountDesk\AccountHomePage;

/**
 * A panel on one domain, `guests.desk.test`, whose password reset pages name their user class themselves, so they work
 * under a route import's prefix too, where the fixture kernel's `account_desk` firewall no longer covers the panel.
 */
final class HostedGuestsDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('guests-desk-hosted')
            ->path('guests-desk-hosted')
            ->domain('guests.desk.test')
            ->passwordReset(NameFindingRequestPasswordReset::class, HostedResetPassword::class)
            ->pages([AccountHomePage::class]);
    }
}
