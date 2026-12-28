<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Events;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Dispatched when a user has been sent an email with a password reset link.
 */
final readonly class PasswordResetLinkSent
{
    public function __construct(
        public UserInterface $user,
    ) {}
}
