<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Actions\Action;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->recordActions([
        Action::make('open')
            ->url(
                fn(?Post $record): string => 'https://example.com/blog/'
                    . $record?->id,
            ),
    ]);
