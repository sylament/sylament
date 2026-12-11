<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Notifications\Notification;

return Action::make('message')
    ->label('Send message')
    ->action(function (): void {
        Notification::make()
            ->title('Message sent')
            ->icon('heroicons:envelope')
            ->iconColor('info')
            ->send();
    });
