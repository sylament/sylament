<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Plugins;

use Sylament\Panels\Panel;
use Sylament\Panels\Plugin;
use Sylament\Support\Assets\Css;

/**
 * A plugin whose `register()` adds its one sheet under its own package.
 */
class StylesheetPlugin extends Plugin
{
    public function getId(): string
    {
        return 'stylesheet';
    }

    public function register(Panel $panel): void
    {
        $panel->assets([Css::make('plugin', 'styles/stylesheets/plugin.css')], 'fixtures/stylesheet-plugin');
    }
}
