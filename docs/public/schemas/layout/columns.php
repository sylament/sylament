<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;

return Section::make('Shipping address')
    ->columns(2)
    ->components([
        TextInput::make('street'),
        TextInput::make('city'),
        TextInput::make('postcode'),
        TextInput::make('country'),
    ]);
