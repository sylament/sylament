<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('author.name')
            ->url(fn(mixed $state): string => 'https://example.com/authors?'
                . http_build_query(['name' => $state]))
            ->openUrlInNewTab(),
    ]);
