<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status')
            ->icons([
                'heroicons:pencil-square' => 'draft',
                'heroicons:exclamation-circle' => 'in_review',
                'heroicons:check-circle' => 'published',
            ]),
    ]);
