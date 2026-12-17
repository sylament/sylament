<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GatedDesk;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Resources\GardenResource;

/**
 * A panel the fixture kernel's `access_control` gates: `ROLE_ADMIN` panel-wide, `ROLE_SUPER` on the vault page and
 * `PUBLIC_ACCESS` on the open page, under firewall `main`; its garden resource, whose record page embeds relation
 * managers and whose title turns the global search on, and its tally page draw every live component a panel page holds.
 */
final class GatedDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('gated-desk')
            ->path('gated-desk')
            ->pages([LedgerPage::class, VaultPage::class, OpenPage::class, TallyPage::class])
            ->resources([GardenResource::class]);
    }
}
