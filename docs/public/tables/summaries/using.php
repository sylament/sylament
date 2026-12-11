<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Tables\Columns\Summarizers\Summarizer;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('views')
            ->summarize(
                Summarizer::make()
                    ->label('Featured')
                    ->using(
                        fn(QueryBuilder $query): int => (int) $query
                            ->select('COUNT(record.id)')
                            ->andWhere('record.featured = true')
                            ->getQuery()
                            ->getSingleScalarResult(),
                    ),
            ),
    ]);
