<?php

declare(strict_types=1);

use Sylament\Support\Enums\TextSize;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status')
            ->size(
                fn(mixed $state): TextSize => $state === 'published'
                    ? TextSize::Large
                    : TextSize::Small,
            ),
    ]);
