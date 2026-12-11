<?php

declare(strict_types=1);

use Sylament\Actions\AssociateAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->headerActions([
        AssociateAction::make()
            ->recordTitleAttribute('title')
            ->recordSelectSearchColumns(['title', 'status']),
    ]);
