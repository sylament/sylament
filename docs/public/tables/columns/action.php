<?php

declare(strict_types=1);

use Sylament\Notifications\Notification;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title')
            ->action(function (): void {
                Notification::make()
                    ->title('Post opened')
                    ->send();
            }),
        TextColumn::make('status'),
    ]);
