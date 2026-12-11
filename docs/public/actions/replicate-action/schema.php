<?php

declare(strict_types=1);

use Sylament\Actions\ReplicateAction;
use Sylament\Forms\Components\TextInput;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->recordActions([
        ReplicateAction::make()
            ->schema([
                TextInput::make('title'),
            ]),
    ]);
