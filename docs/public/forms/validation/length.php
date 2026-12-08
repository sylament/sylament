<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('username')
        ->minLength(3)
        ->maxLength(20),
];
