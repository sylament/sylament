<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;
use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('quantity')
        ->integer()
        ->default(1),
    Select::make('currency')
        ->options([
            'eur' => 'Euro',
            'usd' => 'US dollar',
            'gbp' => 'Pound sterling',
        ])
        ->default('eur'),
];
