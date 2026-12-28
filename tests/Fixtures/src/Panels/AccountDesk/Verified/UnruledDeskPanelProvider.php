<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel that asks for a verified address behind the `account_desk` firewall, where no `access_control` rule covers it:
 * no page sits at its root, so its home redirects, and its global search posts there.
 */
final class UnruledDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('unruled-desk')
            ->path('unruled-desk')
            ->emailVerification()
            ->pages([MembersPage::class])
            ->resources([MembersGardenResource::class]);
    }
}
