<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->selectable()
    ->toolbarActions([
        Action::make('export')
            ->accessSelectedRecords()
            ->successNotificationTitle(
                fn(array $records): string => 'Posts exported: ' . count($records),
            ),
    ]);
