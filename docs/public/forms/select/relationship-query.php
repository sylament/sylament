<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Forms\Components\Select;

return Select::make('author')
    ->relationship(
        'author',
        'name',
        modifyQueryUsing: fn(QueryBuilder $query): QueryBuilder => $query
            ->andWhere('record.email LIKE :domain')
            ->setParameter('domain', '%@example.com'),
    );
