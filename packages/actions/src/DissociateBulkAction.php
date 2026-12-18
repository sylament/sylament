<?php

declare(strict_types=1);

namespace Sylament\Actions;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use LogicException;
use Sylament\Actions\Concerns\CanCustomizeProcess;
use Sylament\Actions\Twig\ActionsIconAlias;
use Sylament\Schemas\Identity\IdentifierConstraint;
use Sylament\Schemas\State\AssociationTarget;
use Sylament\Schemas\State\Relationship;
use Symfony\Component\Translation\TranslatableMessage;
use Throwable;

class DissociateBulkAction extends BulkAction
{
    use CanCustomizeProcess;

    public static function getDefaultName(): ?string
    {
        return 'dissociate';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(new TranslatableMessage('dissociate.multiple.label', [], 'sylament-actions'));

        $this->modalHeading(static fn(DissociateBulkAction $action): TranslatableMessage => ($label = $action->getTitleCasePluralRecordLabel()) === null
            ? new TranslatableMessage('dissociate.multiple.modal.heading_bare', [], 'sylament-actions')
            : new TranslatableMessage('dissociate.multiple.modal.heading', ['label' => $label], 'sylament-actions'));

        $this->modalSubmitActionLabel(new TranslatableMessage('dissociate.multiple.modal.actions.dissociate.label', [], 'sylament-actions'));

        $this->successNotificationTitle(new TranslatableMessage('dissociate.multiple.notifications.dissociated.title', [], 'sylament-actions'));

        $this->failureNotificationTitle(
            static fn(int $successCount, int $totalCount): TranslatableMessage => $successCount > 0
                ? new TranslatableMessage('dissociate.multiple.notifications.dissociated_partial.title', ['count' => (string) $successCount, 'total' => (string) $totalCount], 'sylament-actions')
                : new TranslatableMessage('dissociate.multiple.notifications.dissociated_none.title', ['count' => $totalCount], 'sylament-actions'),
        );

        $this->defaultColor('danger');

        $this->icon($this->resolveIcon(ActionsIconAlias::DISSOCIATE_ACTION, 'heroicons:x-mark-20-solid'));

        $this->requiresConfirmation();

        $this->modalIcon($this->resolveIcon(ActionsIconAlias::DISSOCIATE_ACTION_MODAL, 'heroicons:x-mark'));

        $this->action(static function (DissociateBulkAction $action): void {
            $action->process($action->dissociateRecords(...));
        });

        $this->deselectRecordsAfterCompletion();
    }

    /**
     * The fetching arm nulls each record's owner through the reader and flushes
     * once; the by-key arm is one UPDATE per chunk of the plucked keys — DQL
     * over a one-column foreign key, SQL over the mapping's own join columns
     * where it spans several — bypassing the UnitOfWork the way
     * DeleteBulkAction's delete does — already-managed entities keep their stale
     * owner until reloaded — and evicts from the second-level cache the entity
     * region of the class it writes and the collection region of the owner's
     * association. Every mapping refusal runs before either arm — the four
     * detach refusals and the many-to-many one — as does the by-key arm's own
     * one, the shape of the keys, so all six propagate as developer errors
     * rather than a toast.
     *
     * @param array<mixed> $records
     */
    private function dissociateRecords(self $action, array $records): void
    {
        $relationship = $this->getTable()?->getRelationship()
            ?? throw new LogicException(sprintf('The action [%s] dissociates selected records through a relationship, which only a table declaring relationship() can supply.', $this->getName()));
        $reader = $this->getAssociationReader();
        $reader->assertRelationshipAcceptsDetach($relationship);

        $target = $reader->describeRelationship($relationship);

        if ($target->isManyToMany) {
            throw new LogicException(sprintf('The action [%s] dissociates a one-to-many; [%s] is a many-to-many — use DetachBulkAction.', $this->getName(), $relationship->name));
        }

        $mappedBy = $target->mappedBy
            ?? throw new LogicException(sprintf('The one-to-many [%s] names no mapped-by field, which Doctrine requires of every one-to-many.', $relationship->name));

        if (! $action->shouldFetchSelectedRecords()) {
            $entityManager = $this->getEntityManagerForRecord($target->targetClass);
            $keys = [];

            foreach ($records as $record) {
                if (! is_string($record)) {
                    throw new LogicException(sprintf('DissociateBulkAction dissociates by key from record keys, got %s.', get_debug_type($record)));
                }

                $keys[] = $record;
            }

            $chunks = IdentifierConstraint::chunk($entityManager, $target->targetClass, $keys);

            try {
                $action->reportBulkProcessingSuccessfulRecordsCount($action->dissociateSelectedRecordsByKey($entityManager, $relationship, $target, $mappedBy, $chunks));
            } catch (Throwable) {
                // The chunks are one transaction, so a throw means the whole
                // batch failed; the danger toast says so instead of a 500.
                $action->reportCompleteBulkProcessingFailure();
            }

            return;
        }

        try {
            $count = 0;

            foreach ($records as $record) {
                if (! is_object($record)) {
                    throw new LogicException(sprintf('DissociateBulkAction can only dissociate entities, got %s.', get_debug_type($record)));
                }

                $reader->detach($relationship, $record);
                $count++;
            }

            $this->getEntityManagerForRecord($relationship->owner)->flush();
            $action->reportBulkProcessingSuccessfulRecordsCount($count);
        } catch (Throwable) {
            // One flush means none of the records the body was handed went; the
            // records per-record authorization left out are counted apart.
            $action->reportBulkProcessingSuccessfulRecordsCount(0);
        }
    }

