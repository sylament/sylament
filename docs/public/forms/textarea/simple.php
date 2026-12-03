<?php

declare(strict_types=1);

use Sylament\Forms\Components\Textarea;

return [
    Textarea::make('message')
        ->label('Your message')
        ->placeholder('How can we help?')
        ->required()
        ->maxLength(500),
];
