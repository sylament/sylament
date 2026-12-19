<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\ManagedEditedAtlases\ManagedEditedAtlasResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\ManagedEditedLogbooks\ManagedEditedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\ManagedListedLogbooks\ManagedListedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\ManagedViewedLogbooks\ManagedViewedLogbookResource;
use Sylament\Tests\Fixtures\Panels\Authorization\Pages\ScribedLogbooks\ScribedLogbookResource;

/**
 * The pages that refuse a user on their load and on a live request, under firewall `main`, with no `access_control`
 * rule of their own: a custom page only `ROLE_ADMIN` may open; logbook record pages each user may open only on the
 * logbooks they own; logbooks whose create page only `ROLE_SCRIBE` may open; and, per owner class and per page shape,
 * logbooks and atlases whose folios are managed on a page of their own.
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
            ]);
    }
}
