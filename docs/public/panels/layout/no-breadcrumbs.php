<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class LayoutNoBreadcrumbsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('learning')
            ->path('learning')
            ->breadcrumbs(false);
    }
}

return LayoutNoBreadcrumbsPanelProvider::class;
