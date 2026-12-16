<?php

declare(strict_types=1);

namespace Sylament\Support\Checks;

/**
 * One check `sylament:check` and `sylament:install` run; a passing check yields nothing.
 *
 * @internal
 */
interface Check
{
    /**
     * What the check looks at, as the first column of Installation's table of checks names it, which is how a failure prints the check.
     */
    public function getSubject(): string;

    /**
     * @return iterable<Finding>
     */
    public function check(CheckContext $context): iterable;
}
