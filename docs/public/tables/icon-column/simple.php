<?php

declare(strict_types=1);

use Sylament\Tables\Columns\IconColumn;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        IconColumn::make('status')
            ->icon(
                fn(mixed $state): string => match ($state) {
                    'published' => 'heroicons:check-circle',
                    'in_review' => 'heroicons:exclamation-circle',
                    default => 'heroicons:pencil-square',
                },
            ),
    ]);
