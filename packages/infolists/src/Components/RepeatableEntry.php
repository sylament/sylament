<?php

declare(strict_types=1);

namespace Sylament\Infolists\Components;

use Closure;
use Doctrine\Persistence\ManagerRegistry;
use LogicException;
use Sylament\Actions\Action;
use Sylament\Infolists\Components\RepeatableEntry\TableColumn;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Concerns\CanLimitItemsForProcessing;
use Sylament\Schemas\Components\Concerns\HasContainerGridLayout;
use Sylament\Schemas\Components\Contracts\HasValidationConstraints;
use Sylament\Schemas\Identity\RecordItemKey;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\AssociationTarget;
use Sylament\Schemas\State\RecordManager;
use Sylament\Schemas\State\StatePathSegment;
use Sylament\Support\Components\Concerns\CanBeContained;
use Traversable;
use Twig\Environment;

use function Sylament\Support\filled;

class RepeatableEntry extends Entry
{
    use CanBeContained;
    use CanLimitItemsForProcessing;
    use HasContainerGridLayout;

    private const string UNSAFE_ITEM_KEY_PREFIX = 'item-';

    private const string REPEATED_ITEM_KEY_PREFIX = 'repeat-';

    protected string $template = '@SylamentInfolists/partials/RepeatableEntry/index.html.twig';

    /**
     * @var array<TableColumn>|Closure|null
     */
    protected array|Closure|null $tableColumns = null;

    /**
     * The items the cached schemas were built for.
     *
     * @internal
     *
     * @var array<array-key, mixed>|null
     */
    protected ?array $cachedItemsState = null;

    /**
     * What the cached schemas were found stale against, for the build that follows to draw the very items compared.
     *
     * @var array<array-key, mixed>|null
     */
    private ?array $comparedItemsState = null;

    /**
     * @internal machinery state
     */
    private bool $isAskingWhetherShown = false;

    /**
     * Lay the items out as one table row each, pairing the item's components with
     * these columns by position.
     *
     * @param array<TableColumn>|Closure|null $columns
     */
    public function table(array|Closure|null $columns): static
    {
        $this->tableColumns = $columns;

        return $this;
    }

    /**
     * @return array<TableColumn>|null
     */
    public function getTableColumns(): ?array
    {
        return $this->evaluate($this->tableColumns);
    }

    public function isTable(): bool
    {
        return filled($this->getTableColumns());
    }

    /**
     * @return array<array-key, Schema>
     */
    public function getItems(): array
    {
        return $this->getCachedDefaultChildSchemas();
    }

    /**
     * One schema per item, each a clone of the `components()` template bound to the item: a record, or an array of values
     * with the mark of the state it was read off. An item of any other kind holds no values, and its schema says so, or
     * its components would read the record around the entry at a path where another item may stand.
     *
     * @return array<array-key, Schema>
     */
    public function getDefaultChildSchemas(): array
    {
        $items = $this->comparedItemsState ?? $this->getItemsState();
        $this->comparedItemsState = null;
        $this->ensureItemsCanBeProcessed(count($items));
        $this->cachedItemsState = $items;

        $template = $this->getChildSchema();

        if (! $template instanceof Schema) {
            return [];
        }

        $isFromRawState = $this->isConstantStateFromRawState();
        $schemas = [];

        foreach ($this->keyItems($items) as $key => $item) {
            $key = (string) $key;
            $schema = $template->getClone()->statePath($key)->key($key)->inlineLabel(false);

            if (is_object($item) && ! $item instanceof Closure) {
                $schemas[$key] = $schema->record($item);

                continue;
            }

            /** @var array<string, mixed> $values */
            $values = is_array($item) ? $item : [];
            $schemas[$key] = $schema->constantState($values)->constantStateFromRawState($isFromRawState);
        }

        return $schemas;
    }

