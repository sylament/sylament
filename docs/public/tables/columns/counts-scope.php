<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('name'),
        TextColumn::make('published_posts')
            ->counts([
                'posts as published_posts' => fn(
                    string $alias,
                    QueryBuilder $query,
                ): QueryBuilder => $query
                    ->andWhere("{$alias}.status = 'published'"),
            ]),
    ]);
