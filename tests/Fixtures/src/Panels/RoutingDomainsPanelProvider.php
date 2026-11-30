<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Pages\NotesPage;
use Sylament\Tests\Fixtures\Panels\Resources\ArticleResource;
use Sylament\Tests\Fixtures\Schemas\HookLog;

/**
 * A panel on two domains, `a.routing.test` and `b.routing.test`, which no other test sends: the
 * dashboard at its root, a page, the articles, and a report route of its own its
 * {@see RoutingReportController} answers; its boot records `boot routing-domains` into the
 * {@see HookLog}.
 */
final class RoutingDomainsPanelProvider extends PanelProvider
{
    public function __construct(
        private readonly HookLog $hookLog,
    ) {
    }

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('routing-domains')
            ->path('routing-domains')
            ->domains(['a.routing.test', 'b.routing.test'])
            ->pages([Dashboard::class, NotesPage::class])
            ->resources([ArticleResource::class])
            ->routes(RoutingReportController::routes())
            ->bootUsing(function (Panel $panel): void {
                $this->hookLog->record("boot {$panel->getId()}");
            });
    }
}
