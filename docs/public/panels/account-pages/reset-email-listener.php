<?php

declare(strict_types=1);

namespace App\EventListener;

use Sylament\Panels\Auth\Notifications\ResetPassword;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Mailer\Event\MessageEvent;

#[AsEventListener]
final class ResetEmailReplyToListener
{
    public function __invoke(MessageEvent $event): void
    {
        $email = $event->getMessage();

        if ($email instanceof ResetPassword) {
            $email->replyTo('support@example.com');
        }
    }
}

return ResetEmailReplyToListener::class;
