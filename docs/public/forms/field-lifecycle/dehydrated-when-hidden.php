<?php

declare(strict_types=1);

use Sylament\Forms\Components\Textarea;
use Sylament\Forms\Components\Toggle;
use Sylament\Schemas\State\Get;

return [
    Toggle::make('is_gift')
        ->label('This order is a gift')
        ->live(),
    Textarea::make('gift_message')
        ->default('Happy birthday!')
        ->hidden(fn(Get $get): bool => ! $get('is_gift'))
        ->dehydratedWhenHidden(),
];
