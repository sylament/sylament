<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Post;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * @extends Voter<string, mixed>
 */
final class PostAbilityVoter extends Voter
{
    private const array ABILITIES = [
        'viewAny',
        'view',
        'create',
        'update',
        'delete',
        'deleteAny',
    ];

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, self::ABILITIES, true)
            && (is_string($subject) || is_object($subject))
            && is_a($subject, Post::class, true);
    }

    protected function voteOnAttribute(
        string $attribute,
        mixed $subject,
        TokenInterface $token,
        ?Vote $vote = null,
    ): bool {
        $roles = $token->getRoleNames();

        if (in_array($attribute, ['viewAny', 'create', 'deleteAny'], true)) {
            return in_array('ROLE_EDITOR', $roles, true);
        }

        if (!$subject instanceof Post) {
            return false;
        }

        $author = $subject->getAuthor()?->getEmail();

        return $author === $token->getUserIdentifier();
    }
}

return PostAbilityVoter::class;
