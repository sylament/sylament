<?php

declare(strict_types=1);

use Sylament\Tables\Columns\SelectColumn;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('name'),
        SelectColumn::make('editor')
            ->options([
                'Ada Lovelace' => 'Ada Lovelace',
                'Grace Hopper' => 'Grace Hopper',
                'Alan Turing' => 'Alan Turing',
            ])
            ->placeholder('Choose an editor'),
    ]);
