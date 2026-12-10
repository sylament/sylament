<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;

return Section::make('Author')
    ->statePath('author')
    ->default([
        'name' => 'Ada',
    ])
    ->components([
        TextInput::make('name'),
        TextInput::make('email')
            ->default('ada@example.com'),
    ]);
