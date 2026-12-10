<?php

declare(strict_types=1);

use App\Entity\Post;
use Doctrine\ORM\QueryBuilder;
use Sylament\Forms\Components\TextInput;

return TextInput::make('title')
    ->unique(
        Post::class,
        modifyQueryUsing: fn(QueryBuilder $query): QueryBuilder => $query
            ->andWhere('record.status = :status')
            ->setParameter('status', 'published'),
    );
