<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Filters\SelectFilter;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('views'),
    ])
    ->filters([
        SelectFilter::make('reach')
            ->options([
                'popular' => '1,000 views or more',
                'quiet' => 'Fewer than 1,000 views',
            ])
            ->query(function (QueryBuilder $query, array $data): void {
                $condition = match ($data['value'] ?? null) {
                    'popular' => 'record.views >= 1000',
                    'quiet' => 'record.views < 1000',
                    default => null,
                };

                if ($condition !== null) {
                    $query->andWhere($condition);
                }
            }),
    ]);
