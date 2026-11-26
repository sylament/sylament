<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Support;

/**
 * How often a template that calls it has rendered: `{{ count.next }}` prints the render's
 * ordinal, so a remembered render shows the ordinal of the render it remembers.
 */
final class RenderCount
{
    public private(set) int $renders = 0;

    public function next(): int
    {
        return ++$this->renders;
    }
}
