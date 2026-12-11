<?php

declare(strict_types=1);

use Sylament\Support\Enums\FontFamily;
use Sylament\Support\Enums\FontWeight;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title')
            ->weight(FontWeight::Bold),
        TextColumn::make('status')
            ->fontFamily(FontFamily::Mono),
    ]);
