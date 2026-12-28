<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Guests;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\AccountDesk\AccountHomePage;

/**
 * A panel whose password reset works on a hierarchy of users.
 */
final class AttendantGuestsDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('guests-desk-attendants')
            ->path('guests-desk-attendants')
            ->passwordReset(resetAction: AttendantResetPassword::class)
            ->pages([AccountHomePage::class]);
    }
}
