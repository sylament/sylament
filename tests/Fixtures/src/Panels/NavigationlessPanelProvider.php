<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Tests\Fixtures\Panels\Pages\NotesPage;

/**
 * A panel with its navigation turned off, so its shell is the topbar alone.
 */
final class NavigationlessPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('panel-navigationless')
            ->path('panel-navigationless')
            ->navigation(false)
            ->pages([NotesPage::class]);
    }
}
