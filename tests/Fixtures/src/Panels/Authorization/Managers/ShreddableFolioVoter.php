<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization\Managers;

use Sylament\Tests\Fixtures\Entity\Folio;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Answers `update` and `delete` on a folio titled "Shreddable" alone: `update` granted to `ROLE_EDITOR`, `delete` to
 * `ROLE_SHREDDER`; every other folio is left to the resource's default.
 *
 * @extends Voter<string, Folio>
 */
final class ShreddableFolioVoter extends Voter
{
    public const string SHREDDABLE = 'Shreddable';

    public function supportsAttribute(string $attribute): bool
    {
        return in_array($attribute, ['update', 'delete'], true);
    }

    public function supportsType(string $subjectType): bool
    {
        return is_a($subjectType, Folio::class, true);
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, ['update', 'delete'], true) && $subject instanceof Folio && $subject->title === self::SHREDDABLE;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return in_array(($attribute === 'update') ? 'ROLE_EDITOR' : 'ROLE_SHREDDER', $token->getRoleNames(), true);
    }
}
