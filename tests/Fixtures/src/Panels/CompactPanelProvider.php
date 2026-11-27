<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * A panel left on Sylament's sheet, font and sidebar width that loads the runtime `compact` theme through its own
 * entry beside `sylament`.
 */
final class CompactPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('panel-compact')
            ->path('panel-compact')
            ->importmap(['sylament', 'compact'])
            ->pages([Dashboard::class]);
    }
}
