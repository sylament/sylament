<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class LayoutFullyCollapsiblePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('archive')
            ->path('archive')
            ->sidebarFullyCollapsibleOnDesktop();
    }
}

return LayoutFullyCollapsiblePanelProvider::class;
