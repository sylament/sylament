<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->records(fn(): array => [
        [
            '__key' => '1',
            'version' => '1.2.0',
            'notes' => '<p>Adds <strong>dark mode</strong> and '
                . '<em>table filters</em>.</p>',
        ],
    ])
    ->columns([
        TextColumn::make('version'),
        TextColumn::make('notes')
            ->html(),
    ]);
