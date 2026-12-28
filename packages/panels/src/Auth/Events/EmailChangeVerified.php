<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Events;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Dispatched when a user has moved their account to a new email address, which they have proved.
 */
final readonly class EmailChangeVerified
{
    public function __construct(
        public UserInterface $user,
        public string $previousEmail,
    ) {}

    public function getUser(): UserInterface
    {
        return $this->user;
    }

    public function getPreviousEmail(): string
    {
        return $this->previousEmail;
    }
}
