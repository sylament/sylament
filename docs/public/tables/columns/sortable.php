<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title')
            ->sortable(),
        TextColumn::make('author.name')
            ->sortable(['author.name', 'title']),
    ]);
