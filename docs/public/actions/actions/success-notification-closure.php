<?php

declare(strict_types=1);

use Sylament\Actions\Action;
use Sylament\Notifications\Notification;

return Action::make('publish')
    ->successNotificationTitle('Post published')
    ->successNotification(
        fn(Notification $notification): Notification => $notification
            ->body('Readers see it in a minute.'),
    );
