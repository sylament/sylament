<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Members;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel over the accounts themselves, behind the account desk's own firewall, so signed-in users edit the record they
 * are signed in as, with a password reset for {@see \Sylament\Tests\Fixtures\Entity\Resident}s, whom no firewall loads.
 */
final class MembersDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('profiles-desk-members')
            ->path('profiles-desk-members')
            ->passwordReset(resetAction: ResidentResetPassword::class)
            ->resources([MemberResource::class]);
    }
}
