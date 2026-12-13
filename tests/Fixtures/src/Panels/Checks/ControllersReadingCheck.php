<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Checks;

use Sylament\Panels\Checks\Check;
use Sylament\Panels\Checks\CheckContext;
use Sylament\Panels\Checks\Finding;
use Sylament\Panels\Checks\Severity;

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
