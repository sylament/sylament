<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Tables\Authorization;

use Sylament\Tests\Fixtures\Entity\Product;
use Sylament\Tests\Fixtures\Infrastructure\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Lets a signed-in `User` `delete` every product but the one named "Heirloom", with a reason a user never reads; a
 * token with no such user is refused every product.
 *
 * @extends Voter<string, Product>
 */
final class DeleteVoter extends Voter
{
    public const string REASON = 'The product is voted on by name.';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === 'delete' && $subject instanceof Product;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $vote?->addReason(self::REASON);

        return $token->getUser() instanceof User && $subject->name !== 'Heirloom';
    }
}
