<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Pages\AttributedSignInPage;

/**
 * A panel that keeps dark mode and turns the theme switcher off, with a dashboard and a simple page.
 */
final class SwitcherlessPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('dark-switcherless')
            ->path('dark-switcherless')
            ->themeSwitcher(false)
            ->pages([Dashboard::class, AttributedSignInPage::class]);
    }
}
