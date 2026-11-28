<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Support\Assets\Theme;

/**
 * A panel naming its compiled theme as a `Theme` object rather than a path.
 */
final class ThemedPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('panel-themed')
            ->path('panel-themed')
            ->theme(Theme::make('fixtures-theme', 'styles/panel-theme.css'))
            ->pages([Dashboard::class]);
    }
}
