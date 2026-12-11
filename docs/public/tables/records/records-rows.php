<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->records(fn(): array => [
        [
            '__key' => 'getting-started',
            'title' => 'Getting started with Symfony',
            'status' => 'published',
        ],
        [
            '__key' => 'twig-in-depth',
            'title' => 'Twig templates in depth',
            'status' => 'published',
        ],
        [
            '__key' => 'testing-an-application',
            'title' => 'Testing a Symfony application',
            'status' => 'in_review',
        ],
    ])
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
    ]);
