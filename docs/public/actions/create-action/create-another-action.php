<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Actions\CreateAction;
use Sylament\Forms\Components\DateTimePicker;
use Sylament\Forms\Components\TextInput;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
    ])
    ->headerActions([
        CreateAction::make()
            ->createAnotherAction(
                fn(Action $action): Action => $action
                    ->label('Save and add another'),
            )
            ->schema([
                TextInput::make('title'),
                DateTimePicker::make('publishedAt'),
            ]),
    ]);
