<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Pages\AttributedSignInPage;

/**
 * A panel that turns dark mode off, with a dashboard and a simple page.
 */
final class DarkDisabledPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('dark-disabled')
            ->path('dark-disabled')
            ->darkMode(false)
            ->pages([Dashboard::class, AttributedSignInPage::class]);
    }
}
