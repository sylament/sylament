<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Actions\Action;
use Sylament\Actions\DeleteAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
    ])
    ->recordActions([
        DeleteAction::make()
            ->before(function (Action $action, Post $record): void {
                if ($record->getStatus() === 'published') {
                    $action->cancel();
                }
            }),
    ]);
