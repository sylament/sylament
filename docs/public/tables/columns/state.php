<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('row')
            ->state(fn(?stdClass $rowLoop): mixed => $rowLoop?->iteration),
        TextColumn::make('title'),
    ]);
