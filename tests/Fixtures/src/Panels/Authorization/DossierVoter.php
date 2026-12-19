<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Authorization;

use Sylament\Tests\Fixtures\Entity\Dossier;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;
use Symfony\Component\Security\Core\User\UserInterface;

/**
 * Answers every ability Filament asks of a resource, on dossiers alone: on the class, the six a list asks, granted to
 * `ROLE_EDITOR`; on a dossier, `view` granted to its owner and to `ROLE_AUDITOR`, and every other ability, `archive`
 * included, to its owner alone.
 *
 * @extends Voter<string, Dossier|class-string<Dossier>>
 */
final class DossierVoter extends Voter
{
    public const string REASON = 'Only its owner may touch this dossier.';

    private const array CLASS_ABILITIES = ['viewAny', 'create', 'deleteAny', 'forceDeleteAny', 'reorder', 'restoreAny'];

    private const array RECORD_ABILITIES = ['view', 'update', 'delete', 'forceDelete', 'replicate', 'restore', 'archive'];

    public function supportsAttribute(string $attribute): bool
    {
        return in_array($attribute, [...self::CLASS_ABILITIES, ...self::RECORD_ABILITIES], true);
    }

    public function supportsType(string $subjectType): bool
    {
        return $subjectType === 'string' || is_a($subjectType, Dossier::class, true);
    }

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, self::CLASS_ABILITIES, true)
            ? $subject === Dossier::class
            : in_array($attribute, self::RECORD_ABILITIES, true) && $subject instanceof Dossier;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $vote?->addReason(self::REASON);

        if (! $subject instanceof Dossier) {
            return in_array('ROLE_EDITOR', $token->getRoleNames(), true);
        }

        if ($attribute === 'view' && in_array('ROLE_AUDITOR', $token->getRoleNames(), true)) {
            return true;
        }

        return $token->getUser() instanceof UserInterface && $subject->owner === $token->getUserIdentifier();
    }
}
