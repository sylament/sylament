<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Forms\Components\Toggle;
use Sylament\Schemas\Components\Section;
use Sylament\Schemas\State\Get;

return [
    Toggle::make('has_shipping_address')
        ->label('Ship to another address')
        ->live(),
    Section::make('Shipping address')
        ->hidden(fn(Get $get): bool => ! $get('has_shipping_address'))
        ->components([
            TextInput::make('street')
                ->required(),
            TextInput::make('city'),
        ]),
];
