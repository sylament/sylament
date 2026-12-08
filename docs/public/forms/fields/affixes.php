<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('price')
        ->numeric()
        ->prefix('€')
        ->suffix('per unit'),
    TextInput::make('email')
        ->email()
        ->prefixIcon('heroicons:envelope')
        ->prefixIconColor('primary'),
];
