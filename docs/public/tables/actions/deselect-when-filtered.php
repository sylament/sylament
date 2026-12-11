<?php

declare(strict_types=1);

use Sylament\Actions\DeleteBulkAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Filters\TernaryFilter;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->filters([
        TernaryFilter::make('featured'),
    ])
    ->groupedBulkActions([
        DeleteBulkAction::make(),
    ])
    ->deselectAllRecordsWhenFiltered(false);
