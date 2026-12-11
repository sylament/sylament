<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->records(fn(): array => [
        [
            'name' => 'Ada Lovelace',
            'editor' => 'Grace Hopper',
        ],
        [
            'name' => 'Alan Turing',
            'editor' => null,
        ],
    ])
    ->columns([
        TextColumn::make('name'),
        TextColumn::make('editor')
            ->headerTooltip('Who reviews the posts of the author')
            ->emptyTooltip('No editor assigned'),
    ]);
