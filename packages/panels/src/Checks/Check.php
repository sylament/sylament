<?php

declare(strict_types=1);

namespace Sylament\Panels\Checks;

/**
 * One check `sylament:check` and `sylament:install` run; a passing check yields nothing.
 *
 * @internal
 */
interface Check
{
    /**
     * @return iterable<Finding>
     */
    public function check(CheckContext $context): iterable;
}
