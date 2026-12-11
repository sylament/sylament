<?php

declare(strict_types=1);

use App\Entity\Post;
use Doctrine\ORM\QueryBuilder;
use Sylament\Tables\Columns\Summarizers\Sum;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Grouping\Group;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('views')
            ->summarize(Sum::make()),
    ])
    ->groups([
        Group::make('publishedAt')
            ->label('Month')
            ->getKeyFromRecordUsing(
                fn(Post $record): string => $record
                    ->getPublishedAt()
                    ->format('Y-m'),
            )
            ->getTitleFromRecordUsing(
                fn(Post $record): string => $record
                    ->getPublishedAt()
                    ->format('F Y'),
            )
            ->scopeQueryByKeyUsing(
                fn(QueryBuilder $query, ?string $key): QueryBuilder => $query
                    ->andWhere('record.publishedAt >= :monthStart')
                    ->andWhere('record.publishedAt < :monthEnd')
                    ->setParameter(
                        'monthStart',
                        new DateTimeImmutable("{$key}-01"),
                    )
                    ->setParameter(
                        'monthEnd',
                        new DateTimeImmutable("{$key}-01 +1 month"),
                    ),
            ),
    ]);
