<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Pages\BootedTextPage;

/**
 * A second panel listing the page {@see BootingPanelProvider} lists, with no boot callback.
 */
final class UnbootedPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('panel-unbooted')
            ->path('panel-unbooted')
            ->pages([BootedTextPage::class]);
    }
}
