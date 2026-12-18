<?php

declare(strict_types=1);

namespace Sylament\Actions;

use LogicException;
use Sylament\Actions\Concerns\CanCustomizeProcess;
use Sylament\Actions\Twig\ActionsIconAlias;
use Symfony\Component\Translation\TranslatableMessage;
use Throwable;

class DetachBulkAction extends BulkAction
{
    use CanCustomizeProcess;

    public static function getDefaultName(): ?string
    {
        return 'detach';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(new TranslatableMessage('detach.multiple.label', [], 'sylament-actions'));

        $this->modalHeading(static fn(DetachBulkAction $action): TranslatableMessage => ($label = $action->getTitleCasePluralRecordLabel()) === null
            ? new TranslatableMessage('detach.multiple.modal.heading_bare', [], 'sylament-actions')
            : new TranslatableMessage('detach.multiple.modal.heading', ['label' => $label], 'sylament-actions'));

        $this->modalSubmitActionLabel(new TranslatableMessage('detach.multiple.modal.actions.detach.label', [], 'sylament-actions'));

        $this->successNotificationTitle(new TranslatableMessage('detach.multiple.notifications.detached.title', [], 'sylament-actions'));

        $this->failureNotificationTitle(
            static fn(int $successCount, int $totalCount): TranslatableMessage => $successCount > 0
                ? new TranslatableMessage('detach.multiple.notifications.detached_partial.title', ['count' => (string) $successCount, 'total' => (string) $totalCount], 'sylament-actions')
                : new TranslatableMessage('detach.multiple.notifications.detached_none.title', ['count' => $totalCount], 'sylament-actions'),
        );

        $this->defaultColor('danger');

        $this->icon($this->resolveIcon(ActionsIconAlias::DETACH_ACTION, 'heroicons:x-mark-20-solid'));

        $this->requiresConfirmation();

        $this->modalIcon($this->resolveIcon(ActionsIconAlias::DETACH_ACTION_MODAL, 'heroicons:x-mark'));

        $this->action(static function (DetachBulkAction $action): void {
            $action->process($action->detachRecords(...));
        });

        $this->deselectRecordsAfterCompletion();
    }

    /**
     * Both arms end in one flush, so the batch detaches whole or not at all: the
     * hydrated records, or — under `fetchSelectedRecords(false)` — references
     * built from the selected keys, which never SELECT the rows themselves. The
     * shape of the selection is resolved before the `try`, so a host feeding
     * neither entities nor keys propagates as the developer error it is. A
     * malformed key, and a key naming no record wherever the reference is
     * loaded or initialized, is client state and stays inside the `try`, as the
     * danger toast; on an owning-side many-to-many over a scalar identifier
     * nothing initializes the reference, so a stale key detaches nothing and is
     * counted as a success.
     *
     * @param array<mixed> $records
     */
    private function detachRecords(self $action, array $records): void
    {
        $relationship = $this->getTable()?->getRelationship()
            ?? throw new LogicException(sprintf('The action [%s] detaches selected records from a relationship, which only a table declaring relationship() can supply.', $this->getName()));
        $reader = $this->getAssociationReader();
        $targetClass = $reader->describeRelationship($relationship)->targetClass;

        $selection = [];

        foreach ($records as $record) {
            if (is_object($record)) {
                $selection[] = $record;

                continue;
            }

            if (! is_int($record) && ! is_string($record)) {
                throw new LogicException(sprintf('DetachBulkAction can only detach entities or their keys, got %s.', get_debug_type($record)));
            }

            $selection[] = (string) $record;
        }

        try {
            $count = 0;

            foreach ($selection as $record) {
                $reader->detach($relationship, is_string($record) ? $reader->getReference($targetClass, $record) : $record);
                $count++;
            }

            $this->getEntityManagerForRecord($relationship->owner)->flush();
            $action->reportBulkProcessingSuccessfulRecordsCount($count);
        } catch (Throwable) {
            // One flush means none of the records the body was handed went, and
            // the danger toast is what says so instead of a 500 — the
            // DeleteBulkAction shape; the records per-record authorization left
            // out are counted apart, as denials.
            $action->reportBulkProcessingSuccessfulRecordsCount(0);
        }
    }
}
