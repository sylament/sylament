<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Actions\AttachAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('name'),
    ])
    ->headerActions([
        AttachAction::make()
            ->recordTitleAttribute('name')
            ->recordSelectOptionsQuery(
                fn(QueryBuilder $query): QueryBuilder => $query
                    ->andWhere('record.name != :name')
                    ->setParameter('name', 'twig'),
            ),
    ]);
