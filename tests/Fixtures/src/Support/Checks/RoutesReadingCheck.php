<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Support\Checks;

use Sylament\Support\Checks\Check;
use Sylament\Support\Checks\CheckContext;

/**
 * A check that needs the routes.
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
