<?php

declare(strict_types=1);

use Sylament\Forms\Components\FusedGroup;
use Sylament\Forms\Components\TextInput;

return FusedGroup::make([
    TextInput::make('postcode')
        ->placeholder('Postcode')
        ->regex('/^\d{5}$/'),
    TextInput::make('city')
        ->placeholder('City'),
])
    ->belowErrorMessage('A Slovak postcode is five digits, as in 81101.')
    ->columns(['default' => 2]);
