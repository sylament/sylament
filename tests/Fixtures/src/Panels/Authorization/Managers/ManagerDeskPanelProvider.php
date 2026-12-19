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

/**
 * The relation managers' owners under firewall `main`, with no `access_control` rule of its own: a dossier, a logbook
 * and an atlas whose edit pages embed folio managers, and a larder whose bins nest under it, each bin's edit page
 * embedding its notes manager.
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
                OpenAtlasResource::class,
                SealableLarderResource::class,
                LarderBinResource::class,
            ]);
    }
}
