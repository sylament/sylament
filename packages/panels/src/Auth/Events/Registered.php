<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Events;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Dispatched when a visitor has registered an account.
 */
final readonly class Registered
{
    public function __construct(
        public UserInterface $user,
    ) {}

    public function getUser(): UserInterface
    {
        return $this->user;
    }
}
