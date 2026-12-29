<?php

declare(strict_types=1);

namespace App\EventListener;

use Psr\Log\LoggerInterface;
use Sylament\Panels\Auth\Events\Registered;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

#[AsEventListener]
final readonly class NewAccountListener
{
    public function __construct(
        private LoggerInterface $logger,
    ) {}

    public function __invoke(Registered $event): void
    {
        $this->logger->info('Account registered.', [
            'user' => $event->user->getUserIdentifier(),
        ]);
    }
}

return NewAccountListener::class;
