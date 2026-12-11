<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status')
            ->tooltip(fn(mixed $state): string => match ($state) {
                'published' => 'Visible to readers',
                'in_review' => 'Waiting for a reviewer',
                default => 'Not ready yet',
            }),
    ]);
