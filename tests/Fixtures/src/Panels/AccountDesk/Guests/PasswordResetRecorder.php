<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Guests;

use Sylament\Panels\Auth\Events\PasswordReset;
use Sylament\Panels\Auth\Events\PasswordResetLinkSent;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Records each reset link sent and each password reset in the hook log, as an application's listener acts on them.
 */
final readonly class PasswordResetRecorder
{
    public function __construct(
        private HookLog $hookLog,
    ) {}

    #[AsEventListener]
    public function onPasswordResetLinkSent(PasswordResetLinkSent $event): void
    {
        $this->hookLog->record('password reset link sent: ' . $event->user->getUserIdentifier());
    }

    #[AsEventListener]
    public function onPasswordReset(PasswordReset $event): void
    {
        $this->hookLog->record('password reset: ' . $event->user->getUserIdentifier());
    }
}
