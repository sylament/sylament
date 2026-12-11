<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Tables\Columns\Summarizers\Count;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('views')
            ->summarize(
                Count::make()
                    ->label('Drafts')
                    ->query(
                        fn(QueryBuilder $query): QueryBuilder => $query
                            ->andWhere('record.status = :status')
                            ->setParameter('status', 'draft'),
                    ),
            ),
    ]);
