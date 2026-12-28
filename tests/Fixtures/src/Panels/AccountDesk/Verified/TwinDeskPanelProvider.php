<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\GatedDesk\TallyPage;

/**
 * A panel that asks for no verified address and answers the verified desk's home, members and tally pages in its place on
 * a domain of its own, `twin-desk.example.test`, where every other page of the verified desk is still served.
 */
final class TwinDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('twin-desk')
            ->path('verified-desk')
            ->domain('twin-desk.example.test')
            ->pages([LobbyPage::class, MembersPage::class, TallyPage::class]);
    }
}
