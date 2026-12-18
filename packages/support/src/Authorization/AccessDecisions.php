<?php

declare(strict_types=1);

namespace Sylament\Support\Authorization;

use LogicException;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;

/**
 * @internal the decisions actions' and tables' `CanBeAuthorized` build, from a bool, a closure's answer or the checker
 */
final class AccessDecisions
{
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
}
