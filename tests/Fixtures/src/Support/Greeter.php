<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Support;

/**
 * A private service's interface, which the container aliases to its one implementation.
 */
interface Greeter
{
    public function greet(): string;
}
