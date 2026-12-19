<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Support\Authorization;

use Symfony\Component\DependencyInjection\Attribute\Exclude;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;

/**
 * Casts one fixed vote on every question, with an optional reason, for a decision manager a test builds by hand; it
 * is no service, so the fixture kernel's voters never meet it.
 */
#[Exclude]
final readonly class AnsweringVoter implements VoterInterface
{
    /**
     * @param VoterInterface::ACCESS_* $answer
     */
    public function __construct(
        private int $answer,
        private ?string $reason = null,
    ) {}

    public function vote(TokenInterface $token, mixed $subject, array $attributes, ?Vote $vote = null): int
    {
        if ($this->reason !== null) {
            $vote?->addReason($this->reason);
        }

        return $this->answer;
    }
}
