<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Forms\Components\Field;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Filters\Filter;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
    ])
    ->filters([
        Filter::make('published')
            ->modifyFormFieldUsing(
                fn(Field $field): Field => $field
                    ->helperText('Hides the drafts and the posts in review.'),
            )
            ->query(
                fn(QueryBuilder $query): QueryBuilder => $query
                    ->andWhere('record.status = :status')
                    ->setParameter('status', 'published'),
            ),
    ]);
