<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Notifications\Notification;

return Action::make('publish')
    ->action(function (): void {
        Notification::make()
            ->title('Publishing started')
            ->body('Readers see the post in a minute.')
            ->send();
    });
