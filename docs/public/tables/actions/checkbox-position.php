<?php

declare(strict_types=1);

use Sylament\Actions\DeleteBulkAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Enums\RecordCheckboxPosition;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->groupedBulkActions([
        DeleteBulkAction::make(),
    ])
    ->recordCheckboxPosition(RecordCheckboxPosition::AfterCells);
