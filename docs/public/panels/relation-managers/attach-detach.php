<?php

declare(strict_types=1);

use Sylament\Actions\AttachAction;
use Sylament\Actions\DetachAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->recordTitleAttribute('name')
    ->columns([
        TextColumn::make('name'),
    ])
    ->headerActions([
        AttachAction::make(),
    ])
    ->recordActions([
        DetachAction::make(),
    ]);
