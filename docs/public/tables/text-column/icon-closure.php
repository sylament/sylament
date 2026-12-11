<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status')
            ->icon(
                fn(mixed $state): ?string => $state === 'published'
                    ? 'heroicons:check-circle'
                    : null,
            ),
    ]);
