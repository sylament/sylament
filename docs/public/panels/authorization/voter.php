<?php

declare(strict_types=1);

namespace App\Security;

use App\Entity\Post;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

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
        'forceDelete',
        'forceDeleteAny',
        'reorder',
        'replicate',
        'restore',
        'restoreAny',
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

        $onEveryPost = ['deleteAny', 'forceDeleteAny', 'reorder', 'restoreAny'];

        if (in_array($attribute, $onEveryPost, true)) {
            return in_array('ROLE_ADMIN', $roles, true);
        }

        if (in_array($attribute, ['viewAny', 'create'], true)) {
            return in_array('ROLE_EDITOR', $roles, true);
        }

        if (!$subject instanceof Post || !$token->getUser() instanceof UserInterface) {
            return false;
        }

        $author = $subject->getAuthor()?->getEmail();

        return $author === $token->getUserIdentifier();
    }
}

return PostAbilityVoter::class;
