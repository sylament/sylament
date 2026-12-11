<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Grouping\Group;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->groups([
        Group::make('author.name')
            ->getDescriptionFromRecordUsing(
                fn(Post $record): ?string => $record->getAuthor()?->getEmail(),
            ),
    ]);
