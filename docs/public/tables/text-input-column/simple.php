<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextInputColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextInputColumn::make('title'),
    ]);
