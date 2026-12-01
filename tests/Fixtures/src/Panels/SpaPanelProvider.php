<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Pages\CardSimplePage;
use Sylament\Tests\Fixtures\Panels\Pages\NotesPage;
use Sylament\Tests\Fixtures\Panels\Pages\SpaBodyPage;
use Sylament\Tests\Fixtures\Panels\Resources\ArticleResource;

/**
 * A panel that runs on Turbo Drive without prefetching, with two URL exceptions the second of which replaces the first,
 * the unsaved-changes alert and a searchable resource, so its topbar carries the global search.
 */
final class SpaPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('spa')
            ->path('spa')
            ->spa()
            ->spaUrlExceptions(['/spa/replaced'])
            ->spaUrlExceptions(static fn (): array => ['/spa/exempt*', '*/spa/other'])
            ->unsavedChangesAlerts()
            ->pages([NotesPage::class, SpaBodyPage::class, CardSimplePage::class])
            ->resources([ArticleResource::class]);
    }
}
