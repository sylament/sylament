<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Actions\DeleteAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->recordActions([
        DeleteAction::make()
            ->recordTitle(
                fn(Post $record): string => $record->getTitle() . ' by '
                    . $record->getAuthor()?->getName(),
            ),
    ]);
