<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class SpaAccountingPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('accounting')
            ->path('accounting')
            ->spa()
            ->spaUrlExceptions([
                '/accounting/exports*',
                '*/statement.pdf',
            ]);
    }
}

return SpaAccountingPanelProvider::class;
