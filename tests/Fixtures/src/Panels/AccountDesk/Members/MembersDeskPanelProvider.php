<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Members;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel over the accounts themselves, behind the account desk's own firewall, so signed-in users edit the record they
 * are signed in as.
 */
final class MembersDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('profiles-desk-members')
            ->path('profiles-desk-members')
            ->resources([MemberResource::class]);
    }
}
