<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Notifications\Notification;

return Action::make('export')
    ->label('Export posts')
    ->action(function (): void {
        Notification::make()
            ->title('Export ready')
            ->persistent()
            ->send();
    });
