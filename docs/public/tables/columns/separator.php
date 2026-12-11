<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->records(fn(): array => [
        [
            'title' => 'Getting started with Symfony',
            'tags' => 'php,symfony',
        ],
        [
            'title' => 'Twig templates in depth',
            'tags' => 'twig',
        ],
    ])
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('tags')
            ->separator(','),
    ]);
