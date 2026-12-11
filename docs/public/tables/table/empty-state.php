<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->records(fn(): array => [])
    ->columns([
        TextColumn::make('title'),
    ])
    ->emptyStateHeading('No posts yet')
    ->emptyStateDescription('Write a post and it appears here.')
    ->emptyStateIcon('heroicons:document-text');
