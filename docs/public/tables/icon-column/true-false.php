<?php

declare(strict_types=1);

use Sylament\Tables\Columns\IconColumn;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        IconColumn::make('featured')
            ->true('heroicons:check', 'primary')
            ->false('heroicons:x-mark', 'gray'),
    ]);
