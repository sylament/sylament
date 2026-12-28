<?php

declare(strict_types=1);

namespace Sylament\Schemas\Validation;

use Symfony\Component\Security\Core\Validator\Constraints\UserPassword;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\Constraints\Composite;

/**
 * Tells the constraints that compare a value with the signed-in user's password, on their own or nested in another.
 *
 * @internal
 */
final class PasswordChecks
{
    /**
     * @param  list<Constraint> $constraints
     * @return list<Constraint>
     */
    public static function without(array $constraints): array
    {
        return array_values(array_filter($constraints, static fn(Constraint $constraint): bool => !self::isPasswordCheck($constraint)));
    }

    private static function isPasswordCheck(Constraint $constraint): bool
    {
        return $constraint instanceof UserPassword
            || ($constraint instanceof Composite && array_any($constraint->getNestedConstraints(), self::isPasswordCheck(...)));
    }
}
