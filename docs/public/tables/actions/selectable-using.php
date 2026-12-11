<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Actions\DeleteBulkAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
    ])
    ->groupedBulkActions([
        DeleteBulkAction::make(),
    ])
    ->checkIfRecordIsSelectableUsing(
        fn(Post $record): bool => $record->getStatus() !== 'published',
    );
