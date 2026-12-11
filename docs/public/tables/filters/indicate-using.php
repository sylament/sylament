<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Forms\Components\DatePicker;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Filters\Filter;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('publishedAt')
            ->date(),
    ])
    ->filters([
        Filter::make('published')
            ->form([
                DatePicker::make('publishedFrom'),
                DatePicker::make('publishedBefore'),
            ])
            ->query(function (QueryBuilder $query, array $data): void {
                $from = $data['publishedFrom'] ?? null;
                $before = $data['publishedBefore'] ?? null;

                if (is_string($from) && $from !== '') {
                    $query
                        ->andWhere('record.publishedAt >= :from')
                        ->setParameter('from', $from);
                }

                if (is_string($before) && $before !== '') {
                    $query
                        ->andWhere('record.publishedAt < :before')
                        ->setParameter('before', $before);
                }
            })
            ->indicateUsing(function (array $data): array {
                $indicators = [];
                $from = $data['publishedFrom'] ?? null;
                $before = $data['publishedBefore'] ?? null;

                if (is_string($from) && $from !== '') {
                    $indicators['publishedFrom'] = 'From ' . $from;
                }

                if (is_string($before) && $before !== '') {
                    $indicators['publishedBefore'] = 'Before ' . $before;
                }

                return $indicators;
            }),
    ]);