    /**
     * The walks over live state pass the items by, save where a limit bounds a list the browser may have written: there
     * they enter them, so a list over the limit is refused before the action of the request stores it. Only the walks
     * do: the items hold no state, so the keys still say the entry has none.
     *
     * @internal
     *
     * @return array<Schema>
     */
    public function getStateChildSchemas(bool $shouldBuild = true): array
    {
        $schemas = parent::getStateChildSchemas($shouldBuild);

        if (! $this->entersItemsInStateWalks()) {
            return $schemas;
        }

        $items = $shouldBuild ? $this->getItems() : $this->cachedDefaultChildSchemas ?? [];

        return [...array_values($items), ...array_values($schemas)];
    }

    /**
     * @internal
     *
     * @return list<string>
     */
    protected function getStateChildSchemaKeys(): array
    {
        return array_values(array_diff(parent::getStateChildSchemaKeys(), ['default']));
    }

    /**
     * What is declared is asked first, because to learn who wrote the list runs the state() and record() closures around
     * the entry, which without a repeater are all of the application's.
     */
    private function entersItemsInStateWalks(): bool
    {
        // A visible() closure that looks a component up comes back here.
        if ($this->isAskingWhetherShown || (!$this->getParentRepeaterItem() instanceof Schema)) {
            return false;
        }

        if (! $this->limitsItemsProcessed() || ! $this->isConstantStateFromRawState() || ! $this->hasClientWrittenItems()) {
            return false;
        }

        $this->isAskingWhetherShown = true;

        try {
            for ($component = $this; $component instanceof Component; $component = $component->getContainer()->getParentComponent()) {
                if ($component->isHidden()) {
                    return false;
                }
            }
        } finally {
            $this->isAskingWhetherShown = false;
        }

        return true;
    }

    /**
     * Read without the state, so that no default() is run for a blank list: what stands in its place is the
     * application's, and counted where it is drawn.
     */
    private function hasClientWrittenItems(): bool
    {
        $list = $this->getContainer()->getConstantState();
        $path = $this->getConstantStatePath();

        return filled($path === null ? $list : $this->getPropertyAccessor()->walkRecord($list, $path)->toState());
    }

    /**
     * Whether this entry or one declared inside it has a limit. Nothing is built to find out, so one that a closure
     * chooses inside an entry without a limit is not found.
     */
    private function limitsItemsProcessed(): bool
    {
        if ($this->getMaxItemsForProcessing() !== null) {
            return true;
        }

        $components = $this->getBuiltChildComponents(['default']);

        for ($index = 0; isset($components[$index]); $index++) {
            $component = $components[$index];

            if (($component instanceof self) && $component->limitsItemsProcessed()) {
                return true;
            }

            array_push($components, ...$component->getBuiltChildComponents($component->getStateChildSchemaKeys()));
        }

        return false;
    }

    /**
     * The items are compared and not their keys, so an array or an object that an action changed is drawn anew.
     */
    protected function areCachedDefaultChildSchemasFresh(): bool
    {
        $items = $this->getItemsState();

        if ($items === $this->cachedItemsState) {
            return true;
        }

        $this->comparedItemsState = $items;

        return false;
    }

    /**
     * @return array<array-key, mixed>
     *
     * @throws LogicException when the state is neither a list nor an object
     */
    private function getItemsState(): array
    {
        $state = $this->getState();

        return match (true) {
            $state === null => [],
            is_array($state) => $state,
            $state instanceof Traversable => $this->toArrayOfItems($state),
            is_object($state) => get_object_vars($state),
            // Security: what the browser may have written in place of a list counts as none.
            $this->isConstantStateFromRawState() => [],
            default => throw new LogicException(sprintf(
                'The [%s] repeatable entry repeats its schema for each item of a list, and its state is a %s. Give it a list, or show the value with an entry of its own, such as TextEntry.',
                $this->getName(),
                get_debug_type($state),
            )),
        };
    }

