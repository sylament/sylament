<?php

declare(strict_types=1);

use Sylament\Tables\Columns\ImageColumn;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        ImageColumn::make('author.avatarUrl')
            ->defaultImageUrl(
                'data:image/gif;base64,R0lGODlhAQABAIAAAGtygAAAACwAAAAAAQABAAACAkQBADs=',
            ),
    ]);
