<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Profiles;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel with the links of an email change and no profile page, behind the account desk's own firewall and under no
 * access rule, so a guest reaches the links' controllers.
 */
final class UnruledProfilesDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('unruled-desk-profiles')
            ->path('unruled-desk-profiles')
            ->emailChangeVerification();
    }
}
