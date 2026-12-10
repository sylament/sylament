<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Icon;

return [
    Icon::make('heroicons:information-circle'),
    Icon::make('heroicons:check-circle')
        ->color('success'),
    Icon::make('heroicons:exclamation-triangle')
        ->color('warning'),
    Icon::make('heroicons:x-circle')
        ->color('danger'),
];
