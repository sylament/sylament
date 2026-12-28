<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Guests;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\Mailer\Event\MessageEvent;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mime\Address;

/**
 * Fails the sending of an email to `unreachable@example.com`, as a mail server that refuses the recipient does.
 */
#[AsEventListener]
final class UnreachableRecipient
{
    public function __invoke(MessageEvent $event): void
    {
        if (array_any($event->getEnvelope()->getRecipients(), static fn(Address $recipient): bool => $recipient->getAddress() === 'unreachable@example.com')) {
            throw new TransportException('The recipient was refused.');
        }
    }
}