    /**
     * Security: an action finds its item by this key on the next request, so a key names one item and never the one that
     * took its place. A record is keyed by its identity and its class, which goes without saying where the mapping fixes
     * it, and a record given again by how often it was given before. Any other item keeps its key in the list, hashed
     * where it could be read for a record's, a slot's or a deeper path.
     *
     * @param array<array-key, mixed> $items
     *
     * @return array<array-key, mixed>
     */
    private function keyItems(array $items): array
    {
        $associatedClass = $this->findAssociatedClass();
        $keyedItems = [];
        $occurrences = [];

        foreach ($items as $key => $item) {
            $identity = $this->findIdentity($item);
            $key = $identity === null
                ? $this->toSafeItemKey($key)
                : $this->toRecordItemKey(...$identity, isClassNamed: $identity[0] !== $associatedClass);
            $occurrence = $occurrences[$key] = ($occurrences[$key] ?? 0) + 1;

            $keyedItems[$occurrence === 1 ? $key : self::REPEATED_ITEM_KEY_PREFIX . "{$occurrence}-{$key}"] = $item;
        }

        return $keyedItems;
    }

    /**
     * The class at the root of what the associations along this entry's path lead to, null where the list is none's. A
     * record of another class may stand in the list all the same: a default(), or what a getter answers.
     */
    private function findAssociatedClass(): ?string
    {
        if ($this->constantStateOrigin === null) {
            return null;
        }

        [$class, $path] = $this->constantStateOrigin;
        $reader = $this->getContainer()->getAssociationReader();

        foreach (explode('.', $path) as $property) {
            $target = $reader->describe($class, $property);

            if (!$target instanceof AssociationTarget) {
                return null;
            }

            $class = $target->targetClass;
        }

        return $this->findRootClass($class);
    }

    /**
     * The class at the root of a stored record's hierarchy and the record's key, null for anything Doctrine maps no
     * identity of: an array, another object, an embeddable, an entity that has none yet.
     *
     * @return array{string, string}|null
     */
    private function findIdentity(mixed $item): ?array
    {
        if (! is_object($item)) {
            return null;
        }

        $rootClass = $this->findRootClass($item::class);

        if ($rootClass === null) {
            return null;
        }

        $recordKey = $this->getContainer()->getAssociationReader()->findRecordKey($item);

        return $recordKey === null ? null : [$rootClass, $recordKey];
    }

    /**
     * @param class-string $class
     */
    private function findRootClass(string $class): ?string
    {
        $metadata = $this->managerRegistry instanceof ManagerRegistry
            ? RecordManager::find($this->managerRegistry, $class)?->getClassMetadata($class)
            : null;

        return ($metadata?->getIdentifier() ?? []) === [] ? null : $metadata->rootEntityName;
    }

    /**
     * A class is named with `~` for each backslash, which a state path takes and nothing in a class name can hold.
     */
    private function toRecordItemKey(string $rootClass, string $recordKey, bool $isClassNamed): string
    {
        $key = ($isClassNamed ? str_replace('\\', '~', $rootClass) . '~' : '') . RecordItemKey::of($recordKey);

        return StatePathSegment::isSafe($key)
            ? $key
            : self::UNSAFE_ITEM_KEY_PREFIX . hash('sha256', "{$rootClass}\0{$recordKey}");
    }

    private function toSafeItemKey(int|string $key): string
    {
        if (is_int($key)) {
            return (string) $key;
        }

        $isTaken = RecordItemKey::is($key)
            || preg_match('/~record[-=]/', $key) === 1
            || str_starts_with($key, self::UNSAFE_ITEM_KEY_PREFIX)
            || str_starts_with($key, self::REPEATED_ITEM_KEY_PREFIX)
            // A slot nobody filled is looked up among the items.
            || in_array($key, ['default', ...$this->getSlotSchemaKeys(), ...array_keys($this->childComponents)], true);

        return $isTaken || ! StatePathSegment::isSafe($key)
            ? self::UNSAFE_ITEM_KEY_PREFIX . hash('sha256', $key)
            : $key;
    }

