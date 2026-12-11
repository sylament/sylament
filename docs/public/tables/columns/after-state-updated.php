<?php

declare(strict_types=1);

use Sylament\Notifications\Notification;
use Sylament\Tables\Columns\TextInputColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextInputColumn::make('title')
            ->afterStateUpdated(function (): void {
                Notification::make()
                    ->title('Title saved')
                    ->send();
            }),
    ]);
