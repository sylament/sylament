<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Members;

use Sylament\Tests\Fixtures\Entity\Account;
use Symfony\Component\Validator\Attribute\ExtendsValidationFor;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * Refuses an account of one name and one of one address, so a save can be refused by the user class itself, whatever the
 * form allows, and one of another address through a constraint on the class, in a group that comes after the first.
 */
#[ExtendsValidationFor(Account::class)]
#[Assert\GroupSequence(['Account', self::LATER_GROUP])]
#[Assert\Callback(static function (Account $account, ExecutionContextInterface $context): void {
    if ($account->email === MemberConstraints::RESERVED_EMAIL) {
        $context->buildViolation('This address is reserved.')->atPath('email')->addViolation();
    }
}, groups: [self::LATER_GROUP])]
abstract class MemberConstraints
{
    public const string REFUSED_NAME = 'Refused';

    public const string REFUSED_EMAIL = 'refused@example.com';

    public const string RESERVED_EMAIL = 'reserved@example.com';

    private const string LATER_GROUP = 'Later';

    #[Assert\NotEqualTo(self::REFUSED_NAME)]
    public string $name;

    #[Assert\NotEqualTo(self::REFUSED_EMAIL)]
    public string $email;
}
