<?php

declare(strict_types=1);

namespace Sylament\Actions;

use Closure;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Events;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\ORMInvalidArgumentException;
use LogicException;
use Sylament\Actions\Concerns\CanCustomizeProcess;
use Sylament\Actions\Concerns\CanMutateRecordData;
use Sylament\Actions\Concerns\RefusesUnmappedData;
use Sylament\Actions\Replication\RecordReplicator;
use Sylament\Actions\Twig\ActionsIconAlias;
use Sylament\Schemas\Identity\RecordKey;
use Sylament\Schemas\Schema;
use Sylament\Support\Evaluation\ClosureParameter;
use Symfony\Component\Translation\TranslatableMessage;

use function Sylament\Support\except;

class ReplicateAction extends Action
{
    use CanCustomizeProcess;
    use CanMutateRecordData;
    use RefusesUnmappedData;

    protected ?Closure $beforeReplicaSaved = null;

    /**
     * @var array<string>|Closure|null
     */
    protected array|Closure|null $excludedAttributes = null;

    protected ?object $replica = null;

    public static function getDefaultName(): ?string
    {
        return 'replicate';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(new TranslatableMessage('replicate.single.label', [], 'sylament-actions'));

        $this->modalHeading(static fn(ReplicateAction $action): TranslatableMessage => ($title = $action->getRecordTitle()) === null
            ? new TranslatableMessage('replicate.single.modal.heading_bare', [], 'sylament-actions')
            : new TranslatableMessage('replicate.single.modal.heading', ['label' => $title], 'sylament-actions'));

        $this->modalSubmitActionLabel(new TranslatableMessage('replicate.single.modal.actions.replicate.label', [], 'sylament-actions'));

        $this->successNotificationTitle(new TranslatableMessage('replicate.single.notifications.replicated.title', [], 'sylament-actions'));

        $this->tableIcon($this->resolveIcon(ActionsIconAlias::REPLICATE_ACTION, 'heroicons:square-2-stack-20-solid'));
        $this->groupedIcon($this->resolveIcon(ActionsIconAlias::REPLICATE_ACTION_GROUPED, 'heroicons:square-2-stack-20-solid'));

        $this->fillForm(static fn(ReplicateAction $action, Schema $schema): array => $action->getRecordDataForFill($schema, $action->getRecordForFill(), $action->getExcludedAttributes() ?? []));

        $this->action(static function (ReplicateAction $action): void {
            $schema = $action->getMountedSchema();

            $action->process($action->replicateRecord(...), ['record' => $action->getRecord(), 'schema' => $schema, 'form' => $schema]);

            $action->success();
        });
    }

    public function beforeReplicaSaved(?Closure $callback): static
    {
        $this->beforeReplicaSaved = $callback;

        return $this;
    }

    /**
     * @param array<string>|Closure|null $attributes mapped field or association names left uncopied
     */
    public function excludeAttributes(array|Closure|null $attributes): static
    {
        $this->excludedAttributes = $attributes;

        return $this;
    }

    public function callBeforeReplicaSaved(): void
    {
        $this->evaluate($this->beforeReplicaSaved);
    }

    /**
     * @return array<string>|null
     */
    public function getExcludedAttributes(): ?array
    {
        return $this->evaluate($this->excludedAttributes);
    }

    public function getReplica(): ?object
    {
        return $this->replica;
    }

    public function getSchema(Schema $schema): ?Schema
    {
        // By default, the schema's record would be the original that is being
        // replicated. Since the schema is used to create a new replica, its
        // record is the record class instead, so it does not behave as if the
        // original were edited rather than a new record created.
        return parent::getSchema($schema)?->record($this->getRecordClass());
    }

