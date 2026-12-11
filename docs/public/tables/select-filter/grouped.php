<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Filters\SelectFilter;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
    ])
    ->filters([
        SelectFilter::make('status')
            ->options([
                'Live' => [
                    'published' => 'Published',
                ],
                'In progress' => [
                    'in_review' => 'In review',
                    'draft' => 'Draft',
                ],
            ]),
    ]);
