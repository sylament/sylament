<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->records(fn(): array => [
        [
            '__key' => '1',
            'name' => 'Desk lamp',
            'price' => 4900,
        ],
        [
            '__key' => '2',
            'name' => 'Standing desk',
            'price' => 129900,
        ],
    ])
    ->columns([
        TextColumn::make('name'),
        TextColumn::make('price')
            ->money('EUR', divideBy: 100),
    ]);
