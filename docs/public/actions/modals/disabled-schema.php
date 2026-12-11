<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Actions\Action;
use Sylament\Forms\Components\TextInput;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->recordActions([
        Action::make('review')
            ->schema([
                TextInput::make('title'),
                TextInput::make('status'),
            ])
            ->fillForm(
                fn(Post $record): array => [
                    'title' => $record->getTitle(),
                    'status' => $record->getStatus(),
                ],
            )
            ->disabledSchema()
            ->successNotificationTitle('Post approved'),
    ]);
