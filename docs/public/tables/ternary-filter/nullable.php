<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Filters\TernaryFilter;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('name'),
    ])
    ->filters([
        TernaryFilter::make('avatarUrl')
            ->label('Avatar URL')
            ->nullable(),
    ]);
