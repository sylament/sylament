<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Pages\NotesPage;

/**
 * A panel with no page at its root, so its root is the home route, which redirects to its one
 * page.
 */
final class RoutingHomePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('routing-home')
            ->path('routing-home')
            ->pages([NotesPage::class]);
    }
}
