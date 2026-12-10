<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;

return Section::make('Publishing')
    ->icon('heroicons:calendar')
    ->iconColor('warning')
    ->components([
        TextInput::make('slug'),
    ]);
