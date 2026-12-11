<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Navigation\NavigationBuilder;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class NavigationBuilderPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('desk')
            ->path('desk')
            ->pages([
                Dashboard::class,
            ])
            ->navigation(
                fn(NavigationBuilder $builder, Panel $panel): NavigationBuilder => $builder
                    ->items(Dashboard::getNavigationItems($panel))
                    ->group('Elsewhere', [
                        NavigationItem::make('Changelog')
                            ->url('/changelog'),
                    ]),
            );
    }
}

return NavigationBuilderPanelProvider::class;
