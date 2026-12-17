<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\SignInDesk;

use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Denies its attribute to every user and asks the firewall to re-authenticate for it, as a voter that wants a fresh
 * sign-in before a sensitive page would, so the `access_control` rule naming it sends a fully signed-in user to the
 * login page.
 *
 * @extends Voter<string, mixed>
 */
final class FreshSignInVoter extends Voter
{
    public const string ATTRIBUTE = 'FRESH_SIGN_IN';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === self::ATTRIBUTE;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $vote?->requestReAuthentication($attribute);

        return false;
    }
}
