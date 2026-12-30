<?php

declare(strict_types=1);

namespace Sylament\Support\Components\Concerns;

trait HasRelatedRecord
{
    /**
     * The record each item of the state was read off, in order, or the one they were all read off.
     *
     * @return list<object|null>
     */
    abstract protected function getRelatedRecords(): array;

    protected function getRelatedRecord(): ?object
    {
        $relatedRecords = $this->getRelatedRecords();

        return count($relatedRecords) === 1 ? $relatedRecords[0] : null;
    }

    /**
     * @param list<mixed> $state
     * @return list<object|null>
     */
    protected function getRelatedRecordsForState(array $state): array
    {
        if ($state === []) {
            return [];
        }

        $relatedRecords = $this->getRelatedRecords();

        if (count($relatedRecords) === 1) {
            return array_fill(0, count($state), $relatedRecords[0]);
        }

        return array_pad(array_slice($relatedRecords, 0, count($state)), count($state), null);
    }
}
