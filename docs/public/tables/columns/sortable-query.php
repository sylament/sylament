<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Schemas\Query\SortDirections;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('tags.name')
            ->sortable(
                query: fn(
                    QueryBuilder $query,
                    string $direction,
                ): QueryBuilder => $query
                    ->addOrderBy(
                        'SIZE(record.tags)',
                        SortDirections::from($direction),
                    ),
            ),
    ]);
