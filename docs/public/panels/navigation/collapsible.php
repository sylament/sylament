<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Navigation\NavigationGroup;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class NavigationCollapsePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('support')
            ->path('support')
            ->collapsibleNavigationGroups(false)
            ->navigationGroups([
                'settings' => NavigationGroup::make('Settings')
                    ->collapsible()
                    ->collapsed(),
            ]);
    }
}

return NavigationCollapsePanelProvider::class;
