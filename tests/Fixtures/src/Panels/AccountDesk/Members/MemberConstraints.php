<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Members;

use Sylament\Tests\Fixtures\Entity\Account;
use Symfony\Component\Validator\Attribute\ExtendsValidationFor;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Refuses an account of one name and one of one address, so a save can be refused by the user class itself, whatever the
 * form allows.
 */
#[ExtendsValidationFor(Account::class)]
abstract class MemberConstraints
{
    public const string REFUSED_NAME = 'Refused';

    public const string REFUSED_EMAIL = 'refused@example.com';

    #[Assert\NotEqualTo(self::REFUSED_NAME)]
    public string $name;

    #[Assert\NotEqualTo(self::REFUSED_EMAIL)]
    public string $email;
}
