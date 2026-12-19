<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Navigation;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedAtlases\EditedAtlasResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedDossiers\EditedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedLogbooks\EditedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedAtlases\ListedAtlasResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedDossiers\ListedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedLogbooks\ListedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedAtlases\ViewedAtlasResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedDossiers\ViewedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedLogbooks\ViewedLogbookResource;

/**
 * A panel under firewall `main` searching, per parent class, a resource with a list page alone, one with an edit page
 * and one with a view page and an edit page, and two nested folio resources that link to a page of their own, one
 * under an open ancestor and one under an ancestor that refuses every user.
 */
final class SearchDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('search-desk')
            ->path('search-desk')
            ->resources([
                ListedDossierResource::class,
                EditedDossierResource::class,
                ViewedDossierResource::class,
                ListedAtlasResource::class,
                EditedAtlasResource::class,
                ViewedAtlasResource::class,
                ListedLogbookResource::class,
                EditedLogbookResource::class,
                ViewedLogbookResource::class,
                HushedLogbookResource::class,
                HushedLogbookFolioResource::class,
                GuardedLogbookResource::class,
                GuardedLogbookFolioResource::class,
            ]);
    }
}
