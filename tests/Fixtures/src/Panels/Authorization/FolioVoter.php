<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization;

use Sylament\Tests\Fixtures\Entity\Folio;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Answers `viewAny` and `create` on the folio class, granted to `ROLE_EDITOR`, and no ability on a folio, so every
 * question about one record is left to the resource's default.
 *
 * @extends Voter<string, class-string<Folio>>
 */
final class FolioVoter extends Voter
{
    public function supportsAttribute(string $attribute): bool
    {
        return in_array($attribute, ['viewAny', 'create'], true);
    }

    public function supportsType(string $subjectType): bool
    {
        return $subjectType === 'string';
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, ['viewAny', 'create'], true) && $subject === Folio::class;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return in_array('ROLE_EDITOR', $token->getRoleNames(), true);
    }
}
