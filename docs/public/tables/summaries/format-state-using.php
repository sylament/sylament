<?php

declare(strict_types=1);

use Sylament\Tables\Columns\Summarizers\Sum;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('views')
            ->summarize(
                Sum::make()
                    ->formatStateUsing(
                        fn(int|float|null $state): string => round(($state ?? 0) / 1000, 1) . 'k views',
                    ),
            ),
    ]);
