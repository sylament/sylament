<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Pages\RedactedLogbooks;

use Sylament\Tests\Fixtures\Entity\Logbook;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Answers `view` alone, on a logbook titled "Redacted" alone, denied to every user, so the owner the logbook voter
 * grants `update` may edit it but not view it; every other logbook's `view` is left to the resource's default.
 *
 * @extends Voter<string, Logbook>
 */
final class RedactedLogbookVoter extends Voter
{
    public const string REDACTED = 'Redacted';

    public function supportsAttribute(string $attribute): bool
    {
        return $attribute === 'view';
    }

    public function supportsType(string $subjectType): bool
    {
        return is_a($subjectType, Logbook::class, true);
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === 'view' && $subject instanceof Logbook && $subject->title === self::REDACTED;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return false;
    }
}
