<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\SignInDesk;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A login panel under the kernel's `main` firewall whose login page sits at another slug.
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
            ->pages([DeskHomePage::class]);
    }
}
