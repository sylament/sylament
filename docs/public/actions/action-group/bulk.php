<?php

declare(strict_types=1);

use Sylament\Actions\BulkAction;
use Sylament\Actions\BulkActionGroup;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->toolbarActions([
        BulkActionGroup::make([
            BulkAction::make('publish')
                ->successNotificationTitle('Posts published'),
            BulkAction::make('archive')
                ->successNotificationTitle('Posts archived'),
        ]),
    ]);
