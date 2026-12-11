<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Filters\TernaryFilter;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
    ])
    ->filters([
        TernaryFilter::make('status')
            ->trueLabel('Published')
            ->falseLabel('In review')
            ->queries(
                true: fn(QueryBuilder $query): QueryBuilder => $query
                    ->andWhere('record.status = :status')
                    ->setParameter('status', 'published'),
                false: fn(QueryBuilder $query): QueryBuilder => $query
                    ->andWhere('record.status = :status')
                    ->setParameter('status', 'in_review'),
                blank: fn(QueryBuilder $query): QueryBuilder => $query
                    ->andWhere('record.status != :status')
                    ->setParameter('status', 'draft'),
            ),
    ]);
