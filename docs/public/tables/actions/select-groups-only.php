<?php

declare(strict_types=1);

use Sylament\Actions\DeleteBulkAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->defaultGroup('status')
    ->groupedBulkActions([
        DeleteBulkAction::make(),
    ])
    ->selectGroupsOnly();
