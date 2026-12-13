<?php

declare(strict_types=1);

namespace Sylament\Actions;

use Closure;
use Doctrine\ORM\QueryBuilder;
use LogicException;
use Sylament\Actions\Concerns\CanCustomizeProcess;
use Sylament\Forms\Components\Select;
use Sylament\Schemas\Identity\IdentifierConstraint;
use Sylament\Schemas\Query\SearchConstraint;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\Relationship;
use Symfony\Component\Translation\TranslatableMessage;

use function Sylament\Support\filled;
use function Sylament\Support\wrap;

class AssociateAction extends Action
{
    use CanCustomizeProcess;

    protected Select|Closure|null $modifyRecordSelectUsing = null;

    protected QueryBuilder|Closure|null $modifyRecordSelectOptionsQueryUsing = null;

    protected bool|Closure $canAssociateAnother = true;

    protected bool|Closure $isRecordSelectPreloaded = false;

    protected bool|Closure $isMultiple = false;

    /**
     * @var array<string>|Closure|null
     */
    protected array|Closure|null $recordSelectSearchColumns = null;

    protected bool|Closure|null $isSearchForcedCaseInsensitive = null;

    public static function getDefaultName(): ?string
    {
        return 'associate';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(new TranslatableMessage('associate.single.label', [], 'sylament-actions'));

        $this->modalHeading(static fn(AssociateAction $action): TranslatableMessage => ($label = $action->getTitleCaseRecordLabel()) === null
            ? new TranslatableMessage('associate.single.modal.heading_bare', [], 'sylament-actions')
            : new TranslatableMessage('associate.single.modal.heading', ['label' => $label], 'sylament-actions'));

        $this->modalSubmitActionLabel(new TranslatableMessage('associate.single.modal.actions.associate.label', [], 'sylament-actions'));

        $this->modalWidth('lg');

        $this->extraModalFooterActions(static fn(AssociateAction $action): array => $action->canAssociateAnother() ? [
            $action->makeModalSubmitAction('associateAnother', arguments: ['another' => true])->label(new TranslatableMessage('associate.single.modal.actions.associate_another.label', [], 'sylament-actions')),
        ] : []);

        $this->successNotificationTitle(new TranslatableMessage('associate.single.notifications.associated.title', [], 'sylament-actions'));

        $this->defaultColor('gray');

        $this->schema(static fn(AssociateAction $action): array => [$action->getRecordSelect()]);

        $this->action(static function (AssociateAction $action, array $arguments, array $data, Schema $schema): void {
            $relationship = $action->getRelationshipOrFail();

            foreach ($action->findRecordsToAssociate($relationship, $data) as $record) {
                $action->record($record);

                $action->process($action->associateRecord(...), ['relationship' => $relationship]);
            }

            if ($arguments['another'] ?? false) {
                $action->callAfter();
                $action->sendSuccessNotification();
                $action->record(null);
                $schema->fill();
                $action->halt();

                return;
            }

            $action->success();
        });
    }

    public function recordSelect(?Closure $callback): static
    {
        $this->modifyRecordSelectUsing = $callback;

        return $this;
    }

    public function recordSelectOptionsQuery(?Closure $callback): static
    {
        $this->modifyRecordSelectOptionsQueryUsing = $callback;

        return $this;
    }

    public function associateAnother(bool|Closure $condition = true): static
    {
        $this->canAssociateAnother = $condition;

        return $this;
    }

    public function preloadRecordSelect(bool|Closure $condition = true): static
    {
        $this->isRecordSelectPreloaded = $condition;

        return $this;
    }

    public function canAssociateAnother(): bool
    {
        return (bool) $this->evaluate($this->canAssociateAnother);
    }

    public function isRecordSelectPreloaded(): bool
    {
        return (bool) $this->evaluate($this->isRecordSelectPreloaded);
    }

    public function multiple(bool|Closure $condition = true): static
    {
        $this->isMultiple = $condition;

        return $this;
    }

    public function isMultiple(): bool
    {
        return (bool) $this->evaluate($this->isMultiple);
    }

    /**
     * @param array<string>|Closure|null $columns
     */
    public function recordSelectSearchColumns(array|Closure|null $columns): static
    {
        $this->recordSelectSearchColumns = $columns;

        return $this;
    }

    /**
     * @return array<string>|null
     */
    public function getRecordSelectSearchColumns(): ?array
    {
        return $this->evaluate($this->recordSelectSearchColumns);
    }

