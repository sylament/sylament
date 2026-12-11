<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title')
            ->width('12rem')
            ->wrap(),
        TextColumn::make('views')
            ->verticallyAlignStart(),
    ]);
