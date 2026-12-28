<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Guests;

use Sylament\Panels\Auth\Events\Registered;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Records each registration in the hook log, as an application's listener acts on it.
 */
#[AsEventListener]
final readonly class RegisteredRecorder
{
    public function __construct(
        private HookLog $hookLog,
    ) {}

    public function __invoke(Registered $event): void
    {
        $this->hookLog->record('registered: ' . $event->user->getUserIdentifier());
    }
}
