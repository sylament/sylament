<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('tags.name')
            ->listWithLineBreaks()
            ->limitList(2)
            ->expandableLimitedList(),
    ]);
