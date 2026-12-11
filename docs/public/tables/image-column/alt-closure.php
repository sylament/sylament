<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Tables\Columns\ImageColumn;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        ImageColumn::make('author.avatarUrl')
            ->defaultImageUrl(
                'data:image/gif;base64,R0lGODlhAQABAIAAAGtygAAAACwAAAAAAQABAAACAkQBADs=',
            )
            ->alt(fn(Post $record, mixed $state): string => $state === null
                ? 'Default avatar'
                : 'Avatar of ' . $record->getAuthor()?->getName()),
    ]);
