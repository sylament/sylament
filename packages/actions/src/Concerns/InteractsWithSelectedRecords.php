<?php

declare(strict_types=1);

namespace Sylament\Actions\Concerns;

use Closure;
use Doctrine\ORM\QueryBuilder;
use LogicException;
use Sylament\Tables\Contracts\InteractsWithTable;

trait InteractsWithSelectedRecords
{
    protected bool|Closure $canAccessSelectedRecords = false;

    protected int $totalSelectedRecordsCount = 0;

    protected int $successfulSelectedRecordsCount = 0;

    /**
     * @internal
     */
    protected bool $hasCountedSelectedRecords = false;

    public function accessSelectedRecords(bool|Closure $condition = true): static
    {
        $this->canAccessSelectedRecords = $condition;

        return $this;
    }

    public function canAccessSelectedRecords(): bool
    {
        return (bool) $this->evaluate($this->canAccessSelectedRecords);
    }

    public function hasCanAccessSelectedRecords(): bool
    {
        return $this->canAccessSelectedRecords !== false;
    }

    /**
     * The selected records — hydrated, or their keys alone under
     * `fetchSelectedRecords(false)`. Reading them mints the two counters the
     * failure reports and `getStatus()` work off; a report made before any read
     * mints them from the selection's keys instead.
     *
     * @return list<object|array<string, mixed>>|list<string>
     */
    public function getSelectedRecords(): array
    {
        $records = $this->getSelectedRecordsHost()->getSelectedTableRecords($this->shouldFetchSelectedRecords());

        $this->totalSelectedRecordsCount = count($records);
        $this->successfulSelectedRecordsCount = $this->totalSelectedRecordsCount;
        $this->hasCountedSelectedRecords = true;

        return $records;
    }

    /**
     * The same selection as a query, for a bulk action that writes without
     * hydrating. It counts the selection's keys when it hands the query out, or
     * at the first report or `getTotalSelectedRecordsCount()`, whichever comes
     * first, so a write that removes rows from the selection still reports
     * against the selection it started from. Counting never changes what
     * `getSelectedRecords()` returns. The query is always the non-fetching one,
     * whatever `fetchSelectedRecords()` says, so it is narrowed to the rows the
     * table lets the user select.
     */
    public function getSelectedRecordsQuery(): QueryBuilder
    {
        $host = $this->getSelectedRecordsHost();

        $this->countSelectedRecordsOnce();

        return $host->getSelectedTableRecordsQuery(shouldFetchSelectedRecords: false);
    }

    /**
     * The table host both readers go through: the access flag first, then the
     * host's shape, so an action reaching for a selection it never asked for
     * and one mounted on a host that has no table fail differently.
     */
    private function getSelectedRecordsHost(): InteractsWithTable
    {
        if (!$this->canAccessSelectedRecords()) {
            throw new LogicException("The action [{$this->getName()}] is attempting to access the selected records from the table, but it is not using [accessSelectedRecords()], so they are not available.");
        }

        $host = $this->getLiveComponent();

        if (!$host instanceof InteractsWithTable) {
            throw new LogicException("The action [{$this->getName()}] accesses selected records but its live component is not a table host — implement " . InteractsWithTable::class . '.');
        }

        return $host;
    }

    /**
     * Counts the selection by its keys, once, so a report made by a body that
     * never read the records still has a total to measure against. The host
     * keeps the keys apart from the records it hands to a fetching read, so
     * counting never changes what `getSelectedRecords()` receives. An action
     * that does not access the selection has none to count, and reports against
     * zero.
     */
    private function countSelectedRecordsOnce(): void
    {
        if ($this->hasCountedSelectedRecords || ! $this->canAccessSelectedRecords()) {
            return;
        }

        $this->totalSelectedRecordsCount = count($this->getSelectedRecordsHost()->getSelectedTableRecords(false));
        $this->successfulSelectedRecordsCount = $this->totalSelectedRecordsCount;
        $this->hasCountedSelectedRecords = true;
    }

    public function reportBulkProcessingFailure(): void
    {
        $this->countSelectedRecordsOnce();

        $this->successfulSelectedRecordsCount--;
    }

    public function reportBulkProcessingSuccessfulRecordsCount(int $count): void
    {
        $this->countSelectedRecordsOnce();

        $this->successfulSelectedRecordsCount = $count;
    }

    public function reportCompleteBulkProcessingFailure(): void
    {
        $this->countSelectedRecordsOnce();

        $this->successfulSelectedRecordsCount = 0;
    }

    public function getTotalSelectedRecordsCount(): int
    {
        $this->countSelectedRecordsOnce();

        return $this->totalSelectedRecordsCount;
    }
}
