<?php

declare(strict_types=1);

use Sylament\Tables\Columns\IconColumn;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->records(fn(): array => [
        [
            'title' => 'Getting started with Symfony',
            'featured' => true,
        ],
        [
            'title' => 'Twig templates in depth',
            'featured' => false,
        ],
        [
            'title' => 'Mapping entities with Doctrine',
            'featured' => true,
        ],
    ])
    ->columns([
        TextColumn::make('title'),
        IconColumn::make('featured')
            ->boolean(),
    ]);
