<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\Atlases\OpenAtlasResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\Dossiers\OwnedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\Larders\LarderBinResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\Larders\SealableLarderResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\Logbooks\OpenLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\ShelvedAtlases\ShelvedAtlasResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\UnguardedLogbooks\UnguardedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Managers\ViewedLogbooks\OpenViewedLogbookResource;

/**
 * The relation managers' owners under firewall `main`, with no `access_control` rule of its own: a dossier, a logbook
 * with an edit page alone, a logbook with a `view` page too and an atlas, whose edit pages embed folio managers, an
 * atlas whose edit page embeds a relation group of them alone, a larder whose bins nest under it, each bin's edit page
 * embedding its notes manager, and a logbook whose resource skips authorization, whose folios are edited by a manager
 * and on a manage-related page.
 */
final class ManagerDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('manager-desk')
            ->path('manager-desk')
            ->resources([
                OwnedDossierResource::class,
                OpenLogbookResource::class,
                OpenViewedLogbookResource::class,
                OpenAtlasResource::class,
                ShelvedAtlasResource::class,
                SealableLarderResource::class,
                LarderBinResource::class,
                UnguardedLogbookResource::class,
            ]);
    }
}
