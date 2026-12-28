<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel that asks for a verified address on a domain of its own, `verified-desk.example.test`, behind the
 * `account_desk` firewall.
 */
final class HostedDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('verified-desk-hosted')
            ->path('verified-desk-hosted')
            ->domain('verified-desk.example.test')
            ->emailVerification()
            ->pages([MembersPage::class]);
    }
}