    public function forceSearchCaseInsensitive(bool|Closure|null $condition = true): static
    {
        $this->isSearchForcedCaseInsensitive = $condition;

        return $this;
    }

    public function isSearchForcedCaseInsensitive(): ?bool
    {
        return $this->evaluate($this->isSearchForcedCaseInsensitive);
    }

    public function getRecordSelect(): Select
    {
        $searchColumns = $this->getRecordSelectSearchColumns();

        $select = Select::make('recordId')
            ->label(new TranslatableMessage('associate.single.modal.fields.record_id.label', [], 'sylament-actions'))
            ->required()
            ->multiple($this->isMultiple())
            ->searchable($searchColumns === null ? true : array_values($searchColumns))
            ->getSearchResultsUsing(fn(Select $component, string $search): array => $this->getRecordSelectOptions($component->getOptionsLimit(), $search, $component->getSearchColumns()))
            ->getOptionLabelUsing(fn(mixed $value): ?string => is_int($value) || is_string($value) ? ($this->getRecordSelectOptionLabels([$value])[$value] ?? null) : null)
            ->getOptionLabelsUsing(fn(array $values): array => $this->getRecordSelectOptionLabels(array_values(array_filter($values, static fn(mixed $value): bool => is_int($value) || is_string($value)))))
            ->options($this->isRecordSelectPreloaded() ? fn(Select $component): array => $this->getRecordSelectOptions($component->getOptionsLimit()) : null)
            ->dynamicOptions(fn(): ?bool => $this->isRecordSelectPreloaded() ? null : false)
            ->hiddenLabel();

        return $this->evaluate($this->modifyRecordSelectUsing, ['select' => $select]) ?? $select;
    }

    /**
     * The relationship the picked records join — the table's, since an associate
     * has nothing to associate to without one.
     *
     * @internal
     */
    protected function getRelationshipOrFail(): Relationship
    {
        return $this->getTable()?->getRelationship()
            ?? throw new LogicException(sprintf('The action [%s] associates records through a relationship, which only a table declaring relationship() can supply.', $this->getName()));
    }

    /**
     * Every target record not already related, under recordSelectOptionsQuery()'s
     * scope — built from the relationship, never from the table's query, so the
     * table's own scopes cannot reach records that are outside it by definition.
     *
     * @internal
     */
    protected function getRecordSelectOptionsQuery(?string $search = null): QueryBuilder
    {
        $query = $this->getAssociationReader()->createRelationshipCandidateQuery($this->getRelationshipOrFail());

        return $this->evaluate($this->modifyRecordSelectOptionsQueryUsing, ['query' => $query, 'search' => $search], [QueryBuilder::class => $query]) ?? $query;
    }

    /**
     * The select's options: searched over the given columns (or the title
     * attribute), limited, ordered by the title attribute unless the query
     * orders itself, and read as one projection when the title is a plain
     * attribute — else hydrated and titled record by record.
     *
     * @internal
     *
     * @param array<string>|null $searchColumns
     * @return array<int|string, string>
     */
    protected function getRecordSelectOptions(int $optionsLimit, ?string $search = null, ?array $searchColumns = null): array
    {
        $reader = $this->getAssociationReader();
        $targetClass = $reader->describeRelationship($this->getRelationshipOrFail())->targetClass;
        $titleAttribute = $this->getRecordTitleAttribute();
        $query = $this->getRecordSelectOptionsQuery($search);

        if ($query->getMaxResults() === null) {
            $query->setMaxResults($optionsLimit);
        }

        $columns = $searchColumns ?? ($titleAttribute === null ? [] : [$titleAttribute]);

        if (filled($search) && $columns !== []) {
            $metadata = $query->getEntityManager()->getClassMetadata($targetClass);
            $comparisons = [];

            foreach ($columns as $column) {
                if (! $metadata->hasField($column)) {
                    throw new LogicException(sprintf('The action [%s] searches [%s] on [%s], which maps no such field.', $this->getName(), $column, $targetClass));
                }

                $comparisons[] = SearchConstraint::like($query, "record.{$column}", $search, $this->isSearchForcedCaseInsensitive());
            }

            $query->andWhere($query->expr()->orX(...$comparisons));
        }

        $ordersByTitle = $titleAttribute !== null && $query->getDQLPart('orderBy') === [];
        $projectsTitle = $titleAttribute !== null
            && ! $this->hasCustomRecordTitle()
            && ($this->hasCustomRecordTitleAttribute() || ! ($this->getTable()?->hasCustomRecordTitle() ?? false));

        if (($ordersByTitle || $projectsTitle) && ! $query->getEntityManager()->getClassMetadata($targetClass)->hasField($titleAttribute)) {
            throw new LogicException(sprintf('The action [%s] titles and orders its options by [%s] on [%s], which maps no such field; name a mapped field, or order the options in recordSelectOptionsQuery() and title them with recordTitle().', $this->getName(), $titleAttribute, $targetClass));
        }

        if ($ordersByTitle) {
            $query->orderBy("record.{$titleAttribute}");
        }

        if ($projectsTitle) {
            $selection = IdentifierConstraint::select($query, 'record', $targetClass);

            /** @var list<array<string, mixed>> $rows */
            $rows = $query->select(implode(', ', [...$selection->expressions, "record.{$titleAttribute} AS sy_title"]))->getQuery()->getArrayResult();
            $options = [];

            foreach ($rows as $row) {
                $title = $row['sy_title'] ?? null;
                $options[$selection->keyOfHydrated($row)] = is_scalar($title) ? (string) $title : '';
            }

            return $options;
        }

        /** @var list<mixed> $records */
        $records = $query->getQuery()->getResult();
        $options = [];

        foreach ($records as $record) {
            if (is_object($record)) {
                $options[$reader->getRecordKey($record)] = (string) $this->getRecordTitle($record);
            }
        }

        return $options;
    }

