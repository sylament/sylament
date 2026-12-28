<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel that asks for a verified address, on which a user registers and changes their email at once.
 */
final class MembersDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('verified-desk-members')
            ->path('verified-desk-members')
            ->registration()
            ->emailVerification()
            ->profile()
            ->pages([MembersPage::class]);
    }
}
