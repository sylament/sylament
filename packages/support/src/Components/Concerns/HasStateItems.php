<?php

declare(strict_types=1);

namespace Sylament\Support\Components\Concerns;

use Traversable;

use function Sylament\Support\blank;
use function Sylament\Support\wrap;

trait HasStateItems
{
    abstract public function getState(): mixed;

    /**
     * The state as the list its items are drawn from, empty for a blank state.
     *
     * @internal
     *
     * @return list<mixed>
     */
    protected function getWrappedState(): array
    {
        $state = $this->getState();

        if (! is_array($state) && $state instanceof Traversable) {
            $state = iterator_to_array($state, false);
        }

        if (blank($state)) {
            return [];
        }

        return array_values(wrap($state));
    }

    /**
     * @param list<mixed> $state
     * @return list<object|null>
     */
    abstract protected function getRelatedRecordsForState(array $state): array;
}
