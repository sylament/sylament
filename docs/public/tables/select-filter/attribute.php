<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Filters\SelectFilter;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('author.name'),
    ])
    ->filters([
        SelectFilter::make('writtenBy')
            ->attribute('author')
            ->options([
                1 => 'Ada Lovelace',
                2 => 'Grace Hopper',
                3 => 'Alan Turing',
                4 => 'Katherine Johnson',
            ]),
    ]);
