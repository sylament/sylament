<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Checks;

use Sylament\Panels\Checks\Check;
use Sylament\Panels\Checks\CheckContext;

/**
 * A check that needs the routes, which the panels' route loader builds from the panels.
 */
final class RoutesReadingCheck implements Check
{
    public function getSubject(): string
    {
        return 'routes';
    }

    public function check(CheckContext $context): iterable
    {
        $context->getRoutes();

        return [];
    }
}
