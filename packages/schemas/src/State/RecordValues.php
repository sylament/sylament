<?php

declare(strict_types=1);

namespace Sylament\Schemas\State;

use function Sylament\Support\blank;

/**
 * What one walk of a record reaches ({@see PropertyAccessor::walkRecord()}): the values, depth-first, each at the index
 * of its related record, and whether the walk crossed a collection, which makes a list of them.
 *
 * @internal
 */
final readonly class RecordValues
{
    /**
     * @param list<mixed>       $values
     * @param list<object|null> $relatedRecords the record each value was read off, null for a value read without
     *                                          leaving the walked record, or with no record behind it
     */
    public function __construct(
        public array $values,
        public array $relatedRecords,
        public bool $isList,
    ) {}

    /**
     * Drops blank values, and repeats when asked, each with its related record.
     */
    public function withoutBlanks(bool $isDistinct = false): self
    {
        $values = array_filter($this->values, static fn(mixed $value): bool => ! blank($value));

        if ($isDistinct) {
            $values = array_unique($values, SORT_REGULAR);
        }

        $relatedRecords = [];

        foreach (array_keys($values) as $index) {
            $relatedRecords[] = $this->relatedRecords[$index];
        }

        return new self(array_values($values), $relatedRecords, $this->isList);
    }

    /**
     * null for an empty list, the bare value of a path that crossed no collection.
     */
    public function toState(): mixed
    {
        if (! $this->isList) {
            return $this->values[0] ?? null;
        }

        return $this->values === [] ? null : $this->values;
    }
}
