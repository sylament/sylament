<?php

declare(strict_types=1);

use Sylament\Forms\Components\Checkbox;
use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('email'),
    Checkbox::make('terms')
        ->label('I accept the terms of service')
        ->accepted()
        ->dehydrated(false),
];
