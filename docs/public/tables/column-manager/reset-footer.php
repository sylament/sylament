<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Enums\ColumnManagerResetActionPosition;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('author.name')
            ->toggleable(),
        TextColumn::make('status')
            ->toggleable(),
    ])
    ->columnManagerResetActionPosition(
        ColumnManagerResetActionPosition::Footer,
    );