    /**
     * One `UPDATE` per chunk — DQL, or SQL where the foreign key spans several
     * columns — and one transaction from the second chunk on, so a mid-batch
     * failure means the whole batch failed —
     * {@see DeleteBulkAction::deleteSelectedRecordsByKey()}'s shape. Once every
     * chunk has run, it evicts the collection region of the owner's association.
     *
     * @param list<list<string>> $chunks
     */
    private function dissociateSelectedRecordsByKey(EntityManagerInterface $entityManager, Relationship $relationship, AssociationTarget $target, string $mappedBy, array $chunks): int
    {
        $dissociate = function () use ($entityManager, $target, $mappedBy, $chunks): int {
            $affectedRows = 0;

            foreach ($chunks as $chunk) {
                $affectedRows += $this->dissociateRecordKeyChunk($entityManager, $target, $mappedBy, $chunk);
            }

            return $affectedRows;
        };

        $affectedRows = count($chunks) > 1
            ? $entityManager->getConnection()->transactional($dissociate)
            : $dissociate();

        $entityManager->getCache()?->evictCollectionRegion($entityManager->getClassMetadata($relationship->owner::class)->getName(), $relationship->name);

        return $affectedRows;
    }

    /**
     * @param list<string> $keys
     */
    private function dissociateRecordKeyChunk(EntityManagerInterface $entityManager, AssociationTarget $target, string $mappedBy, array $keys): int
    {
        $metadata = $entityManager->getClassMetadata($target->targetClass);
        $mapping = $metadata->getAssociationMapping($mappedBy);

        if (! $mapping->isToOneOwningSide()) {
            throw new LogicException(sprintf('[%s::$%s] is not the owning to-one side Doctrine requires of a one-to-many\'s mapped-by, so there is no foreign key to null.', $target->targetClass, $mappedBy));
        }

        if (count($mapping->joinColumns) === 1) {
            return $this->dissociateRecordKeyChunkThroughDql($entityManager, $target, $mappedBy, $keys);
        }

        $platform = $entityManager->getConnection()->getDatabasePlatform();
        $quoteStrategy = $entityManager->getConfiguration()->getQuoteStrategy();
        $declaring = $mapping->inherited ?? $target->targetClass;

        $query = $entityManager->getConnection()->createQueryBuilder()
            ->update($quoteStrategy->getTableName($entityManager->getClassMetadata($declaring), $platform));

        foreach ($mapping->joinColumns as $joinColumn) {
            $query->set($quoteStrategy->getJoinColumnName($joinColumn, $metadata, $platform), 'NULL');
        }

        $affectedRows = (int) $query
            ->where(IdentifierConstraint::inColumns($entityManager, $query, $target->targetClass, $keys, 'sylament_selected_record_keys'))
            ->executeStatement();

        $entityManager->getCache()?->evictEntityRegion($target->targetClass);

        return $affectedRows;
    }

    /**
     * @param list<string> $keys
     */
    private function dissociateRecordKeyChunkThroughDql(EntityManagerInterface $entityManager, AssociationTarget $target, string $mappedBy, array $keys): int
    {
        $query = $entityManager->createQueryBuilder()
            ->update($target->targetClass, 'sylament_dissociated_record')
            ->set(sprintf('sylament_dissociated_record.%s', $mappedBy), 'NULL');

        $affectedRows = $query
            ->where(IdentifierConstraint::in($query, 'sylament_dissociated_record', $target->targetClass, $keys, 'sylament_selected_record_keys'))
            ->getQuery()
            ->setHint(Query::HINT_CACHE_EVICT, true)
            ->execute();

        if (! is_int($affectedRows)) {
            throw new LogicException(sprintf('A DQL update of [%s] answered with %s instead of a row count.', $target->targetClass, get_debug_type($affectedRows)));
        }

        return $affectedRows;
    }
}
