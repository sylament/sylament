<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ManagedDossiers\ManagedDossierResource;

/**
 * The managed dossiers and their relationship-table pages, under firewall `main`, with no `access_control` rule of
 * its own.
 */
final class RelationshipDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('relationship-desk')
            ->path('relationship-desk')
            ->resources([
                ManagedDossierResource::class,
            ]);
    }
}
