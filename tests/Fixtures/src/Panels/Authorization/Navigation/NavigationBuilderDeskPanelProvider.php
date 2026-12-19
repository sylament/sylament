<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Navigation;

use Sylament\Panels\Navigation\NavigationBuilder;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedAtlases\ListedAtlasResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedDossiers\ListedDossierResource;

/**
 * A panel under firewall `main` whose navigation builder offers the item of the listed dossiers, which only
 * `ROLE_EDITOR` may list.
 */
final class NavigationBuilderDeskPanelProvider extends PanelProvider
{
    public function __construct(private readonly ResourceRegistry $resources) {}

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('navigation-builder-desk')
            ->path('navigation-builder-desk')
            ->resources([ListedDossierResource::class, ListedAtlasResource::class])
            ->navigation(fn(NavigationBuilder $builder, Panel $panel): NavigationBuilder => $builder->items(
                $this->resources->get(ListedDossierResource::class)->getNavigationItems($panel),
            ));
    }
}
