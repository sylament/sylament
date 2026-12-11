<?php

declare(strict_types=1);

use Sylament\Support\Enums\IconPosition;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title')
            ->icon('heroicons:document-text')
            ->iconPosition(IconPosition::After),
    ]);
