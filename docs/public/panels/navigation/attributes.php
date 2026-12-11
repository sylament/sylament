<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Navigation\NavigationGroup;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class NavigationAttributesPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('partner-desk')
            ->path('partner-desk')
            ->navigationGroups([
                'help' => NavigationGroup::make('Help')
                    ->extraSidebarAttributes(['data-analytics' => 'help-group'])
                    ->extraTopbarAttributes(['data-analytics' => 'help-menu']),
            ])
            ->navigationItems([
                NavigationItem::make('Changelog')
                    ->group('help')
                    ->url('/changelog')
                    ->extraAttributes(['data-analytics' => 'changelog-link']),
            ]);
    }
}

return NavigationAttributesPanelProvider::class;
