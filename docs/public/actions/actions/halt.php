<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Actions\Action;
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
            ->before(function (
                Action $action,
                Post $record,
                array $data,
            ): void {
                if ($data['title'] !== $record->getTitle()) {
                    return;
                }

                Notification::make()
                    ->title('Nothing changed')
                    ->warning()
                    ->send();

                $action->halt();
            }),
    ]);
