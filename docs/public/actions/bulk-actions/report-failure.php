<?php

declare(strict_types=1);

use App\Entity\Post;
use Sylament\Actions\BulkAction;
use Sylament\Tables\Columns\TextColumn;
use Sylament\Tables\Table;

return fn(Table $table): Table => $table
    ->columns([
        TextColumn::make('title'),
        TextColumn::make('status'),
    ])
    ->toolbarActions([
        BulkAction::make('export')
            ->action(function (BulkAction $action, array $records): void {
                foreach ($records as $post) {
                    if (
                        $post instanceof Post
                        && $post->getStatus() === 'draft'
                    ) {
                        $action->reportBulkProcessingFailure();
                    }
                }
            })
            ->successNotificationTitle('Posts exported')
            ->failureNotificationTitle(
                fn(int $successCount, int $totalCount): string => "Exported {$successCount} of {$totalCount} posts",
            ),
    ]);
