<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GatedDesk;

use Sylament\Actions\Action;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Resources\GardenResource;
use Sylament\Tests\Fixtures\Schemas\HookLog;

/**
 * A panel the fixture kernel's `access_control` gates: `ROLE_ADMIN` panel-wide, `ROLE_SUPER` on the vault page and
 * `PUBLIC_ACCESS` on the open page, under firewall `main`; its garden resource, whose record page embeds relation
 * managers and whose title turns the global search on, and its tally page draw every live component a panel page holds,
 * and its user menu holds an item that runs an action, recording its name in the hook log.
 */
final class GatedDeskPanelProvider extends PanelProvider
{
    public function __construct(
        private readonly HookLog $hookLog,
    ) {}

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('gated-desk')
            ->path('gated-desk')
            ->userMenuItems([
                Action::make('ping')->label('Ping')->action(fn() => $this->hookLog->record('ping')),
            ])
            ->pages([LedgerPage::class, VaultPage::class, OpenPage::class, TallyPage::class])
            ->resources([GardenResource::class]);
    }
}
