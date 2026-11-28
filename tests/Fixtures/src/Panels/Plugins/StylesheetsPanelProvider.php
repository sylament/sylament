<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Plugins;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Support\Assets\Css;
use Sylament\Support\Colors\Color;

/**
 * A panel left on Sylament's sheet that registers a sheet under its own package, then the {@see StylesheetPlugin}, then
 * a second sheet under its own package again, and a teal primary, so its head prints a palette.
 */
final class StylesheetsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('panel-stylesheets')
            ->path('panel-stylesheets')
            ->assets([Css::make('panel-first', 'styles/stylesheets/panel-first.css')], 'fixtures/panel')
            ->plugin(StylesheetPlugin::make())
            ->assets([Css::make('panel-second', 'styles/stylesheets/panel-second.css')], 'fixtures/panel')
            ->colors(['primary' => Color::Teal])
            ->pages([Dashboard::class]);
    }
}
