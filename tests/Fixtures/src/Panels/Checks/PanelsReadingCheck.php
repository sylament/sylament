<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Checks;

use Sylament\Panels\Checks\Check;
use Sylament\Panels\Checks\CheckContext;

/**
 * A check that needs the panels and finds nothing in them.
 */
final class PanelsReadingCheck implements Check
{
    public function getSubject(): string
    {
        return 'panels';
    }

    public function check(CheckContext $context): iterable
    {
        $context->getPanels();

        return [];
    }
}
