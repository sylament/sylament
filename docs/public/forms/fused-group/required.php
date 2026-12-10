<?php

declare(strict_types=1);

use Sylament\Forms\Components\FusedGroup;
use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\TextInput;

return FusedGroup::make([
    TextInput::make('city')
        ->placeholder('City')
        ->required(),
    Select::make('country')
        ->placeholder('Country')
        ->options([
            'at' => 'Austria',
            'cz' => 'Czechia',
            'sk' => 'Slovakia',
        ])
        ->required(),
])
    ->label('Delivery address')
    ->columns(['default' => 2]);
