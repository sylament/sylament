<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Pages\NotesPage;

/**
 * A panel whose sidebar collapses away entirely on a wide screen under its topbar.
 */
final class FullyCollapsiblePanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('panel-fully-collapsible')
            ->path('panel-fully-collapsible')
            ->sidebarFullyCollapsibleOnDesktop()
            ->pages([NotesPage::class]);
    }
}
