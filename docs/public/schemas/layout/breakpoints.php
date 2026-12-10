<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;

return Section::make('Profile')
    ->columns([
        'default' => 1,
        'md' => 2,
        'xl' => 4,
    ])
    ->components([
        TextInput::make('first_name'),
        TextInput::make('last_name'),
        TextInput::make('email'),
        TextInput::make('company'),
    ]);
