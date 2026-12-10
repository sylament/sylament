<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('password')
        ->password()
        ->confirmed(),
    TextInput::make('password_confirmation')
        ->password(),
];
