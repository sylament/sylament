<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Navigation\NavigationGroup;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

use function Symfony\Component\Translation\t;

final class NavigationGroupsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('market')
            ->path('market')
            ->navigationGroups([
                'catalog' => NavigationGroup::make(t('navigation.catalog')),
                'orders' => NavigationGroup::make(t('navigation.orders')),
            ]);
    }
}

return NavigationGroupsPanelProvider::class;
