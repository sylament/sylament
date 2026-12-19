<?php

declare(strict_types=1);

namespace Sylament\Support\Authorization;

use LogicException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\VoterInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;

/**
 * @internal the decisions actions', tables' and panels' authorization builds, from a bool, a closure's answer or the
 * checker, how an abstention reads off one, and the denial every refusal throws
 */
final class AccessDecisions
{
    /**
     * The strategies Symfony ships, each of which records every vote up to the one it stops on.
     */
    private const array STRATEGIES = ['affirmative', 'consensus', 'priority', 'unanimous'];

    public static function make(bool $isGranted): AccessDecision
    {
        $decision = new AccessDecision();
        $decision->isGranted = $isGranted;

        return $decision;
    }

    /**
     * @param string $owner what answered, as the refusal names it (`the action [publish]`)
     *
     * @throws LogicException when the answer is no decision, which is never read as allowed
     */
    public static function narrow(mixed $answer, string $owner): AccessDecision
    {
        return match (true) {
            is_bool($answer) => self::make($answer),
            $answer === null => self::make(false),
            $answer instanceof AccessDecision && isset($answer->isGranted) => $answer,
            default => throw new LogicException(sprintf(
                'The authorization of %s answered a [%s], which is no decision: answer a bool, null or an AccessDecision with its isGranted set, such as a DenyResponse.',
                $owner,
                get_debug_type($answer),
            )),
        };
    }

    /**
     * Asks one ability with a decision of its own, which a checker called inside a voter would otherwise take from
     * the top of its stack; the decision is granted by what `isGranted()` returns, whether the checker filled it or not.
     */
    public static function ask(AuthorizationCheckerInterface $checker, mixed $ability, mixed $subject): AccessDecision
    {
        $decision = new AccessDecision();
        $decision->isGranted = $checker->isGranted($ability, $subject, $decision);

        return $decision;
    }

    /**
     * Whether no voter had an opinion: a decision Symfony's manager filled under one of its own strategies, granted or
     * denied, whose every vote abstains or which has none; a decision no manager filled, or one of another strategy,
     * stands as it was answered.
     */
    public static function abstained(AccessDecision $decision): bool
    {
        return in_array($decision->strategy, self::STRATEGIES, true)
            && array_all($decision->votes, static fn(Vote $vote): bool => $vote->result === VoterInterface::ACCESS_ABSTAIN);
    }

    /**
     * The refusal of a page, a resource or a manager: an `AccessDeniedHttpException` whose previous is security-core's
     * `AccessDeniedException`, so the firewall answers a guest with its entry point and a signed-in user with its
     * denial handling, and a kernel without SecurityBundle answers 403; it carries Symfony's own message, never the
     * decision's, which joins the voters' reasons.
     */
    public static function denial(?AccessDecision $decision = null, ?string $attribute = null, mixed $subject = null): AccessDeniedHttpException
    {
        $exception = new AccessDeniedException();

        if ($decision instanceof AccessDecision) {
            $exception->setAccessDecision($decision);
        }

        if ($attribute !== null) {
            $exception->setAttributes($attribute);
        }

        $exception->setSubject($subject);

        return new AccessDeniedHttpException($exception->getMessage(), $exception);
    }
}
