<?php

declare(strict_types=1);

use Sylament\Actions\AssociateAction;
use Sylament\Actions\DissociateAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->recordTitleAttribute('title')
    ->columns([
        TextColumn::make('title'),
    ])
    ->headerActions([
        AssociateAction::make(),
    ])
    ->recordActions([
        DissociateAction::make(),
    ]);
