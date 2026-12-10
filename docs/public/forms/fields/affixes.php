<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('price')
        ->prefix('€')
        ->suffix('per unit'),
    TextInput::make('email')
        ->prefixIcon('heroicons:envelope')
        ->prefixIconColor('primary'),
];
