<?php

declare(strict_types=1);

use Sylament\Tables\Columns\Summarizers\Values;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status')
            ->summarize(
                Values::make()
                    ->bulleted(false),
            ),
    ]);
