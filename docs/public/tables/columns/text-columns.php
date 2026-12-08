<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title')
            ->searchable()
            ->sortable(),
        TextColumn::make('author.name')
            ->label('Written by'),
        TextColumn::make('status')
            ->badge()
            ->color(fn(string $state): string => match ($state) {
                'published' => 'success',
                'in_review' => 'warning',
                default => 'gray',
            }),
        TextColumn::make('publishedAt')
            ->date()
            ->sortable(),
    ]);
