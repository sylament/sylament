<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('first_name'),
    TextInput::make('email')
        ->label('Work email'),
];
