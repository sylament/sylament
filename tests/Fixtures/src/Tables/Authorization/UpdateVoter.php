<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables\Authorization;

use Sylament\Tests\Fixtures\Entity\ColumnKindSample;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Lets a signed-in `User` `update` every sample whose body is not "Sealed", and `tag` only the sample whose body is
 * "Tagged", so a case tells the ability, the record and the user the column asked about from either answer; a token
 * with no such user is refused both.
 *
 * @extends Voter<string, ColumnKindSample>
 */
final class UpdateVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, ['update', 'tag'], true) && $subject instanceof ColumnKindSample;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $vote?->addReason('The sample is voted on by body.');

        if (!$token->getUser() instanceof User) {
            return false;
        }

        return match ($attribute) {
            'tag' => $subject->body === 'Tagged',
            default => $subject->body !== 'Sealed',
        };
    }
}
