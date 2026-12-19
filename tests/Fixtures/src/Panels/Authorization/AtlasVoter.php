<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization;

use Sylament\Tests\Fixtures\Entity\Atlas;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Answers `view` alone, on an atlas alone, granted to its owner: every other ability on an atlas is left to the
 * resource's default.
 *
 * @extends Voter<string, Atlas>
 */
final class AtlasVoter extends Voter
{
    public function supportsAttribute(string $attribute): bool
    {
        return $attribute === 'view';
    }

    public function supportsType(string $subjectType): bool
    {
        return is_a($subjectType, Atlas::class, true);
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === 'view' && $subject instanceof Atlas;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return $token->getUser() instanceof UserInterface && $subject->owner === $token->getUserIdentifier();
    }
}
