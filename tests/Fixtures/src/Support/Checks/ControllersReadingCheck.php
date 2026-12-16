<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Support\Checks;

use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckContext;
use Sylament\Support\Checks\Finding;
use Sylament\Support\Checks\Severity;

/**
 * A check that notes the packages `controllers.json` registers, so a second run shows what a first one did not read.
 */
final class ControllersReadingCheck implements Check
{
    public function getSubject(): string
    {
        return 'controllers.json';
    }

    public function check(CheckContext $context): iterable
    {
        yield new Finding(Severity::Note, 'Registered: ' . implode(', ', array_keys($context->getApplicationControllers() ?? [])), 'Nothing to fix.');
    }
}
