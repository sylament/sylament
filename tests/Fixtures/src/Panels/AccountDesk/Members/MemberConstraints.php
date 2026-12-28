<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\AccountDesk\Members;

use Sylament\Tests\Fixtures\Entity\Account;
use Symfony\Component\Validator\Attribute\ExtendsValidationFor;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Refuses an account of one name, so a save can be refused by the record itself, once the form is mapped onto it.
 */
#[ExtendsValidationFor(Account::class)]
abstract class MemberConstraints
{
    public const string REFUSED_NAME = 'Refused';

    #[Assert\NotEqualTo(self::REFUSED_NAME)]
    public string $name;
}
