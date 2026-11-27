<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Enums\ThemeMode;
use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel whose default theme mode is dark.
 */
final class DarkDefaultPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('dark-default')
            ->path('dark-default')
            ->defaultThemeMode(ThemeMode::Dark)
            ->pages([Dashboard::class]);
    }
}
