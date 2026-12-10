<?php

declare(strict_types=1);

use Sylament\Schemas\Components\Icon;
use Sylament\Support\Enums\IconSize;

return [
    Icon::make('heroicons:calendar')
        ->size(IconSize::ExtraSmall),
    Icon::make('heroicons:calendar')
        ->size(IconSize::Small),
    Icon::make('heroicons:calendar')
        ->size(IconSize::Medium),
    Icon::make('heroicons:calendar')
        ->size(IconSize::Large),
    Icon::make('heroicons:calendar')
        ->size(IconSize::ExtraLarge),
    Icon::make('heroicons:calendar')
        ->size(IconSize::TwoExtraLarge),
];
