<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Notifications\Notification;

return Action::make('publish')
    ->action(function (Action $action): void {
        $action->failure();
    })
    ->failureNotificationTitle('Publishing failed')
    ->failureNotification(
        fn(Notification $notification): Notification => $notification
            ->body('Try again in a minute.'),
    );
