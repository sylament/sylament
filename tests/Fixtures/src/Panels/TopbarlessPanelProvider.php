<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Resources\ArticleResource;

/**
 * A branded panel with no topbar whose sidebar collapses away entirely on a wide screen, over one globally searchable
 * resource, so its sidebar carries the logo, the global search and the user menu.
 */
final class TopbarlessPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('panel-topbarless')
            ->path('panel-topbarless')
            ->brandName('Acme')
            ->topbar(false)
            ->sidebarFullyCollapsibleOnDesktop()
            ->pages([Dashboard::class])
            ->resources([ArticleResource::class]);
    }
}
