<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Actions\EditAction;
use Sylament\Forms\Components\TextInput;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
    ])
    ->recordActions([
        EditAction::make()
            ->schema([
                TextInput::make('title'),
            ]),
    ])
    ->recordAction(
        fn(Post $record): ?string => $record->getStatus() === 'draft'
            ? 'edit'
            : null,
    );
