<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('quantity')
        ->integer()
        ->minValue(1)
        ->maxValue(20),
];
