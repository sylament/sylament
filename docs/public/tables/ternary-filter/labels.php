<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Filters\TernaryFilter;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->filters([
        TernaryFilter::make('featured')
            ->trueLabel('Only featured posts')
            ->falseLabel('Only other posts'),
    ]);
