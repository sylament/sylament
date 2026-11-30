<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('name')
        ->label('Full name')
        ->placeholder('Ada Lovelace')
        ->required()
        ->maxLength(100),
    TextInput::make('email')
        ->email()
        ->prefixIcon('heroicons:envelope')
        ->helperText('We only use it to send your receipt.'),
];
