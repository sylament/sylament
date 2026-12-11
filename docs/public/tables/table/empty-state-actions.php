<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Notifications\Notification;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->records(fn(): array => [])
    ->columns([
        TextColumn::make('title'),
    ])
    ->emptyStateActions([
        Action::make('create')
            ->label('New post')
            ->action(function (): void {
                Notification::make()
                    ->title('Post created')
                    ->send();
            }),
    ]);
