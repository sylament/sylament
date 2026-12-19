<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Navigation;

use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedAtlases\ListedAtlasResource;

/**
 * A panel under firewall `main` whose sidebar offers the iconed dossiers, which only `ROLE_EDITOR` may list, and the
 * listed atlases, which no voter refuses, with an item of its own under the dossiers.
 */
final class NavigationDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('navigation-desk')
            ->path('navigation-desk')
            ->resources([IconedDossierResource::class, ListedAtlasResource::class])
            ->navigationItems([
                NavigationItem::make('Dossier shelf')->parentItem(IconedDossierResource::class)->url('/dossier-shelf'),
            ]);
    }
}
