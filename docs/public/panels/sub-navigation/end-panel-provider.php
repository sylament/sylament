<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Pages\Enums\SubNavigationPosition;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class SubNavigationEndPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('workspace')
            ->path('workspace')
            ->subNavigationPosition(SubNavigationPosition::End);
    }
}

return SubNavigationEndPanelProvider::class;
