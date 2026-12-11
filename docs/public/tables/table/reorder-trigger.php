<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('position'),
    ])
    ->defaultSort('position')
    ->reorderable('position')
    ->reorderRecordsTriggerAction(
        fn(Action $action, bool $isReordering): Action => $action
            ->button()
            ->label($isReordering ? 'Done' : 'Reorder posts'),
    );
