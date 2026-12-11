<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Filters\Filter;
use Sylament\Tables\Filters\Indicator;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
    ])
    ->filters([
        Filter::make('published')
            ->indicator(
                Indicator::make('Only published posts')
                    ->color('success')
                    ->removable(false),
            )
            ->query(
                fn(QueryBuilder $query): QueryBuilder => $query
                    ->andWhere('record.status = :status')
                    ->setParameter('status', 'published'),
            ),
    ]);
