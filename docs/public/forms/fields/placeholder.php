<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('email')
        ->email()
        ->placeholder('name@example.com'),
];
