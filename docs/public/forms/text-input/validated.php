<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('name')
        ->label('Full name')
        ->required()
        ->minLength(3)
        ->maxLength(100),
];
