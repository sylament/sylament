<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Guests;

use Sylament\Panels\Auth\Pages\PasswordReset\ResetPassword;
use Sylament\Tests\Fixtures\Entity\Account;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * Names its user class itself, as a page under a firewall without an entity provider has to.
 */
#[AsLiveComponent]
final class HostedResetPassword extends ResetPassword
{
    protected string $userClass = Account::class;
}
