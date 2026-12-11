<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('name'),
        TextColumn::make('posts_count')
            ->counts('posts'),
        TextColumn::make('posts_sum_views')
            ->sum('posts', 'views'),
    ]);
