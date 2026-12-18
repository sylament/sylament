<?php

declare(strict_types=1);

use Sylament\Actions\BulkAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;
use Twig\Markup;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
    ])
    ->toolbarActions([
        BulkAction::make('export')
            ->action(function (BulkAction $action): void {
                $action->reportCompleteBulkProcessingFailure();
            })
            ->failureNotificationTitle('Export failed')
            ->failureNotificationBody(
                fn(int $failureCount): Markup => new Markup(
                    "<p><strong>{$failureCount}</strong> posts were not exported.</p>",
                    'UTF-8',
                ),
            ),
    ]);
