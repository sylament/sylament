<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Enums\FiltersLayout;
use Sylament\Tables\Filters\Filter;
use Sylament\Tables\Filters\SelectFilter;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
    ])
    ->filters([
        SelectFilter::make('status')
            ->options([
                'published' => 'Published',
                'in_review' => 'In review',
                'draft' => 'Draft',
            ])
            ->columnSpan(2),
        Filter::make('featured')
            ->query(
                fn(QueryBuilder $query): QueryBuilder => $query
                    ->andWhere('record.featured = true'),
            ),
        Filter::make('popular')
            ->query(
                fn(QueryBuilder $query): QueryBuilder => $query
                    ->andWhere('record.views >= 1000'),
            ),
    ])
    ->filtersLayout(FiltersLayout::AboveContent)
    ->filtersFormColumns(2);
