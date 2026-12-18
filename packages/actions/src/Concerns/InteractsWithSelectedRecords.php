<?php

declare(strict_types=1);

namespace Sylament\Actions\Concerns;

use Closure;
use Doctrine\ORM\QueryBuilder;
use LogicException;
use Sylament\Support\Authorization\DenyResponse;
use Sylament\Tables\Contracts\InteractsWithTable;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

use function Sylament\Support\blank;
use function Sylament\Support\filled;

trait InteractsWithSelectedRecords
{
    protected bool|Closure $canAccessSelectedRecords = false;

    protected int $totalSelectedRecordsCount = 0;

    protected int $successfulSelectedRecordsCount = 0;

    /**
     * Filled by per-record authorization: the message of each `DenyResponse` key's denials,
     * already rendered and translated.
     *
     * @var list<string|Markup>
     */
    protected array $bulkAuthorizationFailureMessages = [];

    protected int $bulkAuthorizationFailureWithoutMessageCount = 0;

    /**
     * @var array<string, array{message: string|TranslatableInterface|Closure|null, count: int}>
     */
    protected array $bulkProcessingFailureMessages = [];

    protected int $bulkProcessingFailureWithoutMessageCount = 0;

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
     * The selected records the action may act on: under `authorizeIndividualRecords()`, each record
     * asked `getIndividualRecordAuthorizationResponse()`, a denied one left out and counted as a
     * failure, the denials of one `DenyResponse` key grouped under its message and every other denial
     * counted without one; else the selection as `getSelectedRecords()` reads it.
     *
     * @return list<object|array<string, mixed>>|list<string>
     *
     * @throws LogicException when the action authorizes its records one by one but reads their keys alone, or a row that is no record
     */
    public function getIndividuallyAuthorizedSelectedRecords(): array
    {
        if (! $this->shouldAuthorizeIndividualRecords()) {
            return $this->getSelectedRecords();
        }

        if (! $this->shouldFetchSelectedRecords()) {
            throw new LogicException("The action [{$this->getName()}] authorizes its selected records one by one, which needs the records: drop fetchSelectedRecords(false) or authorizeIndividualRecords().");
        }

        $authorizedRecords = [];
        $deniedResponses = [];
        $failureCounts = [];
        $failureCountWithoutMessage = 0;

        try {
            foreach ($this->getSelectedRecords() as $record) {
                if (! is_object($record)) {
                    throw new LogicException(sprintf('The action [%s] authorizes its selected records one by one, which needs records, not [%s] rows.', $this->getName(), get_debug_type($record)));
                }

                $response = $this->getIndividualRecordAuthorizationResponse($record);

                if ($response->isGranted) {
                    $authorizedRecords[] = $record;

                    continue;
                }

                if ($response instanceof DenyResponse) {
                    $key = $response->getKey() ?? '';

                    $deniedResponses[$key] ??= $response;
                    $failureCounts[$key] = ($failureCounts[$key] ?? 0) + 1;
                } else {
                    $failureCountWithoutMessage++;
                }

                $this->successfulSelectedRecordsCount--;
            }
        } finally {
            $messages = [];

            foreach ($deniedResponses as $key => $response) {
                $message = $this->getDenialMessage($response, count: $failureCounts[$key], total: $this->totalSelectedRecordsCount);

                if (blank($message)) {
                    $failureCountWithoutMessage += $failureCounts[$key];

                    continue;
                }

                $messages[] = $message;
            }

            $this->bulkAuthorizationFailureMessages = $messages;
            $this->bulkAuthorizationFailureWithoutMessageCount = $failureCountWithoutMessage;
        }

        return $authorizedRecords;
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

    public function reportBulkProcessingFailure(?string $key = null, string|TranslatableInterface|Closure|null $message = null): void
    {
        $this->countSelectedRecordsOnce();

        if (filled($key)) {
            $this->bulkProcessingFailureMessages[$key] = [
                'message' => $message,
                'count' => ($this->bulkProcessingFailureMessages[$key]['count'] ?? 0) + 1,
            ];
        } else {
            $this->bulkProcessingFailureWithoutMessageCount++;
        }

        $this->successfulSelectedRecordsCount--;
    }

    public function reportBulkProcessingSuccessfulRecordsCount(int $count): void
    {
        $this->countSelectedRecordsOnce();

        $this->bulkProcessingFailureWithoutMessageCount = $this->successfulSelectedRecordsCount - $count;
        $this->successfulSelectedRecordsCount = $count;
    }

    public function reportCompleteBulkProcessingFailure(?string $key = null, string|TranslatableInterface|Closure|null $message = null): void
    {
        $this->countSelectedRecordsOnce();

        if (filled($key)) {
            $this->bulkProcessingFailureMessages[$key] = [
                'message' => $message,
                'count' => $this->totalSelectedRecordsCount,
            ];
        } else {
            $this->bulkProcessingFailureWithoutMessageCount += $this->totalSelectedRecordsCount;
        }

        $this->successfulSelectedRecordsCount = 0;
    }

    /**
     * The message of each keyed failure that has one, evaluated with its own count, rendered and
     * translated: a string stays text and a `Markup` stays markup, for the failure body to escape.
     *
     * @return list<string|Markup>
     */
    public function getBulkProcessingFailureMessages(): array
    {
        $messages = [];

        foreach ($this->bulkProcessingFailureMessages as $failure) {
            if (blank($failure['message'])) {
                continue;
            }

            $message = $this->translateText($this->renderTemplate($this->evaluate($failure['message'], [
                'count' => $failure['count'],
                'failureCount' => $failure['count'],
                'isAll' => $failure['count'] === $this->totalSelectedRecordsCount,
                'total' => $this->totalSelectedRecordsCount,
                'totalCount' => $this->totalSelectedRecordsCount,
            ])));

            $messages[] = $message;
        }

        return $messages;
    }

    public function getTotalSelectedRecordsCount(): int
    {
        $this->countSelectedRecordsOnce();

        return $this->totalSelectedRecordsCount;
    }
}
