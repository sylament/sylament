<?php

declare(strict_types=1);

use Sylament\Tables\Columns\Summarizers\Sum;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Filters\SelectFilter;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title')
            ->searchable()
            ->sortable(),
        TextColumn::make('author.name'),
        TextColumn::make('status')
            ->badge()
            ->color(fn(mixed $state): string => match ($state) {
                'published' => 'success',
                'in_review' => 'warning',
                default => 'gray',
            }),
        TextColumn::make('publishedAt')
            ->date()
            ->sortable(),
        TextColumn::make('views')
            ->numeric()
            ->summarize(Sum::make()),
    ])
    ->filters([
        SelectFilter::make('status')
            ->options([
                'published' => 'Published',
                'in_review' => 'In review',
                'draft' => 'Draft',
            ]),
    ])
    ->defaultSort('publishedAt', 'desc');
