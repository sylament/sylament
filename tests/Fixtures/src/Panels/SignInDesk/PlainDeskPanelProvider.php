<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\SignInDesk;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel with a login page under the kernel's `main` firewall, which has no remember-me and no logout, to show the
 * login page and the user menu draw neither control then.
 */
final class PlainDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('plain-desk')
            ->path('plain-desk')
            ->login()
            ->pages([DeskHomePage::class]);
    }
}
