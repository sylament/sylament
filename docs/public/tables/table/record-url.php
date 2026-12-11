<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->recordUrl(fn(Post $record): string => '/posts/' . $record->id);
