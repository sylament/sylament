<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\SignInDesk;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A login panel under the kernel's `main` firewall whose login page sits at another slug and shows no password reveal switch.
 */
final class SlugDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('slug-desk')
            ->path('slug-desk')
            ->login()
            ->loginRouteSlug('sign-in')
            ->revealablePasswords(false)
            ->pages([DeskHomePage::class]);
    }
}
