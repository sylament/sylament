<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('email')
        ->email(),
    TextInput::make('quantity')
        ->integer(),
    TextInput::make('website')
        ->url(),
];
