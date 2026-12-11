<?php

declare(strict_types=1);

namespace App\Sylament;

use Sylament\Panels\Pages\Dashboard;
use Sylament\Support\Contracts\ConfiguresDefaults;

final class DashboardPlacement implements ConfiguresDefaults
{
    public function configureDefaults(): void
    {
        Dashboard::navigationSort(100);
    }
}

return DashboardPlacement::class;
