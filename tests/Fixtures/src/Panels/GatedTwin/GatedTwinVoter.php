<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\GatedTwin;

use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/**
 * Admits everyone where an `access_control` rule asks `ROLE_ADMIN` on the twin's host, as a `PUBLIC_ACCESS` rule with
 * that `host` would.
 *
 * @extends Voter<string, Request>
 */
final class GatedTwinVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return $attribute === 'ROLE_ADMIN' && $subject instanceof Request && $subject->getHost() === GatedTwinPanelProvider::DOMAIN;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        return true;
    }
}
