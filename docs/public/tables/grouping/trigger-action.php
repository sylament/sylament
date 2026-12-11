<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
    ])
    ->groups(['status'])
    ->groupingSettingsInDropdownOnDesktop()
    ->groupRecordsTriggerAction(
        fn(Action $action): Action => $action->button(),
    );
