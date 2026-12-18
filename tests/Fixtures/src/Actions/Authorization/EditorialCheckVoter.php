<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions\Authorization;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\CacheableVoterInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;

/**
 * Grants an `EditorialCheck` ability to a `ROLE_ADMIN` user and denies it to anyone else, as the expression voter
 * answers an expression; it supports no string attribute, so it abstains on every other question.
 */
final class EditorialCheckVoter implements CacheableVoterInterface
{
    public function vote(TokenInterface $token, mixed $subject, array $attributes, ?Vote $vote = null): int
    {
        if (! array_any($attributes, static fn(mixed $attribute): bool => $attribute instanceof EditorialCheck)) {
            return self::ACCESS_ABSTAIN;
        }

        return in_array('ROLE_ADMIN', $token->getRoleNames(), true) ? self::ACCESS_GRANTED : self::ACCESS_DENIED;
    }

    public function supportsAttribute(string $attribute): bool
    {
        return false;
    }

    public function supportsType(string $subjectType): bool
    {
        return true;
    }
}
