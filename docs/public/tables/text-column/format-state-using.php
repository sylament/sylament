<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status')
            ->formatStateUsing(
                fn(?string $state): string => mb_strtoupper((string) $state),
            ),
    ]);
