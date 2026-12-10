<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Forms\Components\Toggle;

return [
    TextInput::make('title')
        ->default('Quarterly report')
        ->required(),
    Toggle::make('is_published'),
];
