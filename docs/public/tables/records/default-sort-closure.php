<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
    ])
    ->defaultSort(
        fn(QueryBuilder $query, string $direction): QueryBuilder => $query
            ->addOrderBy('record.status', $direction)
            ->addOrderBy('record.views', 'desc'),
    );
