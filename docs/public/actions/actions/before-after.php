<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Actions\EditAction;
use Sylament\Forms\Components\TextInput;
use Sylament\Notifications\Notification;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->recordActions([
        EditAction::make()
            ->schema([
                TextInput::make('title'),
            ])
            ->before(function (Post $record): void {
                Notification::make()
                    ->title('Renaming ' . $record->getTitle())
                    ->send();
            })
            ->after(function (Post $record): void {
                Notification::make()
                    ->title('Renamed to ' . $record->getTitle())
                    ->send();
            }),
    ]);
