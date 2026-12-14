<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Pages\AnnexDeskPage;
use Sylament\Tests\Fixtures\Panels\Pages\LoanDeskPage;

/**
 * A panel that draws the loan desk beside the annex page, which names the desk as its parent only on a panel like this one.
 */
final class AnnexDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('annex-desk')
            ->path('annex-desk')
            ->pages([LoanDeskPage::class, AnnexDeskPage::class]);
    }
}
