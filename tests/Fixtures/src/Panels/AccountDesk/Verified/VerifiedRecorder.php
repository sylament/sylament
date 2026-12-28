<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Verified;

use Sylament\Panels\Auth\Events\Verified;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Records each verified address in the hook log, as an application's listener acts on it.
 */
#[AsEventListener]
final readonly class VerifiedRecorder
{
    public function __construct(
        private HookLog $hookLog,
    ) {}

    public function __invoke(Verified $event): void
    {
        $this->hookLog->record('verified: ' . $event->user->getUserIdentifier());
    }
}
