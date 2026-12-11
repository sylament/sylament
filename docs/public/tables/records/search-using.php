<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title')
            ->searchable(),
    ])
    ->searchUsing(
        fn(QueryBuilder $query, string $search): QueryBuilder => $query
            ->andWhere('record.title LIKE :prefix')
            ->setParameter('prefix', "{$search}%"),
    );
