<?php

declare(strict_types=1);

use Sylament\Actions\ReplicateAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
        TextColumn::make('views'),
    ])
    ->recordActions([
        ReplicateAction::make()
            ->excludeAttributes(['status', 'views']),
    ]);
