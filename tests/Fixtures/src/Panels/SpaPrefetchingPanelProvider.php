<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Resources\ArticleResource;

/**
 * A panel that runs on Turbo Drive and lets it prefetch a link on hover, with no topbar, so its sidebar carries the
 * global search.
 */
final class SpaPrefetchingPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('spa-prefetching')
            ->path('spa-prefetching')
            ->spa(hasPrefetching: true)
            ->topbar(false)
            ->pages([Dashboard::class])
            ->resources([ArticleResource::class]);
    }
}
