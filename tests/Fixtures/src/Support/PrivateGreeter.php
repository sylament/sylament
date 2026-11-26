<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Support;

/**
 * `Greeter`'s one implementation, so the container aliases the interface to it privately; no fixture references it.
 */
final class PrivateGreeter implements Greeter
{
    public function greet(): string
    {
        return 'Hello';
    }
}
