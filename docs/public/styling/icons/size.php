<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;
use Sylament\Support\Enums\IconSize;

return Section::make('Publishing')
    ->icon('heroicons:calendar')
    ->iconSize(IconSize::Small)
    ->components([
        TextInput::make('slug'),
    ]);
