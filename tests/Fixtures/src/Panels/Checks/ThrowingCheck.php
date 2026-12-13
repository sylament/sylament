<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Checks;

use RuntimeException;
use Sylament\Panels\Checks\Check;
use Sylament\Panels\Checks\CheckContext;

/**
 * A check that throws a message of its own.
 */
final class ThrowingCheck implements Check
{
    public function getSubject(): string
    {
        return 'importmap.php';
    }

    public function check(CheckContext $context): iterable
    {
        throw new RuntimeException('The importmap closure is broken.');
    }
}
