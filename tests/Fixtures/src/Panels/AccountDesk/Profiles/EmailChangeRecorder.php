<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Profiles;

use Sylament\Panels\Auth\Events\EmailChangeVerified;
use Sylament\Tests\Fixtures\Schemas\HookLog;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;

/**
 * Records each completed email change in the request's {@see HookLog}.
 */
#[AsEventListener]
final readonly class EmailChangeRecorder
{
    public function __construct(private HookLog $hookLog) {}

    public function __invoke(EmailChangeVerified $event): void
    {
        $this->hookLog->record(sprintf('%s moved to %s', $event->previousEmail, $event->user->getUserIdentifier()));
    }
}
