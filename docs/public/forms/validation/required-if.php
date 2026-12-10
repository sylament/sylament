<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\TextInput;

return [
    Select::make('contact_method')
        ->options([
            'email' => 'Email',
            'phone' => 'Phone',
        ]),
    TextInput::make('phone')
        ->requiredIf('contact_method', 'phone'),
];
