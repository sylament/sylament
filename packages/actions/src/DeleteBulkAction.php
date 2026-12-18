<?php

declare(strict_types=1);

namespace Sylament\Actions;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use LogicException;
use Sylament\Actions\Concerns\CanCustomizeProcess;
use Sylament\Actions\Twig\ActionsIconAlias;
use Sylament\Schemas\Identity\IdentifierConstraint;
use Sylament\Schemas\State\RecordManager;
use Symfony\Component\Translation\TranslatableMessage;
use Throwable;

class DeleteBulkAction extends BulkAction
{
    use CanCustomizeProcess;

    public static function getDefaultName(): ?string
    {
        return 'delete';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(new TranslatableMessage('delete.multiple.label', [], 'sylament-actions'));

        $this->modalHeading(static fn(DeleteBulkAction $action): TranslatableMessage => ($label = $action->getTitleCasePluralRecordLabel()) === null
            ? new TranslatableMessage('delete.multiple.modal.heading_bare', [], 'sylament-actions')
            : new TranslatableMessage('delete.multiple.modal.heading', ['label' => $label], 'sylament-actions'));

        $this->modalSubmitActionLabel(new TranslatableMessage('delete.multiple.modal.actions.delete.label', [], 'sylament-actions'));

        $this->successNotificationTitle(new TranslatableMessage('delete.multiple.notifications.deleted.title', [], 'sylament-actions'));

        $this->failureNotificationTitle(
            static fn(int $successCount, int $totalCount): TranslatableMessage => $successCount > 0
                ? new TranslatableMessage('delete.multiple.notifications.deleted_partial.title', ['count' => (string) $successCount, 'total' => (string) $totalCount], 'sylament-actions')
                : new TranslatableMessage('delete.multiple.notifications.deleted_none.title', ['count' => $totalCount], 'sylament-actions'),
        );

        $this->missingBulkAuthorizationFailureNotificationMessage(
            static fn(int $failureCount, int $totalCount): TranslatableMessage => $failureCount === $totalCount
                ? new TranslatableMessage('delete.multiple.notifications.deleted_none.missing_authorization_failure_message', ['count' => $failureCount], 'sylament-actions')
                : new TranslatableMessage('delete.multiple.notifications.deleted_partial.missing_authorization_failure_message', ['count' => $failureCount], 'sylament-actions'),
        );

        $this->missingBulkProcessingFailureNotificationMessage(
            static fn(int $failureCount, int $totalCount): TranslatableMessage => $failureCount === $totalCount
                ? new TranslatableMessage('delete.multiple.notifications.deleted_none.missing_processing_failure_message', ['count' => $failureCount], 'sylament-actions')
                : new TranslatableMessage('delete.multiple.notifications.deleted_partial.missing_processing_failure_message', ['count' => $failureCount], 'sylament-actions'),
        );

        $this->defaultColor('danger');

        $this->icon($this->resolveIcon(ActionsIconAlias::DELETE_ACTION, 'heroicons:trash-20-solid'));

        $this->requiresConfirmation();

        $this->action(static function (DeleteBulkAction $action): void {
            $action->process($action->deleteRecords(...));
        });

        $this->deselectRecordsAfterCompletion();
    }

    /**
     * The fetching arm removes each record through its own manager and flushes
     * once; the by-key arm hands the plucked keys to
     * {@see deleteSelectedRecordsByKey()}. Everything a developer can get
     * wrong — the table, its entity manager, its record class, the shape of the
     * keys — is resolved before either arm's `try`, so it propagates instead of
     * becoming the danger toast; {@see DissociateBulkAction} places its mapping
     * refusals the same way.
     *
     * @param array<mixed> $records
     */
    private function deleteRecords(self $action, array $records): void
    {
        if ($action->shouldFetchSelectedRecords()) {
            $action->deleteFetchedRecords($action, $records);

            return;
        }

        if ($records === []) {
            $action->reportBulkProcessingSuccessfulRecordsCount(0);

            return;
        }

        $action->resolveByKeyDeleteTarget();

        $keys = [];

        foreach ($records as $record) {
            if (!is_string($record)) {
                throw new LogicException(sprintf('DeleteBulkAction deletes by key from record keys, got %s.', get_debug_type($record)));
            }

            $keys[] = $record;
        }

        try {
            $action->reportBulkProcessingSuccessfulRecordsCount($action->deleteSelectedRecordsByKey($keys));
        } catch (Throwable) {
            // The fetching arm's swallow, for the fetching arm's reason: the
            // chunks are one transaction, so a throw — a statement's or an
            // override's — means the batch failed and the danger toast says so.
            $action->reportCompleteBulkProcessingFailure();
        }
    }

