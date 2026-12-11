<?php

declare(strict_types=1);

use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Columns\ViewColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        ViewColumn::make('views')
            ->template('sylament/tables/columns/views-bar.html.twig')
            ->templateData(['total' => 2500]),
    ]);
