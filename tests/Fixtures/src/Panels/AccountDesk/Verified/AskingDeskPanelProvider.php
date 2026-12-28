<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel on no domain whose setting asks for no verified address while its one page does, behind the `account_desk`
 * firewall.
 */
final class AskingDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('verified-desk-asking')
            ->path('verified-desk-asking')
            ->emailVerification(isRequired: false)
            ->pages([AskingPage::class]);
    }
}
