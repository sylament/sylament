<?php

declare(strict_types=1);

use Sylament\Tables\Columns\Summarizers\Sum;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('reference'),
        TextColumn::make('total')
            ->summarize(
                Sum::make()
                    ->money('EUR', divideBy: 100),
            ),
    ]);
