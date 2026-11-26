<?php

declare(strict_types=1);

namespace Sylament\Forms\Validation;

use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

use function Sylament\Support\filled;

/**
 * @internal
 */
final class ProhibitedValidator extends ConstraintValidator
{
    public function validate(mixed $value, Constraint $constraint): void
    {
        if (! $constraint instanceof Prohibited) {
            throw new UnexpectedTypeException($constraint, Prohibited::class);
        }

        if (! filled($value)) {
            return;
        }

        $this->context->buildViolation($constraint->message)
            ->setParameter('{{ others }}', $constraint->others ?? '')
            ->addViolation();
    }
}
