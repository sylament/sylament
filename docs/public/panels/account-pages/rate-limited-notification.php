<?php

declare(strict_types=1);

namespace App\Sylament\Pages;

use Sylament\Notifications\Notification;
use Sylament\Panels\Auth\Pages\Register;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

#[AsLiveComponent]
final class RegisterWithWaitNotice extends Register
{
    protected function getRateLimitedNotification(int $seconds): Notification
    {
        return Notification::make()
            ->danger()
            ->title('Too many attempts')
            ->body(sprintf(
                'Wait %d seconds, or write to support@example.com.',
                $seconds,
            ));
    }
}

return RegisterWithWaitNotice::class;
