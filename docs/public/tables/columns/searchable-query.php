<?php

declare(strict_types=1);

use Doctrine\ORM\Query\Expr\Comparison;
use Doctrine\ORM\QueryBuilder;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status')
            ->searchable(
                query: fn(
                    QueryBuilder $query,
                    string $search,
                ): Comparison => $query->expr()->eq(
                    'record.status',
                    $query->expr()->literal($search),
                ),
            ),
    ]);
