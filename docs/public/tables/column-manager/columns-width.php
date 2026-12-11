<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('id')
            ->toggleable(),
        TextColumn::make('title'),
        TextColumn::make('author.name')
            ->toggleable(),
        TextColumn::make('status')
            ->toggleable(),
        TextColumn::make('views')
            ->toggleable(),
    ])
    ->columnManagerColumns(2)
    ->columnManagerWidth('30rem');
