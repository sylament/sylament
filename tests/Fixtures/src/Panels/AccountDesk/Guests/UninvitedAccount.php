<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Guests;

use Sylament\Tests\Fixtures\Entity\Account;
use Symfony\Component\Validator\Constraints\Callback;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * An account whose own validation refuses it as a whole, under no property.
 */
final class UninvitedAccount extends Account
{
    #[Callback]
    public function refuse(ExecutionContextInterface $context): void
    {
        $context->addViolation('No invitation names you.');
    }
}
