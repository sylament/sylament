<?php

declare(strict_types=1);

namespace Sylament\Tests\Infrastructure\PHPUnit;

use PHPUnit\Event\Code\IssueTrigger\IssueTrigger;
use PHPUnit\Runner\DeprecationFilter;

/**
 * Leaves a deprecation Sylament itself raises (`trigger_deprecation('sylament/<pkg>', …)`) to the test that pins it
 * with `expectUserDeprecationMessage()`, so that only another vendor's deprecation fails the run.
 */
final class OwnDeprecationFilter implements DeprecationFilter
{
    public function ignores(string $message, string $file, int $line, IssueTrigger $trigger): bool
    {
        return str_starts_with($message, 'Since sylament/');
    }
}
