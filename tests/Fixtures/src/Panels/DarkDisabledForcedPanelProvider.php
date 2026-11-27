<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel that turns dark mode off and still asks for it forced, which leaves it off.
 */
final class DarkDisabledForcedPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('dark-disabled-forced')
            ->path('dark-disabled-forced')
            ->darkMode(false, isForced: true)
            ->pages([Dashboard::class]);
    }
}
