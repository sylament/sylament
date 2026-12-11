<?php

declare(strict_types=1);

use Doctrine\ORM\QueryBuilder;
use Sylament\Actions\AssociateAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->headerActions([
        AssociateAction::make()
            ->recordTitleAttribute('title')
            ->recordSelectOptionsQuery(
                fn(QueryBuilder $query): QueryBuilder => $query
                    ->andWhere('record.status = :status')
                    ->setParameter('status', 'draft'),
            ),
    ]);
