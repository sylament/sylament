<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Pages\AnnexDeskPage;

/**
 * A panel that draws the annex page without the loan desk its page names as parent on a panel that draws both.
 */
final class AnnexOnlyPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('annex-only')
            ->path('annex-only')
            ->pages([AnnexDeskPage::class]);
    }
}