    public function render(Environment $twig): ?string
    {
        $this->refuseControlAroundItems();

        return parent::render($twig);
    }

    /**
     * @return array<array-key, mixed>
     */
    public function getExtraTemplateData(): array
    {
        $items = $this->getItems();
        $tableColumns = $this->getTableColumns() ?? [];

        $this->refuseDeclaredFields();

        return [
            ...parent::getExtraTemplateData(),
            'tableColumns' => $tableColumns,
            'tableRows' => $tableColumns === []
                ? []
                : array_map(fn(Schema $item): array => $this->buildTableRow($item, count($tableColumns)), $items),
        ];
    }

    /**
     * An item's components as the cells of its row, null for one that is hidden, which keeps its cell. Those past the
     * last column are dropped.
     *
     * @return list<Component|null>
     */
    private function buildTableRow(Schema $item, int $columnCount): array
    {
        $cells = [];

        foreach ($item->getComponents() as $component) {
            if (! $component instanceof Component) {
                throw new LogicException(sprintf(
                    'A column of the [%s] repeatable entry shows a component of the item, and [%s] is none. Give the action to an entry, with suffixAction() or hintAction(), or put it in an Actions component.',
                    $this->getName(),
                    $component::class,
                ));
            }

            if (count($cells) < $columnCount) {
                $cells[] = $component->isVisible() ? $component : null;
            }
        }

        return $cells;
    }

    /**
     * The items stand inside the element that would be the link or the button. One that holds a link, a button or
     * anything else to click would end that element early, and with it the root of the page's live component.
     *
     * @throws LogicException when the entry has a url() or an action()
     */
    private function refuseControlAroundItems(): void
    {
        $method = match (true) {
            $this->url !== null => 'url',
            $this->action instanceof Action => 'action',
            default => null,
        };

        if ($method !== null) {
            throw new LogicException(sprintf(
                'The [%1$s] repeatable entry has a %2$s(), which would put all of its items inside one link or button. Give the %2$s() to an entry of the item, or put an action beside the label with hintAction() or in a slot such as belowContent(). Where a configureUsing() gives it to every entry, take it back with %2$s(null).',
                $this->getName(),
                $method,
            ));
        }
    }

    /**
     * A field the schema of the items declares is refused before anything is drawn, for an empty list too and a hidden
     * one included, and one a closure chooses as it is drawn ({@see refuseFieldInChildSchema()}). A modal's fields are
     * none of an item's, and a repeatable entry inside an item refuses those in its own.
     */
    private function refuseDeclaredFields(): void
    {
        $components = $this->getBuiltChildComponents(['default']);

        for ($index = 0; isset($components[$index]); $index++) {
            $component = $components[$index];

            if ($component instanceof HasValidationConstraints) {
                $this->refuseField($component);
            }

            if ($component instanceof self) {
                $component->refuseDeclaredFields();
            }

            array_push($components, ...$component->getBuiltChildComponents($component->getStateChildSchemaKeys()));
        }
    }

    /**
     * A field in a slot of this entry's own is left alone, as in any entry's.
     *
     * @internal
     *
     * @throws LogicException when the schema is an item's
     */
    protected function refuseFieldInChildSchema(Component $field, Schema $childSchema): void
    {
        if (in_array($childSchema, $this->cachedDefaultChildSchemas ?? [], strict: true)) {
            $this->refuseField($field);
        }
    }

    private function refuseField(Component $field): never
    {
        throw new LogicException(sprintf(
            'The [%s] repeatable entry only shows its items, and one of them holds the field %s [%s], which would neither be filled nor saved. Show the value with an entry, such as TextEntry, or edit the items with a Repeater.',
            $this->getName(),
            $field::class,
            $field->getStatePath(isAbsolute: false),
        ));
    }
}
