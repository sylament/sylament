<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Guests;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\AccountDesk\AccountHomePage;

/**
 * A panel on the account desk's firewall whose registration page makes users of another class than the firewall loads,
 * with an assigned key of two halves.
 */
final class DelegateGuestsDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('guests-desk-delegates')
            ->path('guests-desk-delegates')
            ->registration(DelegateRegister::class)
            ->pages([AccountHomePage::class]);
    }
}
