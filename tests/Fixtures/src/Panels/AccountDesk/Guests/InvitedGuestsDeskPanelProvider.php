<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Guests;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\AccountDesk\AccountHomePage;

/**
 * A panel on the account desk's firewall whose registration page builds and signs in its users itself.
 */
final class InvitedGuestsDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('guests-desk-invited')
            ->path('guests-desk-invited')
            ->registration(InvitedRegister::class)
            ->pages([AccountHomePage::class]);
    }
}
