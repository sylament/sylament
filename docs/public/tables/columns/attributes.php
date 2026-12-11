<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title')
            ->extraAttributes(['style' => 'font-weight: 700']),
        TextColumn::make('views')
            ->extraCellAttributes(['style' => 'font-style: italic']),
    ]);