    /**
     * @param array<mixed> $records
     */
    private function deleteFetchedRecords(self $action, array $records): void
    {
        $registry = $action->managerRegistry
            ?? throw new LogicException('DeleteBulkAction needs the container-built instance — register it as a service so the manager registry is injected.');

        $manager = null;

        try {
            foreach ($records as $record) {
                if (!is_object($record)) {
                    throw new LogicException(sprintf('DeleteBulkAction can only delete entities, got %s.', get_debug_type($record)));
                }

                $manager ??= RecordManager::of($registry, $record::class);

                $manager->remove($record);
            }

            $manager?->flush();
        } catch (Throwable) {
            // A bulk delete answers with the counting failure notification, not
            // with a 500: the flush is atomic, so a throw means none of the
            // records it was handed went, and the danger toast is what says so;
            // the records per-record authorization left out are counted apart,
            // as denials, so the report covers the handed records alone.
            $action->reportBulkProcessingSuccessfulRecordsCount(0);
        }
    }

    /**
     * Deletes the records the keys name and answers how many rows went, which
     * the action reports as its successful count: one DQL `DELETE` per chunk,
     * evicting the record class's entity region from the second-level cache,
     * and one transaction from the second chunk on, so a mid-batch failure
     * means the whole batch failed. The action never hands it an empty list,
     * and calls it inside its `catch (Throwable)`, so anything an override
     * throws is reported as a failed delete.
     *
     * @param list<string> $keys the selection's record keys, unique
     */
    protected function deleteSelectedRecordsByKey(array $keys): int
    {
        if ($keys === []) {
            return 0;
        }

        [$entityManager, $recordClass] = $this->resolveByKeyDeleteTarget();
        $chunks = IdentifierConstraint::chunk($entityManager, $recordClass, $keys);

        $delete = function () use ($entityManager, $recordClass, $chunks): int {
            $affectedRows = 0;

            foreach ($chunks as $chunk) {
                $affectedRows += $this->deleteRecordKeyChunk($entityManager, $recordClass, $chunk);
            }

            return $affectedRows;
        };

        return count($chunks) > 1
            ? $entityManager->getConnection()->transactional($delete)
            : $delete();
    }

    /**
     * The entity manager and record class the by-key arm deletes through, both
     * memoized by the table.
     *
     * @return array{EntityManagerInterface, class-string}
     *
     * @throws LogicException when the action has no table, or its table is not on the query lane
     */
    private function resolveByKeyDeleteTarget(): array
    {
        $table = $this->getTable()
            ?? throw new LogicException(sprintf('The action [%s] deletes selected records by key, which only a table can supply.', $this->getName()));

        $entityManager = $table->getQueryEntityManager();
        $recordClass = $table->getRecordClass();

        if (!$entityManager instanceof EntityManagerInterface || $recordClass === null) {
            throw new LogicException(sprintf('The action [%s] deletes selected records by key, which needs a [query()] table.', $this->getName()));
        }

        return [$entityManager, $recordClass];
    }

    /**
     * @param class-string $recordClass
     * @param list<string> $keys
     */
    private function deleteRecordKeyChunk(EntityManagerInterface $entityManager, string $recordClass, array $keys): int
    {
        $query = $entityManager->createQueryBuilder()->delete($recordClass, 'sylament_deleted_record');

        $affectedRows = $query
            ->where(IdentifierConstraint::in($query, 'sylament_deleted_record', $recordClass, $keys, 'sylament_selected_record_keys'))
            ->getQuery()
            ->setHint(Query::HINT_CACHE_EVICT, true)
            ->execute();

        if (!is_int($affectedRows)) {
            throw new LogicException(sprintf('A DQL delete of [%s] answered with %s instead of a row count.', $recordClass, get_debug_type($affectedRows)));
        }

        return $affectedRows;
    }
}
