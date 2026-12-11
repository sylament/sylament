<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Actions\DeleteAction;
use Sylament\Actions\EditAction;
use Sylament\Forms\Components\TextInput;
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
            ]),
        DeleteAction::make()
            ->hidden(
                fn(?Post $record): bool => $record?->getStatus() === 'published',
            ),
    ]);
