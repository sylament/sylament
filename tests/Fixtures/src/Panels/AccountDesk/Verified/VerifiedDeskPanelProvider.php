<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\GatedDesk\TallyPage;
use Sylament\Tests\Fixtures\Panels\RoutingReportController;

/**
 * A panel that asks for a verified address, with every account page and a route of its own, behind the fixture kernel's
 * `account_desk` firewall and its `ROLE_USER` rule: its home, its directory and one resource ask for none, its members
 * and tally pages and the resource its global search finds do.
 */
final class VerifiedDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('verified-desk')
            ->path('verified-desk')
            ->login()
            ->registration()
            ->passwordReset()
            ->emailVerification()
            ->emailChangeVerification()
            ->profile()
            ->routes(RoutingReportController::routes())
            ->pages([LobbyPage::class, MembersPage::class, TallyPage::class, DirectoryPage::class])
            ->resources([MembersGardenResource::class, PublicGardenResource::class]);
    }
}
