<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Checks;

use Sylament\Panels\Models\Contracts\MustVerifyEmail;
use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * A user class only its own code can build, none of whose members another class can write.
 */
#[Exclude]
final class SealedUser implements MustVerifyEmail, UserInterface
{
    public private(set) string $name = '';

    public private(set) string $email = '';

    public private(set) string $password = '';

    private function __construct() {}

    public function getUserIdentifier(): string
    {
        return 'ada';
    }

    public function getRoles(): array
    {
        return [];
    }

    public function getEmailForVerification(): string
    {
        return $this->email;
    }

    public function hasVerifiedEmail(): bool
    {
        return true;
    }

    public function markEmailAsVerified(): void {}

    public function markEmailAsUnverified(): void {}
}
