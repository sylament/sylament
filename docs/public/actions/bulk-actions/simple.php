<?php

declare(strict_types=1);

use Sylament\Actions\BulkAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->toolbarActions([
        BulkAction::make('export')
            ->successNotificationTitle(
                fn(array $records): string => 'Posts exported: ' . count($records),
            ),
    ]);
