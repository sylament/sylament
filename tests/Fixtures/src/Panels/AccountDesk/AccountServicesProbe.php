<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk;

use Sylament\Panels\Auth\AccountLimiter;
use Sylament\Panels\Auth\AccountLinks;
use Sylament\Panels\Auth\AccountUsers;
use Symfony\Component\HttpKernel\Attribute\AsController;

/**
 * Hands a test the services the account pages stand on, which the compiler would otherwise inline into their one user
 * or remove: a controller is a public service.
 */
#[AsController]
final readonly class AccountServicesProbe
{
    public function __construct(
        public AccountUsers $users,
        public AccountLinks $links,
        public AccountLimiter $limiter,
        public UserClassHost $host,
        public NamedUserClassHost $namedHost,
    ) {}
}
