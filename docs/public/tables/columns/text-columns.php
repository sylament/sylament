<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn (Table $table): Table => $table
    ->records(static function (?string $search, ?string $sortColumn, ?string $sortDirection): array {
        $records = [
            ['title' => 'Field notes', 'author' => 'Ada', 'status' => 'published', 'price' => 12.5],
            ['title' => 'A short history of looms', 'author' => 'Charles', 'status' => 'draft', 'price' => 30],
            ['title' => 'Analytical engines', 'author' => 'Ada', 'status' => 'archived', 'price' => 8.99],
        ];

        if ($search !== null && $search !== '') {
            $records = array_values(array_filter($records, static fn (array $record): bool => mb_stripos($record['title'], $search) !== false));
        }

        if ($sortColumn !== null) {
            usort($records, static fn (array $a, array $b): int => ($sortDirection === 'desc' ? -1 : 1) * ($a[$sortColumn] <=> $b[$sortColumn]));
        }

        return $records;
    })
    ->columns([
        TextColumn::make('title')
            ->searchable()
            ->sortable(),
        TextColumn::make('author')
            ->label('Written by'),
        TextColumn::make('status')
            ->badge()
            ->color(fn (string $state): string => match ($state) {
                'published' => 'success',
                'draft' => 'warning',
                default => 'gray',
            }),
        TextColumn::make('price')
            ->money('EUR')
            ->sortable(),
    ]);
