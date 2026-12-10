<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('min_guests')
        ->numeric(),
    TextInput::make('max_guests')
        ->numeric()
        ->gte('min_guests'),
];
