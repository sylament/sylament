<?php

declare(strict_types=1);

use Sylament\Forms\Components\FusedGroup;
use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\TextInput;

return FusedGroup::make([
    TextInput::make('city')
        ->placeholder('City'),
    Select::make('country')
        ->placeholder('Country')
        ->options([
            'at' => 'Austria',
            'cz' => 'Czechia',
            'sk' => 'Slovakia',
        ]),
])
    ->label('Delivery address')
    ->hiddenLabel()
    ->key('delivery_address')
    ->columns(['default' => 2]);
