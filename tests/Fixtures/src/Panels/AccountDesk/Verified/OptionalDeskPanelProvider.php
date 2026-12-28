<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel whose setting asks for no verified address while one of its pages does, on a domain of its own,
 * `optional-desk.example.test`, behind the `account_desk` firewall.
 */
final class OptionalDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('verified-desk-optional')
            ->path('verified-desk-optional')
            ->domain('optional-desk.example.test')
            ->emailVerification(isRequired: false)
            ->pages([AskingPage::class, NotePage::class]);
    }
}
