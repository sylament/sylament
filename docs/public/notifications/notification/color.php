<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Notifications\Notification;

return Action::make('remind')
    ->label('Set reminder')
    ->action(function (): void {
        Notification::make()
            ->title('Reminder set')
            ->color('warning')
            ->send();
    });
