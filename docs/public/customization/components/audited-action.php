<?php

declare(strict_types=1);

namespace App\Action;

use Psr\Log\LoggerInterface;
use Sylament\Actions\Action;
use Symfony\Component\DependencyInjection\Attribute\AsDecorator;

#[AsDecorator(decorates: Action::class)]
final class AuditedAction extends Action
{
    public function __construct(
        private readonly LoggerInterface $logger,
    ) {}

    protected function setUp(): void
    {
        parent::setUp();

        $this->logger->debug('Action made', [
            'action' => $this->getName(),
        ]);
    }
}

return AuditedAction::class;
