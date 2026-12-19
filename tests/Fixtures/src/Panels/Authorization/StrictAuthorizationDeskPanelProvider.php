<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedDossiers\ListedDossierFolioResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedDossiers\ListedDossierResource;

/**
 * A strict panel over the listed dossiers and their folios, under firewall `main`: an ability no voter answers throws.
 */
final class StrictAuthorizationDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('strict-authorization-desk')
            ->path('strict-authorization-desk')
            ->strictAuthorization()
            ->resources([
                ListedDossierResource::class,
                ListedDossierFolioResource::class,
            ]);
    }
}
