<?php

declare(strict_types=1);

use Sylament\Tables\Columns\SelectColumn;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        SelectColumn::make('status')
            ->options([
                'draft' => 'Draft',
                'in_review' => 'In review',
                'published' => 'Published',
            ]),
    ]);
