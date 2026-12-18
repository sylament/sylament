<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Columns\TextInputColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextInputColumn::make('status')
            ->authorize(
                fn(?Post $record): bool => $record?->getStatus() === 'draft',
            ),
    ]);