    /**
     * The default persistence step `using()` replaces: copy the record through
     * Doctrine's metadata, map the modal's validated state onto the copy — or,
     * with no modal, the mutated field bag — then flush it. A record that is no
     * object is refused by name first, which a `using()` that takes the write
     * over never meets. A path a modal's hook added that no component maps is
     * refused by name before the copy is built. One reader — the mounted
     * schema's, or with no modal the action's own — rebound to the manager the
     * copy is written through, answers the modal's record check and both key
     * checks below. A replica whose assigned key is incomplete is refused by
     * name before anything is written:
     * before `persist()` where no filler could complete it, and after it —
     * once every prePersist callback and listener has run — where one was
     * exempted and left a key half blank. A key a `beforeReplicaSaved()` hook
     * leaves is checked again: a modal answers a taken one under its field, and
     * without a modal a taken key is refused by name before `persist()`.
     *
     * @param array<string, mixed> $data
     *
     * @throws LogicException when no object record is bound or when the modal's hook added a path no component maps
     */
    private function replicateRecord(array $data, ?Schema $schema, mixed $record): object
    {
        $record = $this->getRecordOrFail($record);

        if ($schema instanceof Schema) {
            $this->refuseUnmappedData($schema, $data, 'set it on the copy in beforeReplicaSaved()');
        }

        $manager = $this->getEntityManagerForRecord($record);
        $reader = ($schema?->getAssociationReader() ?? $this->getAssociationReader())->withEntityManager($manager);
        $replicator = new RecordReplicator($manager);
        $excluded = $this->getExcludedAttributes() ?? [];
        $replica = $replicator->replicate($record, $excluded);
        $this->replica = $replica;

        if ($schema instanceof Schema) {
            $schema->setAssociationReader($reader);
            $schema->record($replica)->getData($data);
        } elseif ($data === [] && $this->mutateRecordDataUsing instanceof Closure) {
            $replicator->setFieldValues($replica, $this->mutateRecordData(except($replicator->getFieldValues($record), $excluded)));
        }

        $this->callBeforeReplicaSaved();

        if ($schema instanceof Schema && $this->beforeReplicaSaved instanceof Closure) {
            $schema->getLiveComponentOrNull()?->validateSchemaRecord($schema, $replica);
        }

        $metadata = $manager->getClassMetadata($replica::class);

        if (
            $reader->hasIncompleteAssignedIdentifier($replica)
            || ($metadata->isIdentifierNatural() && ! $this->mayAssignIdentifierOnPersist($manager, $metadata) && RecordKey::values($manager, $replica) !== null && RecordKey::find($manager, $replica) === null)
        ) {
            throw $this->refuseIncompleteReplica($replica);
        }

        if (! $schema instanceof Schema && $reader->findTakenIdentifiers($replica) !== []) {
            throw $this->refuseTakenReplica($replica);
        }

        $manager->persist($replica);

        if ($metadata->isIdentifierNatural() && RecordKey::find($manager, $replica) === null) {
            try {
                $manager->detach($replica);
            } catch (ORMInvalidArgumentException) {
                // Doctrine can neither detach nor remove a persisted entity whose identity hash is '': it stays scheduled, and nothing flushes after the refusal.
            }

            throw $this->refuseIncompleteReplica($replica);
        }

        $manager->flush();

        return $replica;
    }

    /**
     * @param ClassMetadata<object> $metadata
     */
    private function mayAssignIdentifierOnPersist(EntityManagerInterface $manager, ClassMetadata $metadata): bool
    {
        return $metadata->hasLifecycleCallbacks(Events::prePersist)
            || isset($metadata->entityListeners[Events::prePersist])
            || $manager->getEventManager()->hasListeners(Events::prePersist);
    }

    private function refuseIncompleteReplica(object $replica): LogicException
    {
        return new LogicException(sprintf(
            'The [%s] action built a replica of [%s] whose identifier is incomplete, so it cannot be saved as a new record. Put every identifier field the copy leaves unset in its schema() — enabled and dehydrated — or set it in beforeReplicaSaved().',
            $this->getName(),
            $replica::class,
        ));
    }

    private function refuseTakenReplica(object $replica): LogicException
    {
        return new LogicException(sprintf(
            'The [%s] action built a replica of [%s] whose key another record already holds, so it cannot be saved as a new record. Give the copy a key of its own: ask for it in schema(), or set it in beforeReplicaSaved() — an identifier association the copy keeps is left out with excludeAttributes().',
            $this->getName(),
            $replica::class,
        ));
    }

    protected function resolveDefaultClosureDependencyForEvaluationByName(string $parameterName): ?ClosureParameter
    {
        return match ($parameterName) {
            'replica' => ClosureParameter::make($this->getReplica()),
            default => parent::resolveDefaultClosureDependencyForEvaluationByName($parameterName),
        };
    }
}
