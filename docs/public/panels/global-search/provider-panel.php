<?php

declare(strict_types=1);

namespace App\Panels;

use App\Search\StaffGlobalSearchProvider;
use Sylament\Panels\Panel;
use Sylament\Panels\PanelProvider;

final class SearchProviderPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->id('campus')
            ->path('campus')
            ->globalSearch(StaffGlobalSearchProvider::class);
    }
}

return SearchProviderPanelProvider::class;
