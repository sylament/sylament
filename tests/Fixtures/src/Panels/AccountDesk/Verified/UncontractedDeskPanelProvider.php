<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel that asks for a verified address behind the `main` firewall, whose user class does not say whether it has one.
 */
final class UncontractedDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('uncontracted-desk')
            ->path('uncontracted-desk')
            ->emailVerification()
            ->pages([MembersPage::class]);
    }
}
