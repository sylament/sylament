<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;
use Sylament\Support\Assets\Css;

final class BlogPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('blog')
            ->path('blog')
            ->assets([
                Css::make('post-cards', 'styles/post-cards.css'),
            ]);
    }
}

return BlogPanelProvider::class;
