<?php

declare(strict_types=1);

use Sylament\Actions\ViewAction;
use Sylament\Forms\Components\TextInput;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->recordActions([
        ViewAction::make()
            ->schema([
                TextInput::make('title'),
                TextInput::make('status'),
            ]),
    ]);
