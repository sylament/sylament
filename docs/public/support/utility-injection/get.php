<?php

declare(strict_types=1);

use Sylament\Forms\Components\TextInput;
use Sylament\Schemas\State\Get;

return [
    TextInput::make('title')
        ->live(),
    TextInput::make('meta_title')
        ->label('SEO title')
        ->placeholder(fn(Get $get): mixed => $get('title')),
];
