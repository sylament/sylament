<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status')
            ->color(fn(mixed $state): string => match ($state) {
                'published' => 'success',
                'in_review' => 'warning',
                default => 'gray',
            }),
    ]);
