<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization;

use Sylament\Tests\Fixtures\Entity\Logbook;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Answers `update` alone, on a logbook alone, granted to its owner: every other ability on a logbook is left to the
 * resource's default.
 *
 * @extends Voter<string, Logbook>
 */
final class LogbookVoter extends Voter
{
    public function supportsAttribute(string $attribute): bool
    {
        return $attribute === 'update';
    }

    public function supportsType(string $subjectType): bool
    {
        return is_a($subjectType, Logbook::class, true);
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === 'update' && $subject instanceof Logbook;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return $token->getUser() instanceof UserInterface && $subject->owner === $token->getUserIdentifier();
    }
}
