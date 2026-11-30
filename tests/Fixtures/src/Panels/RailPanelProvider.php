<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Pages\NotesPage;
use Sylament\Tests\Fixtures\Panels\Pages\SettingsPage;

/**
 * A panel whose sidebar collapses to an icon rail on a wide screen and whose pages render no breadcrumbs, holding the
 * page that names breadcrumbs and the page its breadcrumbs link to.
 */
final class RailPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('panel-rail')
            ->path('panel-rail')
            ->sidebarCollapsibleOnDesktop()
            ->breadcrumbs(false)
            ->pages([NotesPage::class, SettingsPage::class]);
    }
}
