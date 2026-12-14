<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\Components\Section;

return [
    Section::make('Company')
        ->disabled()
        ->components([
            TextInput::make('company_name')
                ->required()
                ->default('Acme Ltd'),
            TextInput::make('vat_number')
                ->required()
                ->default('SK2120456789'),
        ]),
    TextInput::make('order_note'),
];
