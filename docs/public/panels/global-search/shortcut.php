<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class SearchShortcutPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('foundry')
            ->path('foundry')
            ->globalSearchKeyBindings(['mod+k'])
            ->globalSearchFieldSuffix('⌘K');
    }
}

return SearchShortcutPanelProvider::class;
