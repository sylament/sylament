<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk;

use Sylament\Tests\Fixtures\Entity\Account;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAccountStatusException;
use Symfony\Component\Security\Core\User\UserCheckerInterface;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Refuses the sign-in of an account named "Pending", as an application whose accounts await approval does.
 */
final class PendingAccountChecker implements UserCheckerInterface
{
    public function checkPreAuth(UserInterface $user): void
    {
        if ($user instanceof Account && $user->name === 'Pending') {
            throw new CustomUserMessageAccountStatusException('Your account awaits approval.');
        }
    }

    public function checkPostAuth(UserInterface $user, ?TokenInterface $token = null): void {}
}
