<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Columns\TextInputColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('name'),
        TextInputColumn::make('email')
            ->prefixIcon('heroicons:envelope')
            ->prefixIconColor('primary'),
        TextInputColumn::make('editor')
            ->prefix('Edited by'),
    ]);
