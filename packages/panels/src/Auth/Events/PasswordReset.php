<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Events;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Dispatched when a user has stored a new password through a reset link.
 */
final readonly class PasswordReset
{
    public function __construct(
        public UserInterface $user,
    ) {}
}
