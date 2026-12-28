<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk;

use Sylament\Tests\Fixtures\Entity\Account;

/**
 * Names its user class itself, as a page under a firewall without an entity provider has to.
 */
final class NamedUserClassHost extends UserClassHost
{
    protected string $userClass = Account::class;
}
