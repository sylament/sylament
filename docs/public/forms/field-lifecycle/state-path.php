<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;

return [
    TextInput::make('title'),
    Section::make('Author')
        ->statePath('author')
        ->components([
            TextInput::make('name'),
            TextInput::make('email'),
        ]),
];
