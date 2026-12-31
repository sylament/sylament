<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Schemas;

use Closure;
use Sylament\Schemas\State\Casts\Contracts\StateCast;

/**
 * A cast that changes nothing and reports each value it is given to store.
 */
class CountingStateCast implements StateCast
{
    /**
     * @param Closure(string): void $count
     */
    public function __construct(private readonly Closure $count) {}

    public function get(mixed $state): mixed
    {
        return $state;
    }

    public function set(mixed $state): mixed
    {
        ($this->count)('kind cast');

        return $state;
    }
}
