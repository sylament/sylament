<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Profiles;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel whose profile page sits in the panel's own layout and writes a new email address at once, behind the account
 * desk's own firewall.
 */
final class ProfilesDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('profiles-desk')
            ->path('profiles-desk')
            ->emailVerification(isRequired: false)
            ->profile(HookedProfile::class, isSimple: false);
    }
}
