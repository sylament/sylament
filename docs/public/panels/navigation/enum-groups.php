<?php

declare(strict_types=1);

namespace App\Panels;

use App\Enum\NavigationSection;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class NavigationEnumGroupsPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('commerce')
            ->path('commerce')
            ->navigationGroups(NavigationSection::class);
    }
}

return NavigationEnumGroupsPanelProvider::class;
