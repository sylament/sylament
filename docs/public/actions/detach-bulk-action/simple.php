<?php

declare(strict_types=1);

use Sylament\Actions\DetachBulkAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('name'),
    ])
    ->toolbarActions([
        DetachBulkAction::make(),
    ]);
