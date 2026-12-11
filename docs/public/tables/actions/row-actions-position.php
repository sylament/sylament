<?php

declare(strict_types=1);

use Sylament\Actions\DeleteAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Enums\RecordActionsPosition;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->recordActions(
        [
            DeleteAction::make(),
        ],
        position: RecordActionsPosition::BeforeCells,
    );
