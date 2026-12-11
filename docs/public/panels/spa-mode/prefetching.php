<?php

declare(strict_types=1);

namespace App\Panels;

use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class SpaWikiPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('wiki')
            ->path('wiki')
            ->spa(hasPrefetching: true);
    }
}

return SpaWikiPanelProvider::class;
