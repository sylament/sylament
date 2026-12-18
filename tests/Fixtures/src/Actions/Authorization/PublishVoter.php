<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Actions\Authorization;

use Sylament\Tests\Fixtures\Entity\Article;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Grants `publish` on an `Article`, or on the `Article` class, to a `ROLE_ADMIN` user and denies it to anyone else
 * with a reason, which is developer text no render may show; it abstains on every other attribute and subject.
 *
 * @extends Voter<string, mixed>
 */
final class PublishVoter extends Voter
{
    public const string REASON = 'The user is no editor of this article.';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === 'publish' && ($subject instanceof Article || $subject === Article::class);
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        if (in_array('ROLE_ADMIN', $token->getRoleNames(), true)) {
            return true;
        }

        $vote?->addReason(self::REASON);

        return false;
    }
}
