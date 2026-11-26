<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Support;

/**
 * A private service no fixture references, so the compiled container lists it and its alias as removed.
 */
final class PrivateGreeter implements Greeter
{
    public function greet(): string
    {
        return 'Hello';
    }
}
