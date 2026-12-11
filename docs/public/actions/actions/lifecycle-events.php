<?php

declare(strict_types=1);

namespace App\EventListener;

use Psr\Log\LoggerInterface;
use Sylament\Actions\Events\ActionCalled;
use Sylament\Actions\Events\ActionCalling;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

final readonly class ActionAuditListener
{
    public function __construct(
        private LoggerInterface $logger,
    ) {}

    #[AsEventListener(event: ActionCalling::class)]
    public function onActionCalling(ActionCalling $event): void
    {
        $this->logger->info('Action started', [
            'action' => $event->getAction()->getName(),
        ]);
    }

    #[AsEventListener(event: ActionCalled::class)]
    public function onActionCalled(ActionCalled $event): void
    {
        $this->logger->info('Action finished', [
            'action' => $event->getAction()->getName(),
        ]);
    }
}

return ActionAuditListener::class;
