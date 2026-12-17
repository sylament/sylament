<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Infrastructure;

use Sylament\Tests\Fixtures\Panels\SignInDesk\NamedUser;
use Symfony\Component\Security\Core\Exception\UnsupportedUserException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Core\User\UserProviderInterface;

/**
 * Hands the signed-in user back unchanged on every request, so it keeps the roles its test
 * built it with and no request reads a row for it.
 *
 * @implements UserProviderInterface<User|NamedUser>
 */
final class UserProvider implements UserProviderInterface
{
    public function refreshUser(UserInterface $user): User|NamedUser
    {
        if (!$user instanceof User && !$user instanceof NamedUser) {
            throw new UnsupportedUserException(sprintf('The fixture provider refreshes only "%s" and "%s".', User::class, NamedUser::class));
        }

        return $user;
    }

    public function supportsClass(string $class): bool
    {
        return is_a($class, User::class, true) || is_a($class, NamedUser::class, true);
    }

    public function loadUserByIdentifier(string $identifier): User
    {
        if ($identifier === '') {
            throw new UserNotFoundException();
        }

        return new User($identifier);
    }
}
