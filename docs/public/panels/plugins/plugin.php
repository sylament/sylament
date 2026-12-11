<?php

declare(strict_types=1);

namespace App\Panels;

use App\Plugins\BlogPlugin;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class PluginBlogPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('journal')
            ->path('journal')
            ->plugin(BlogPlugin::make());
    }
}

return PluginBlogPanelProvider::class;
