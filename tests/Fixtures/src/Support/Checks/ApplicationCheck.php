<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Support\Checks;

use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckContext;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;

/**
 * A class an application writes to implement the `@internal` `Check`; the fixture glob autoconfigures it as it would an application's.
 */
final class ApplicationCheck implements Check
{
    public function getSubject(): string
    {
        return 'application';
    }

    public function check(CheckContext $context): iterable
    {
        yield new Finding(Severity::Error, 'An application check ran.', 'Nothing to fix.');
    }
}
