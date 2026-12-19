<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Navigation;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Authorization\Resources\ListedDossiers\ListedDossierResource;

/**
 * A panel under firewall `main` whose only searchable resource is the listed dossiers, which only `ROLE_EDITOR` may
 * list, beside logbooks that search for nothing and open to every user.
 */
final class FieldDeskPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('field-desk')
            ->path('field-desk')
            ->resources([ListedDossierResource::class, HushedLogbookResource::class]);
    }
}
