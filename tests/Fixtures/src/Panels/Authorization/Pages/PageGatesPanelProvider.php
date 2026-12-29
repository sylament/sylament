<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\ActionedDossiers\ActionedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\ArchivedLogbooks\ArchivedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\AuditedDossiers\AuditedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\BandedDossiers\BandedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\BandedDossiers\LenientDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\HandedDossiers\HandedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\ManagedEditedAtlases\ManagedEditedAtlasResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\ManagedEditedLogbooks\ManagedEditedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\ManagedListedLogbooks\ManagedListedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\ManagedViewedLogbooks\ManagedViewedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\NarrowedDossiers\NarrowedDossierResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\OrderedFolios\OrderedFolioResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\RedactedLogbooks\RedactedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\ScribedLogbooks\ScribedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\SealedLogbooks\SealedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\VeiledDossiers\VeiledDossierFolioResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\VeiledDossiers\VeiledDossierResource;

/**
 * The pages that refuse a user on their load and on a live request, under firewall `main`, with no `access_control`
 * rule of their own: a custom page only `ROLE_ADMIN` may open; logbook record pages each user may open only on the
 * logbooks they own; logbooks whose create page only `ROLE_SCRIBE` may open; and, per owner class and per page shape,
 * logbooks and atlases whose folios are managed on a page of their own, logbooks whose folios a resource opening to
 * `ROLE_ARCHIVIST` alone speaks for there, and logbooks whose resource skips authorization yet refuses one title to
 * view and to edit, their folios managed there too; dossiers every user may list, each action asking the dossier voter;
 * dossiers an auditor may open but not edit; dossiers a create or a save hands to another owner; dossiers their owner
 * may edit but, under one title, not view, with their folios nested under them; logbooks their owner may edit but,
 * under one title, a voter refuses to view, though their resource's `canView()` allows every logbook; folios whose
 * reordering no voter answers; and dossiers whose resource's own `can*()` overrides refuse to delete and to replicate.
 */
final class PageGatesPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('page-gates')
            ->path('page-gates')
            ->pages([GatedNotesPage::class])
            ->resources([
                NotedLogbookResource::class,
                ScribedLogbookResource::class,
                ManagedListedLogbookResource::class,
                ManagedEditedLogbookResource::class,
                ManagedViewedLogbookResource::class,
                ManagedEditedAtlasResource::class,
                ArchivedLogbookResource::class,
                SealedLogbookResource::class,
                ActionedDossierResource::class,
                AuditedDossierResource::class,
                HandedDossierResource::class,
                BandedDossierResource::class,
                LenientDossierResource::class,
                VeiledDossierResource::class,
                VeiledDossierFolioResource::class,
                RedactedLogbookResource::class,
                OrderedFolioResource::class,
                NarrowedDossierResource::class,
            ]);
    }
}
