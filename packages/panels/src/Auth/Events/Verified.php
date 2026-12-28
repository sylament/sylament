<?php

declare(strict_types=1);

namespace Sylament\Panels\Auth\Events;

use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Dispatched when a user has proved the email address their account holds.
 */
final readonly class Verified
{
    public function __construct(
        public UserInterface $user,
    ) {}
}
