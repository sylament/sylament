<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Grouping\Group;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
    ])
    ->groups([
        Group::make('status')
            ->orderQueryUsing(
                fn(QueryBuilder $query, string $direction): QueryBuilder => $query
                    ->addOrderBy(
                        "CASE record.status WHEN 'in_review' THEN 1 "
                        . "WHEN 'draft' THEN 2 ELSE 3 END",
                        $direction === 'desc'
                            ? SortDirection::Descending
                            : SortDirection::Ascending,
                    ),
            ),
    ]);
