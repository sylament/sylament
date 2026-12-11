<?php

declare(strict_types=1);

use Sylament\Actions\EditAction;
use Sylament\Forms\Components\TextInput;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('name'),
    ])
    ->recordActions([
        EditAction::make()
            ->schema([
                TextInput::make('name'),
                TextInput::make('editor'),
            ])
            ->mutateRecordDataUsing(function (array $data): array {
                $data['editor'] ??= 'Grace Hopper';

                return $data;
            }),
    ]);
