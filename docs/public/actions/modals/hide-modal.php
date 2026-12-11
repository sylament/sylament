<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Actions\Action;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
    ])
    ->recordActions([
        Action::make('archive')
            ->requiresConfirmation()
            ->modalHidden(
                fn(Post $record): bool => $record->getStatus() === 'draft',
            )
            ->successNotificationTitle('Post archived'),
    ]);
