<?php

declare(strict_types=1);

use App\Enum\OrderStatus;
use Sylament\Tables\Columns\SelectColumn;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('number'),
        SelectColumn::make('status')
            ->options(OrderStatus::class),
    ]);
