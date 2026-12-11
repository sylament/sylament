<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status')
            ->colors([
                'success' => 'published',
                'warning' => 'in_review',
                'gray' => 'draft',
            ]),
    ]);
