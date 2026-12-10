<?php

declare(strict_types=1);

use Sylament\Forms\Components\Select;

return [
    Select::make('author')
        ->relationship('author', 'name')
        ->searchable()
        ->preload(),
    Select::make('tags')
        ->relationship('tags', 'name')
        ->multiple()
        ->preload(),
];
