<?php

declare(strict_types=1);

use Sylament\Tables\Columns\IconColumn;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        IconColumn::make('status')
            ->icons([
                'heroicons:pencil-square',
                'heroicons:check-circle' => 'published',
            ]),
    ]);
