<?php

declare(strict_types=1);

use Sylament\Actions\AttachAction;
use Sylament\Forms\Components\Select;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('name'),
    ])
    ->headerActions([
        AttachAction::make()
            ->recordTitleAttribute('name')
            ->recordSelect(
                fn(Select $select): Select => $select
                    ->placeholder('Choose a tag'),
            ),
    ]);
