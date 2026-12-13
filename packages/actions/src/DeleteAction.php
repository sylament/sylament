<?php

declare(strict_types=1);

namespace Sylament\Actions;

use Doctrine\DBAL\Exception\ConstraintViolationException;
use LogicException;
use Sylament\Actions\Concerns\CanCustomizeProcess;
use Sylament\Actions\Twig\ActionsIconAlias;
use Sylament\Schemas\State\RecordManager;
use Symfony\Component\Translation\TranslatableMessage;

class DeleteAction extends Action
{
    use CanCustomizeProcess;

    public static function getDefaultName(): ?string
    {
        return 'delete';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(new TranslatableMessage('delete.single.label', [], 'sylament-actions'));

        $this->modalHeading(static fn(DeleteAction $action): TranslatableMessage => ($title = $action->getRecordTitle()) === null
            ? new TranslatableMessage('delete.single.modal.heading_bare', [], 'sylament-actions')
            : new TranslatableMessage('delete.single.modal.heading', ['label' => $title], 'sylament-actions'));

        $this->successNotificationTitle(new TranslatableMessage('delete.single.notifications.deleted.title', [], 'sylament-actions'));

        $this->failureNotificationTitle(new TranslatableMessage('delete.single.notifications.failed.title', [], 'sylament-actions'));

        $this->defaultColor('danger');

        $this->tableIcon($this->resolveIcon(ActionsIconAlias::DELETE_ACTION, 'heroicons:trash-20-solid'));
        $this->groupedIcon($this->resolveIcon(ActionsIconAlias::DELETE_ACTION_GROUPED, 'heroicons:trash-20-solid'));

        $this->requiresConfirmation();

        $this->action(static function (DeleteAction $action): void {
            $result = $action->process(static function (DeleteAction $action, object $record): bool {
                $registry = $action->managerRegistry
                    ?? throw new LogicException('DeleteAction needs the container-built instance — register it as a service so the manager registry is injected.');

                $manager = RecordManager::of($registry, $record::class);

                try {
                    $manager->remove($record);
                    $manager->flush();
                } catch (ConstraintViolationException) {
                    // The database refused the delete; failure() reports it as the bulk does.
                    return false;
                }

                return true;
            });

            if (!$result) {
                $action->failure();

                return;
            }

            $action->success();
        });
    }
}
