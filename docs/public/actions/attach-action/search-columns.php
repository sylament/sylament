<?php

declare(strict_types=1);

use Sylament\Actions\AttachAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('name'),
    ])
    ->headerActions([
        AttachAction::make()
            ->recordTitleAttribute('name')
            ->recordSelectSearchColumns(['name', 'description']),
    ]);
