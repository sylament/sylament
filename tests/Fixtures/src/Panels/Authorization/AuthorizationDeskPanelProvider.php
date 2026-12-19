<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedAtlases\EditedAtlasFolioResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedAtlases\EditedAtlasResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedDossiers\EditedDossierFolioResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedDossiers\EditedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedLogbooks\EditedLogbookFolioResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\EditedLogbooks\EditedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedAtlases\ListedAtlasFolioResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedAtlases\ListedAtlasResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedDossiers\ListedDossierFolioResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedDossiers\ListedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedLogbooks\ListedLogbookFolioResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedLogbooks\ListedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedAtlases\ViewedAtlasFolioResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedAtlases\ViewedAtlasResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedDossiers\ViewedDossierFolioResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedDossiers\ViewedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedLogbooks\ViewedLogbookFolioResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ViewedLogbooks\ViewedLogbookResource;

/**
 * The authorization family under firewall `main`, with no `access_control` rule of its own: per parent class, a
 * resource with a list page alone, one with an edit page and one with a custom `view` page and an edit page, each with
 * its folios nested under it.
 */
final class AuthorizationDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('authorization-desk')
            ->path('authorization-desk')
            ->resources([
                ListedDossierResource::class,
                ListedDossierFolioResource::class,
                EditedDossierResource::class,
                EditedDossierFolioResource::class,
                ViewedDossierResource::class,
                ViewedDossierFolioResource::class,
                ListedLogbookResource::class,
                ListedLogbookFolioResource::class,
                EditedLogbookResource::class,
                EditedLogbookFolioResource::class,
                ViewedLogbookResource::class,
                ViewedLogbookFolioResource::class,
                ListedAtlasResource::class,
                ListedAtlasFolioResource::class,
                EditedAtlasResource::class,
                EditedAtlasFolioResource::class,
                ViewedAtlasResource::class,
                ViewedAtlasFolioResource::class,
            ]);
    }
}
