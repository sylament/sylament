<?php

declare(strict_types=1);

namespace Sylament\Actions;

use LogicException;
use Sylament\Actions\Concerns\CanCustomizeProcess;
use Sylament\Actions\Concerns\CanMutateRecordData;
use Sylament\Actions\Concerns\RefusesUnmappedData;
use Sylament\Actions\Twig\ActionsIconAlias;
use Sylament\Schemas\Schema;
use Symfony\Component\Translation\TranslatableMessage;

class EditAction extends Action
{
    use CanCustomizeProcess;
    use CanMutateRecordData;
    use RefusesUnmappedData;

    public static function getDefaultName(): ?string
    {
        return 'edit';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(new TranslatableMessage('edit.single.label', [], 'sylament-actions'));

        $this->modalHeading(static fn(EditAction $action): TranslatableMessage => ($title = $action->getRecordTitle()) === null
            ? new TranslatableMessage('edit.single.modal.heading_bare', [], 'sylament-actions')
            : new TranslatableMessage('edit.single.modal.heading', ['label' => $title], 'sylament-actions'));

        $this->modalSubmitActionLabel(new TranslatableMessage('edit.single.modal.actions.save.label', [], 'sylament-actions'));

        $this->successNotificationTitle(new TranslatableMessage('edit.single.notifications.saved.title', [], 'sylament-actions'));

        $this->defaultColor('primary');

        $this->tableIcon($this->resolveIcon(ActionsIconAlias::EDIT_ACTION, 'heroicons:pencil-square-20-solid'));
        $this->groupedIcon($this->resolveIcon(ActionsIconAlias::EDIT_ACTION_GROUPED, 'heroicons:pencil-square-20-solid'));

        $this->fillForm(static fn(EditAction $action, Schema $schema): array => $action->getRecordDataForFill($schema, $action->getRecordForFill()));

        $this->action(static function (EditAction $action): void {
            $schema = $action->getMountedSchema();

            $action->process($action->updateRecord(...), ['record' => $action->getRecord(), 'schema' => $schema, 'form' => $schema]);

            $action->success();
        });
    }

    /**
     * The default persistence step `using()` replaces: map the validated —
     * and, where `mutateDataUsing()` asked, mutated — state onto the bound
     * record, then flush it. A record that is no object and a form that never
     * resolved are refused by name first, which a `using()` that takes the
     * write over never meets. A path the hook added that no component of the
     * schema maps is refused by name before the record is touched. The record
     * check that ends the mapping reads the schema's own reader, rebound to the
     * manager the flush writes through.
     *
     * @param array<string, mixed> $data
     *
     * @throws LogicException when no object record is bound, when no form resolved or when the hook added a path no component maps
     */
    private function updateRecord(array $data, ?Schema $schema, mixed $record): object
    {
        $record = $this->getRecordOrFail($record);
        $schema ??= throw new LogicException(sprintf('The action [%s] edits a record through a form, but none resolved: a form resolves only when a Live Component using InteractsWithActions mounts the action with schema([...]) declared, or answers one itself; or take the write over with using().', $this->getName()));

        $this->refuseUnmappedData($schema, $data);

        $manager = $this->getEntityManagerForRecord($record);

        $schema->setAssociationReader($schema->getAssociationReader()->withEntityManager($manager));
        $schema->record($record)->getData($data);

        $manager->persist($record);
        $manager->flush();

        return $record;
    }
}
