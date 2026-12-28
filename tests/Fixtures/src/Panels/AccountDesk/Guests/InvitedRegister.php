<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Guests;

use Sylament\Panels\Auth\Pages\Register;
use Sylament\Tests\Fixtures\Entity\Account;
use Symfony\Component\HttpFoundation\Response;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * Builds each account verified, as an application that registers invited users does, and "Uninvited" as an account that
 * refuses itself; it signs an account in as a firewall whose authenticator answers nothing does.
 */
#[AsLiveComponent]
final class InvitedRegister extends Register
{
    protected function makeUser(array $data): Account
    {
        $account = ($data['name'] ?? null) === 'Uninvited' ? new UninvitedAccount() : new Account();
        $account->markEmailAsVerified();

        return $account;
    }

    protected function signIn(object $user): ?Response
    {
        parent::signIn($user);

        return null;
    }
}
