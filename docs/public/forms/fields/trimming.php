<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('username')
        ->trim()
        ->regex('/^[a-z0-9_]+$/'),
    TextInput::make('postcode')
        ->stripCharacters(' ')
        ->regex('/^\d{5}$/'),
];
