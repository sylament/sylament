<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Notifications\Notification;

return Action::make('schedule')
    ->label('Schedule post')
    ->action(function (): void {
        Notification::make()
            ->title('Post scheduled')
            ->body('It goes live on <strong>March 1</strong> at 9:00.')
            ->send();
    });
