<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel that turns dark mode off.
 */
final class LightOnlyPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('dark-disabled')
            ->path('dark-disabled')
            ->darkMode(false)
            ->pages([Dashboard::class]);
    }
}
