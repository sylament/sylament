<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GatedDesk;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel the fixture kernel's `access_control` gates: `ROLE_ADMIN` panel-wide, `ROLE_SUPER` on the vault page and
 * `PUBLIC_ACCESS` on the open page, under firewall `main`.
 */
final class GatedDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('gated-desk')
            ->path('gated-desk')
            ->pages([LedgerPage::class, VaultPage::class, OpenPage::class]);
    }
}
