<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Guests;

use Sylament\Panels\Auth\Pages\PasswordReset\RequestPasswordReset;
use Sylament\Tests\Fixtures\Entity\Account;
use Symfony\UX\LiveComponent\Attribute\AsLiveComponent;

/**
 * Finds an account by its name, which the typed email starts with, so the address typed need not be the address stored,
 * as with a database that matches two spellings of one; it names its user class itself, as a page under a firewall
 * without an entity provider has to.
 */
#[AsLiveComponent]
final class NameFindingRequestPasswordReset extends RequestPasswordReset
{
    protected string $userClass = Account::class;

    protected function getCredentialsFromFormData(array $data): array
    {
        $email = $data['email'] ?? null;

        return ['name' => is_string($email) ? ucfirst(explode('@', $email)[0]) : null];
    }
}
