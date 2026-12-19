<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Navigation;

use Sylament\Panels\Navigation\NavigationBuilder;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedAtlases\ListedAtlasResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedDossiers\ListedDossierResource;

/**
 * A panel under firewall `main` whose navigation builder offers a link to the listed dossiers, which only
 * `ROLE_EDITOR` may list.
 */
final class NavigationBuilderDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('navigation-builder-desk')
            ->path('navigation-builder-desk')
            ->resources([ListedDossierResource::class, ListedAtlasResource::class])
            ->navigation(static fn(NavigationBuilder $builder): NavigationBuilder => $builder->items([
                NavigationItem::make('Dossier ledger')->url('/navigation-builder-desk/listed-dossiers'),
            ]));
    }
}
