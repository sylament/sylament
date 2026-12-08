<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;

return [
    TextInput::make('rating')
        ->numeric()
        ->step(0.5),
];
