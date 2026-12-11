<?php

declare(strict_types=1);

use Sylament\Support\Enums\IconSize;
use Sylament\Tables\Columns\IconColumn;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        IconColumn::make('featured')
            ->size(
                fn(mixed $state): IconSize => $state
                    ? IconSize::ExtraLarge
                    : IconSize::Small,
            ),
    ]);