    /**
     * @internal
     *
     * @param list<int|string> $values
     * @return array<int|string, string>
     */
    protected function getRecordSelectOptionLabels(array $values): array
    {
        $labels = [];

        foreach ($this->findCandidatesByKey($values) as $record) {
            $labels[$this->getAssociationReader()->getRecordKey($record)] = (string) $this->getRecordTitle($record);
        }

        return $labels;
    }

    /**
     * The submitted key(s), re-resolved through the candidate query — a key
     * the select never offered is simply absent, and refused. An empty
     * submission is refused first, because the count check cannot tell zero
     * resolved records from zero submitted keys.
     *
     * @internal
     *
     * @param array<mixed> $data
     * @return list<object>
     */
    protected function findRecordsToAssociate(Relationship $relationship, array $data): array
    {
        $keys = array_values(array_filter(wrap($data['recordId'] ?? null), static fn(mixed $value): bool => is_int($value) || is_string($value)));

        if ($keys === []) {
            throw new LogicException(sprintf('The action [%s] was submitted with no record to associate.', $this->getName()));
        }

        $records = $this->findCandidatesByKey($keys);

        if (count($records) !== count($keys)) {
            throw new LogicException(sprintf("The action [%s] was asked to associate a record its select never offered — the key is malformed, outside recordSelectOptionsQuery()'s scope, or already associated.", $this->getName()));
        }

        return $records;
    }

    /**
     * The candidates the keys name, each once however many keys spell it.
     *
     * @param list<int|string> $keys
     * @return list<object>
     */
    private function findCandidatesByKey(array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        $targetClass = $this->getAssociationReader()->describeRelationship($this->getRelationshipOrFail())->targetClass;
        $query = $this->getRecordSelectOptionsQuery();
        $records = [];

        foreach (IdentifierConstraint::batch($query->getEntityManager(), $targetClass, array_map(strval(...), $keys)) as $index => $batch) {
            $batchQuery = $index === 0 ? $query : $this->getRecordSelectOptionsQuery();

            /** @var list<mixed> $found */
            $found = $batchQuery
                ->andWhere(IdentifierConstraint::in($batchQuery, 'record', $targetClass, $batch, 'sylament_selected_record_keys'))
                ->getQuery()
                ->getResult();

            array_push($records, ...array_values(array_filter($found, is_object(...))));
        }

        return array_values(array_combine(array_map(spl_object_id(...), $records), $records));
    }

    /**
     * The default step `using()` replaces: point the record at the owner (a
     * one-to-many) or add it to the owning collection (a many-to-many), and flush.
     */
    private function associateRecord(Relationship $relationship, object $record): void
    {
        $this->getAssociationReader()->attach($relationship, $record);
        $this->getEntityManagerForRecord($record)->flush();
    }
}
