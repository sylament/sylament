<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Notifications\Notification;

return Action::make('delete')
    ->label('Delete post')
    ->icon('heroicons:trash')
    ->color('danger')
    ->requiresConfirmation()
    ->modalHeading('Delete this post?')
    ->modalDescription('Readers following a link to it will see a "not found" page.')
    ->modalSubmitActionLabel('Delete')
    ->action(static function (): void {
        Notification::make()
            ->title('Post deleted')
            ->success()
            ->send();
    });
