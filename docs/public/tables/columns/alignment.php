<?php

declare(strict_types=1);

use Sylament\Support\Enums\Alignment;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status')
            ->alignCenter(),
        TextColumn::make('views')
            ->alignment(Alignment::End),
    ]);
