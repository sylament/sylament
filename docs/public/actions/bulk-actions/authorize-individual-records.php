<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Actions\DeleteBulkAction;
use Sylament\Support\Authorization\DenyResponse;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
    ])
    ->toolbarActions([
        DeleteBulkAction::make()
            ->authorizeIndividualRecords(
                fn(Post $record): bool|DenyResponse => $record->getStatus() !== 'published'
                    ?: DenyResponse::make(
                        'published',
                        'Published posts cannot be deleted.',
                    ),
            ),
    ]);
