<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('city')
        ->datalist(['Bratislava', 'Košice', 'Prague', 'Vienna']),
    TextInput::make('first_name')
        ->autocomplete('given-name'),
];
