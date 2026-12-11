<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Filters\SelectFilter;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('author.name'),
    ])
    ->modifyQueryUsing(
        fn(QueryBuilder $query): QueryBuilder => $query
            ->leftJoin('record.author', 'author'),
    )
    ->filters([
        SelectFilter::make('writtenBy')
            ->attribute('author.name')
            ->options([
                'Ada Lovelace' => 'Ada Lovelace',
                'Grace Hopper' => 'Grace Hopper',
                'Alan Turing' => 'Alan Turing',
                'Katherine Johnson' => 'Katherine Johnson',
            ]),
    ]);
