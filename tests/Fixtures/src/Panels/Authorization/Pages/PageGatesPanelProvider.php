<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

/**
 * The pages that refuse a user on their load and on a live request, under firewall `main`, with no `access_control`
 * rule of their own: a custom page only `ROLE_ADMIN` may open, and logbook record pages each user may open only on
 * the logbooks they own.
 */
final class PageGatesPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('page-gates')
            ->path('page-gates')
            ->pages([GatedNotesPage::class])
            ->resources([NotedLogbookResource::class]);
    }
}
