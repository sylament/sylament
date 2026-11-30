<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn (Table $table): Table => $table
    ->records(fn (): array => [
        ['id' => 1, 'title' => 'Field notes', 'author' => 'Ada', 'status' => 'published', 'price' => 12.5],
        ['id' => 2, 'title' => 'A short history of looms', 'author' => 'Charles', 'status' => 'draft', 'price' => 30],
        ['id' => 3, 'title' => 'Analytical engines', 'author' => 'Ada', 'status' => 'archived', 'price' => 8.99],
    ])
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('author')
            ->label('Written by'),
        TextColumn::make('status')
            ->badge()
            ->color(fn (string $state): string => match ($state) {
                'published' => 'success',
                'draft' => 'warning',
                default => 'gray',
            }),
        TextColumn::make('price')
            ->money('EUR'),
    ]);
