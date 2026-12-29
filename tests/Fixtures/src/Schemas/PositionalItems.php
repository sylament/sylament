<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Schemas;

use Closure;
use Sylament\Schemas\Components\Group;
use Sylament\Schemas\Schema;

/**
 * A layout that draws its child schema once per record, keyed by the record's position, so
 * an item's key names another record once an earlier one is gone.
 */
class PositionalItems extends Group
{
    /**
     * @var Closure(): list<object>|null
     */
    private ?Closure $records = null;

    /**
     * @param Closure(): list<object> $records
     */
    public function records(Closure $records): static
    {
        $this->records = $records;

        return $this;
    }

    /**
     * @return array<array-key, Schema>
     */
    public function getDefaultChildSchemas(): array
    {
        $items = [];

        foreach ($this->records instanceof Closure ? ($this->records)() : [] as $position => $record) {
            $item = $this->getChildSchema()?->statePath((string) $position)->key((string) $position)->getClone()->record($record);

            if ($item instanceof Schema) {
                $items[$position] = $item;
            }
        }

        return $items;
    }
}
