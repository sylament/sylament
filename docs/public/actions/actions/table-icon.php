<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->recordActions([
        Action::make('publish')
            ->tableIcon('heroicons:paper-airplane'),
    ]);
