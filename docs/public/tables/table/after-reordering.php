<?php

declare(strict_types=1);

use Sylament\Notifications\Notification;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('position'),
    ])
    ->defaultSort('position')
    ->reorderable('position')
    ->afterReordering(function (array $order): void {
        Notification::make()
            ->title('Order saved')
            ->body(count($order) . ' posts in their new order.')
            ->send();
    });
