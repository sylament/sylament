<?php

declare(strict_types=1);

namespace Sylament\Actions;

use BackedEnum;
use Closure;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ObjectManager;
use LogicException;
use ReflectionClass;
use Sylament\Actions\Concerns\BelongsToGroup;
use Sylament\Actions\Concerns\BelongsToLiveComponent;
use Sylament\Actions\Concerns\BelongsToSchemaComponent;
use Sylament\Actions\Concerns\BelongsToTable;
use Sylament\Actions\Concerns\CanBeAuthorized;
use Sylament\Actions\Concerns\CanBeDisabled;
use Sylament\Actions\Concerns\CanBeHidden;
use Sylament\Actions\Concerns\CanBeMarkedAsRead;
use Sylament\Actions\Concerns\CanBeMounted;
use Sylament\Actions\Concerns\CanBeOutlined;
use Sylament\Actions\Concerns\CanBeRateLimited;
use Sylament\Actions\Concerns\CanBeSorted;
use Sylament\Actions\Concerns\CanCallParentAction;
use Sylament\Actions\Concerns\CanClose;
use Sylament\Actions\Concerns\CanDeselectRecordsAfterCompletion;
use Sylament\Actions\Concerns\CanDispatchEvent;
use Sylament\Actions\Concerns\CanFetchSelectedRecords;
use Sylament\Actions\Concerns\CanNotify;
use Sylament\Actions\Concerns\CanOpenModal;
use Sylament\Actions\Concerns\CanOpenUrl;
use Sylament\Actions\Concerns\CanRedirect;
use Sylament\Actions\Concerns\CanRequireConfirmation;
use Sylament\Actions\Concerns\CanSubmitForm;
use Sylament\Actions\Concerns\CanUseDatabaseTransactions;
use Sylament\Actions\Concerns\HasAction;
use Sylament\Actions\Concerns\HasArguments;
use Sylament\Actions\Concerns\HasData;
use Sylament\Actions\Concerns\HasExtraModalOverlayAttributes;
use Sylament\Actions\Concerns\HasExtraModalWindowAttributes;
use Sylament\Actions\Concerns\HasGroupedIcon;
use Sylament\Actions\Concerns\HasLabel;
use Sylament\Actions\Concerns\HasLifecycleHooks;
use Sylament\Actions\Concerns\HasMountableArguments;
use Sylament\Actions\Concerns\HasName;
use Sylament\Actions\Concerns\HasParentActions;
use Sylament\Actions\Concerns\HasSchema;
use Sylament\Actions\Concerns\HasSize;
use Sylament\Actions\Concerns\HasTableIcon;
use Sylament\Actions\Concerns\HasTooltip;
use Sylament\Actions\Concerns\HasWizard;
use Sylament\Actions\Concerns\InteractsWithRecord;
use Sylament\Actions\Concerns\InteractsWithSelectedRecords;
use Sylament\Actions\Enums\ActionStatus;
use Sylament\Schemas\Components\Component;
use Sylament\Schemas\Components\Concerns\CanAccessAssociations;
use Sylament\Schemas\Components\Concerns\CanAccessProperties;
use Sylament\Schemas\Components\Contracts\HasExtraItemActions;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\Get;
use Sylament\Schemas\State\Set;
use Sylament\Support\Components\Concerns\HasColor;
use Sylament\Support\Components\Concerns\HasExtraAttributes;
use Sylament\Support\Components\Concerns\HasIcon;
use Sylament\Support\Components\Concerns\HasIconManager;
use Sylament\Support\Components\Concerns\HasIconPosition;
use Sylament\Support\Components\Concerns\HasIconSize;
use Sylament\Support\Components\ViewComponent;
use Sylament\Support\Contracts\ScalableIcon;
use Sylament\Support\Enums\IconPosition;
use Sylament\Support\Enums\IconSize;
use Sylament\Support\Enums\Size;
use Sylament\Support\Evaluation\ClosureParameter;
use Sylament\Support\Exceptions\Cancel;
use Sylament\Support\Exceptions\Halt;
use Sylament\Tables\Columns\Column;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Twig\Environment;
use Twig\Markup;

use function Sylament\Support\filled;
use function Sylament\Support\get_record_label;
use function Sylament\Support\plural;

class Action extends ViewComponent
{
    use BelongsToGroup;
    use BelongsToLiveComponent;
    use BelongsToSchemaComponent;
    use BelongsToTable;
    use CanAccessAssociations;
    use CanAccessProperties;
    use CanBeAuthorized;
    use CanBeDisabled;
    use CanBeHidden;
    use CanBeMarkedAsRead;
    use CanBeMounted;
    use CanBeOutlined;
    use CanBeRateLimited;
    use CanBeSorted;
    use CanCallParentAction;
    use CanClose;
    use CanDeselectRecordsAfterCompletion;
    use CanDispatchEvent;
    use CanFetchSelectedRecords;
    use CanNotify;
    use CanOpenModal;
    use CanOpenUrl;
    use CanRedirect;
    use CanRequireConfirmation;
    use CanSubmitForm;
    use CanUseDatabaseTransactions;
    use HasAction;
    use HasArguments;
    use HasColor;
    use HasData;
    use HasExtraAttributes;
    use HasExtraModalOverlayAttributes;
    use HasExtraModalWindowAttributes;
    use HasGroupedIcon;
    use HasIcon;
    use HasIconManager;
    use HasIconPosition;
    use HasIconSize;
    use HasLabel;
    use HasLifecycleHooks;
    use HasMountableArguments;
    use HasName;
    use HasParentActions;
    use HasSchema;
    use HasSize;
    use HasTableIcon;
    use HasTooltip;
    use HasWizard;
    use InteractsWithRecord;
    use InteractsWithSelectedRecords;

    protected string $evaluationIdentifier = 'action';

    public const string BADGE_TEMPLATE = '@SylamentActions/partials/Action/Badge.html.twig';

    public const string GROUPED_TEMPLATE = '@SylamentActions/partials/Action/Grouped.html.twig';

    public const string BUTTON_TEMPLATE = '@SylamentActions/partials/Action/Button.html.twig';

    public const string ICON_BUTTON_TEMPLATE = '@SylamentActions/partials/Action/IconButton.html.twig';

    public const string LINK_TEMPLATE = '@SylamentActions/partials/Action/Link.html.twig';

    protected string|Closure|null $defaultTemplate = self::BUTTON_TEMPLATE;

    protected bool|Closure $isBulk = false;

    protected ?ActionStatus $status = null;

    protected ?int $nestingIndex = null;

    protected ?self $parentAction = null;

    /**
     * @internal memo: configure() has returned, so a call on the action is the developer's own
     */
    protected bool $isConfigured = false;

    public static function getDefaultName(): ?string
    {
        return null;
    }

    public static function make(?string $name = null): static
    {
        $action = static::newInstance();

        $action->name($name ?? static::getDefaultName());

        $action->configure();

        return $action;
    }

    public function configure(): static
    {
        parent::configure();

        $this->isConfigured = true;

        return $this;
    }

    public function render(Environment $twig): ?string
    {
        $this->refuseConfirmationOfLink();

        return parent::render($twig);
    }

    /**
     * @internal the refusal `render()`, `toArray()` and infolists' entry wrapper run, because a notification renders an
     * action rebuilt from its array, and an entry draws the link of its action around its own content
     */
    public function refuseConfirmationOfLink(): void
    {
        if ($this->hasUrl() && $this->isConfirmationRequiredByCaller() && !$this->hasCustomModalPresence()) {
            throw new LogicException(sprintf(
                'The action [%s] has a url(), so its requiresConfirmation() never shows: a link navigates without opening a modal. Drop requiresConfirmation(), or drop url() and redirect after the confirmation with successRedirectUrl().',
                $this->getName(),
            ));
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $this->refuseConfirmationOfLink();

        $icon = $this->getIcon();

        if ($icon instanceof BackedEnum && !$icon instanceof ScalableIcon) {
            $icon = (string) $icon->value;
        }

        $iconSize = $this->getIconSize();
        $size = $this->getSize();

        return [
            'name' => $this->getName(),
            'color' => $this->getColor(),
            'event' => $this->getEvent(),
            'eventData' => $this->getEventData(),
            'dispatchDirection' => $this->getDispatchDirection(),
            'dispatchToComponent' => $this->getDispatchToComponent(),
            'extraAttributes' => $this->getExtraAttributes(),
            'icon' => $icon,
            'iconPosition' => $this->getIconPosition()->value,
            'iconSize' => $iconSize instanceof IconSize ? $iconSize->value : $iconSize,
            'isOutlined' => $this->isOutlined(),
            'isDisabled' => $this->isDisabled(),
            'label' => $this->getLabel(),
            'shouldClose' => $this->shouldClose(),
            'shouldMarkAsRead' => $this->shouldMarkAsRead(),
            'shouldMarkAsUnread' => $this->shouldMarkAsUnread(),
            'shouldOpenUrlInNewTab' => $this->shouldOpenUrlInNewTab(),
            'size' => $size instanceof Size ? $size->value : $size,
            'template' => $this->getTemplate(),
            'tooltip' => $this->getTooltip(),
            'url' => $this->getUrl(),
        ];
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): static
    {
        $name = $data['name'] ?? null;
        $static = static::make(is_string($name) ? $name : null);

        $template = $data['template'] ?? null;

        if (in_array($template, [
            static::BADGE_TEMPLATE,
            static::BUTTON_TEMPLATE,
            static::GROUPED_TEMPLATE,
            static::ICON_BUTTON_TEMPLATE,
            static::LINK_TEMPLATE,
        ], true)) {
            $static->template($template);
        }

        $size = $data['size'] ?? null;

        if ($size instanceof Size || is_string($size)) {
            $static->size($size);
        }

        $static->close((bool) ($data['shouldClose'] ?? false));

        $color = $data['color'] ?? null;
        $static->color(match (true) {
            is_string($color) => $color,
            is_array($color) => array_filter($color, is_string(...)),
            default => null,
        });

        $static->disabled((bool) ($data['isDisabled'] ?? false));

        $direction = $data['dispatchDirection'] ?? null;
        $event = $data['event'] ?? null;
        $event = is_string($event) ? $event : null;

        $eventData = $data['eventData'] ?? [];
        $eventData = is_array($eventData) ? $eventData : [];

        $to = $data['dispatchToComponent'] ?? null;

        match (true) {
            $direction === 'self' => $static->dispatchSelf($event, $eventData),
            $direction === 'to' && is_string($to) => $static->dispatchTo($to, $event, $eventData),
            default => $static->dispatch($event, $eventData),
        };

        $extraAttributes = $data['extraAttributes'] ?? [];
        $static->extraAttributes(is_array($extraAttributes) ? $extraAttributes : []);

        $icon = $data['icon'] ?? null;
        $static->icon(is_string($icon) || $icon instanceof BackedEnum || $icon instanceof Markup ? $icon : null);

        $iconPosition = $data['iconPosition'] ?? null;
        $static->iconPosition($iconPosition instanceof IconPosition || is_string($iconPosition) ? $iconPosition : null);

        $iconSize = $data['iconSize'] ?? null;
        $static->iconSize($iconSize instanceof IconSize || is_string($iconSize) ? $iconSize : null);

        $label = $data['label'] ?? null;
        $static->label(is_string($label) || $label instanceof Markup ? $label : null);

        $static->markAsRead((bool) ($data['shouldMarkAsRead'] ?? false));
        $static->markAsUnread((bool) ($data['shouldMarkAsUnread'] ?? false));
        $static->outlined((bool) ($data['isOutlined'] ?? false));

        $url = $data['url'] ?? null;
        $static->url(is_string($url) ? $url : null, (bool) ($data['shouldOpenUrlInNewTab'] ?? false));

        $tooltip = $data['tooltip'] ?? null;
        $static->tooltip(is_string($tooltip) || $tooltip instanceof Markup ? $tooltip : null);

        return $static;
    }

    public function isBadge(): bool
    {
        return $this->getTemplate() === static::BADGE_TEMPLATE;
    }

    public function badge(): static
    {
        return $this->template(static::BADGE_TEMPLATE);
    }

    public function button(): static
    {
        return $this->template(static::BUTTON_TEMPLATE);
    }

    public function isButton(): bool
    {
        return $this->getTemplate() === static::BUTTON_TEMPLATE;
    }

    public function grouped(): static
    {
        return $this->template(static::GROUPED_TEMPLATE);
    }

    public function iconButton(): static
    {
        return $this->template(static::ICON_BUTTON_TEMPLATE);
    }

    public function isIconButton(): bool
    {
        return $this->getTemplate() === static::ICON_BUTTON_TEMPLATE;
    }

    public function link(): static
    {
        return $this->template(static::LINK_TEMPLATE);
    }

    public function isLink(): bool
    {
        return $this->getTemplate() === static::LINK_TEMPLATE;
    }

    public function getLiveComponentCallMountedActionName(): string
    {
        return 'callMountedAction';
    }

    /**
     * @param array<string, mixed> $parameters
     */
    public function call(array $parameters = []): mixed
    {
        try {
            return $this->evaluate($this->getAction(), $parameters);
        } finally {
            if ($this->shouldDeselectRecordsAfterCompletion() && ($host = $this->getLiveComponentOrNull()) instanceof InteractsWithTable) {
                $host->deselectAllTableRecords();
            }
        }
    }

    public function cancel(bool $shouldRollBackDatabaseTransaction = false): void
    {
        throw new Cancel()->rollBackDatabaseTransaction($shouldRollBackDatabaseTransaction);
    }

    public function halt(bool $shouldRollBackDatabaseTransaction = false): void
    {
        throw new Halt()->rollBackDatabaseTransaction($shouldRollBackDatabaseTransaction);
    }

    public function bulk(bool|Closure $condition = true): static
    {
        $this->isBulk = $condition;

        return $this;
    }

    public function isBulk(): bool
    {
        return (bool) $this->evaluate($this->isBulk);
    }

    public function success(): void
    {
        $this->status = ActionStatus::Success;
    }

    public function failure(): void
    {
        $this->status = ActionStatus::Failure;
    }

    public function getStatus(): ActionStatus
    {
        if ($this->status instanceof ActionStatus) {
            return $this->status;
        }

        if (! $this->canAccessSelectedRecords()) {
            return ActionStatus::Success;
        }

        if ($this->successfulSelectedRecordsCount === $this->totalSelectedRecordsCount) {
            return ActionStatus::Success;
        }

        return ActionStatus::Failure;
    }

    public function nestingIndex(?int $index): static
    {
        $this->nestingIndex = $index;

        return $this;
    }

    public function getNestingIndex(): ?int
    {
        return $this->nestingIndex;
    }

    public function parentAction(?self $action): static
    {
        $this->parentAction = $action;

        return $this;
    }

    public function getParentAction(): ?self
    {
        return $this->parentAction;
    }

    public function getRecord(bool $withDefault = true): mixed
    {
        $record = $this->evaluate($this->record);

        if (is_object($record) || filled($record)) {
            return $this->ensureCorrectRecordType($record);
        }

        $record = $this->getGroup()?->getRecord()
            ?? $this->getSchemaContainer()?->getRecord()
            ?? $this->getSchemaComponent()?->getRecord();

        if ($record !== null) {
            return $this->ensureCorrectRecordType($record);
        }

        if (! $withDefault) {
            return null;
        }

        return $this->ensureCorrectRecordType($this->getLiveComponentOrNull()?->getDefaultActionRecord($this));
    }

    /**
     * @return class-string|null
     */
    public function getRecordClass(bool $withDefault = true): ?string
    {
        $class = $this->getCustomRecordClass()
            ?? $this->getTable()?->getRecordClass();

        if ($class !== null) {
            return $class;
        }

        $record = $this->getRecord($withDefault);

        if (is_object($record)) {
            return $record::class;
        }

        $class = $this->getGroup()?->getRecordClass()
            ?? $this->getSchemaContainer()?->getRecordClass()
            ?? $this->getSchemaComponent()?->getRecordClass();

        if ($class !== null || ! $withDefault) {
            return $class;
        }

        return $this->getLiveComponentOrNull()?->getDefaultActionRecordClass($this);
    }

    public function getRecordLabel(): ?string
    {
        $label = $this->getCustomRecordLabel();

        if (filled($label)) {
            return $label;
        }

        $label = $this->getTable()?->getRecordLabel();

        if (filled($label)) {
            return $label;
        }

        $class = $this->getRecordClass();
        $host = $this->getLiveComponentOrNull();

        if ($class === null) {
            return $this->translateRecordText($host?->getDefaultActionRecordLabel($this));
        }

        if ($class === $host?->getDefaultActionRecordClass($this)) {
            return $this->translateRecordText($host->getDefaultActionRecordLabel($this)) ?? get_record_label($class);
        }

        return get_record_label($class);
    }

    public function getPluralRecordLabel(): ?string
    {
        $label = $this->getCustomPluralRecordLabel();

        if (filled($label)) {
            return $label;
        }

        $label = $this->getTable()?->getPluralRecordLabel();

        if (filled($label)) {
            return $label;
        }

        $singular = $this->getRecordLabel();

        return $singular === null ? null : plural($singular);
    }

    public function getRecordTitle(?object $record = null): ?string
    {
        $record ??= $this->getRecordObject();

        if ($record !== null) {
            $title = $this->getCustomRecordTitle($record);

            if (filled($title)) {
                return $title;
            }

            $title = $this->getTable()?->getRecordTitle($record);

            if (filled($title)) {
                return $title;
            }
        }

        return $this->translateRecordText($this->getLiveComponentOrNull()?->getDefaultActionRecordTitle($this))
            ?? $this->getRecordLabel();
    }

    public function getRecordTitleAttribute(): ?string
    {
        return $this->getCustomRecordTitleAttribute() ?? $this->getTable()?->getRecordTitleAttribute();
    }

    public function shouldClearRecordAfter(): bool
    {
        return false;
    }

    public function clearRecordAfter(): void
    {
        if (! $this->shouldClearRecordAfter()) {
            return;
        }

        $this->record(null);
    }

    /**
     * @return array<string, mixed>
     */
    public function getContext(): array
    {
        $context = [];

        if (filled($recordKey = $this->resolveContextRecordKey())) {
            $context['recordKey'] = $recordKey;
        }

        if ($this->parentAction instanceof self) {
            return $context;
        }

        if ($this->hasTable()) {
            $context['table'] = true;
        }

        if ($this->hasTable() && $this->isBulk()) {
            $context['bulk'] = true;
        }

        if (filled($schemaComponentKey = ($this->getSchemaContainer() ?? $this->getSchemaComponent())?->getKey())) {
            $context['schemaComponent'] = $schemaComponentKey;
        }

        return $context;
    }

    /**
     * What a click on a trigger of this action sends the host, the arguments and the context only where there are any.
     *
     * @internal what the trigger templates and the entry wrapper write as the parameters of `live#action`
     *
     * @return array{action: string, name: string, arguments?: array<string, mixed>, context?: array<string, mixed>}
     */
    public function getMountParameters(): array
    {
        $parameters = ['action' => 'mountAction', 'name' => $this->getName()];

        if (($arguments = $this->getInvokedArguments() ?? []) !== []) {
            $parameters['arguments'] = $arguments;
        }

        if (($context = $this->getContext()) !== []) {
            $parameters['context'] = $context;
        }

        return $parameters;
    }

    /**
     * The key a frame carries for the action's record. A table action with no
     * parent action carries one only as a record action of its table, not a
     * bulk one, or as a column's action, and then, for a record of the table's
     * class, the key the table mints, a composite identifier included. Such an
     * action holding a record of another class, and every other action, one in
     * another's modal included, carries the record's literal `id`, and only
     * where one scalar field is the record's whole identity, else none.
     */
    private function resolveContextRecordKey(): ?string
    {
        $table = $this->getTable();
        $isRootTableAction = $table instanceof Table && ! $this->getParentAction() instanceof self;

        if ($isRootTableAction && ! $this->isRecordOrColumnActionOf($table)) {
            return null;
        }

        $record = $this->getRecord(withDefault: false);
        $recordClass = $table?->getRecordClass();

        if ($isRootTableAction && $recordClass !== null && $record instanceof $recordClass) {
            return $table->getRecordKey($record);
        }

        if (is_object($record) && ! $this->isRecordKeyedByOneScalarField($record)) {
            return null;
        }

        return $this->resolveRecordKey($record);
    }

    /**
     * A record action is found by its name, as Filament's `getContext()` asks,
     * because each row draws a clone of it; a column's action by identity, as
     * `resolveTableAction()` binds it.
     */
    private function isRecordOrColumnActionOf(Table $table): bool
    {
        if (! $this->isBulk() && array_key_exists($this->getName(), $table->getFlatRecordActions())) {
            return true;
        }

        return array_any($table->getColumns(), fn(Column $column): bool => $column->getAction() === $this);
    }

    /**
     * Whether one scalar field is the record's whole identity, whatever that
     * field is called — the shape a single property read can name. True
     * wherever no mapping answers, too: an anonymous class, which Doctrine
     * refuses to describe at all, a class no manager maps, and a record reached
     * without a registry. The literal reading is then the only identity there
     * is.
     */
    private function isRecordKeyedByOneScalarField(object $record): bool
    {
        if (new ReflectionClass($record)->isAnonymous()) {
            return true;
        }

        $manager = $this->managerRegistry?->getManagerForClass($record::class);

        if (! $manager instanceof ObjectManager) {
            return true;
        }

        $metadata = $manager->getClassMetadata($record::class);
        $identifier = $metadata->getIdentifier();

        return count($identifier) === 1 && ! $metadata->hasAssociation($identifier[0]);
    }

    public function getClone(): static
    {
        $clone = clone $this;

        $clone->cachedModalActions = null;
        $clone->cachedModalFooterActions = null;
        $clone->cachedExtraModalFooterActions = null;

        return $clone;
    }

    protected function resolveDefaultClosureDependencyForEvaluationByName(string $parameterName): ?ClosureParameter
    {
        return match ($parameterName) {
            'record' => ClosureParameter::make($this->getRecord()),
            'recordClass' => ClosureParameter::make($this->getRecordClass()),
            'arguments' => ClosureParameter::make($this->getArguments()),
            'data' => ClosureParameter::make($this->getData()),
            'liveComponent' => ClosureParameter::make($this->getLiveComponent()),
            'table' => ClosureParameter::make($this->getTable()),
            'mountedActions' => ClosureParameter::make($this->getLiveComponent()->getMountedActions()),
            'schemaOperation', 'context', 'operation' => ClosureParameter::make($this->getSchemaContainer()?->getOperation() ?? $this->getSchemaComponent()?->getContainer()->getOperation()),
            'records', 'selectedRecords' => $this->hasCanAccessSelectedRecords()
                ? ClosureParameter::make($this->getIndividuallyAuthorizedSelectedRecords())
                : parent::resolveDefaultClosureDependencyForEvaluationByName($parameterName),
            'recordsQuery', 'selectedRecordsQuery' => $this->hasCanAccessSelectedRecords()
                ? ClosureParameter::make($this->getSelectedRecordsQuery())
                : parent::resolveDefaultClosureDependencyForEvaluationByName($parameterName),
            'schema' => ClosureParameter::make($this->getSchemaContainer()),
            'schemaComponent', 'component' => ClosureParameter::make($this->getSchemaComponent()),
            'schemaGet', 'get' => ClosureParameter::make($this->getSchemaComponentOrFail()->makeGetUtility()->skipComponentsChildSchemasWhileSearching(false)),
            'schemaSet', 'set' => ClosureParameter::make($this->getSchemaComponentOrFail()->makeSetUtility()->skipComponentsChildSchemasWhileSearching(false)),
            'schemaComponentState', 'state' => ClosureParameter::make($this->getSchemaComponentState()),
            'schemaState' => ClosureParameter::make($this->getSchemaState()),
            default => parent::resolveDefaultClosureDependencyForEvaluationByName($parameterName),
        };
    }

    protected function resolveDefaultClosureDependencyForEvaluationByType(string $parameterType): ?ClosureParameter
    {
        return match ($parameterType) {
            QueryBuilder::class => $this->hasCanAccessSelectedRecords()
                ? ClosureParameter::make($this->getSelectedRecordsQuery())
                : parent::resolveDefaultClosureDependencyForEvaluationByType($parameterType),
            Get::class => ClosureParameter::make($this->getSchemaComponentOrFail()->makeGetUtility()->skipComponentsChildSchemasWhileSearching(false)),
            Table::class => ClosureParameter::make($this->getTable()),
            Set::class => ClosureParameter::make($this->getSchemaComponentOrFail()->makeSetUtility()->skipComponentsChildSchemasWhileSearching(false)),
            default => $this->resolveRecordByType($parameterType) ?? parent::resolveDefaultClosureDependencyForEvaluationByType($parameterType),
        };
    }

    public function getSchemaComponentState(): mixed
    {
        $schemaContainer = $this->getSchemaContainer();

        while ($schemaContainer instanceof Schema) {
            $parentComponent = $schemaContainer->getParentComponent();

            if (!$parentComponent instanceof Component) {
                break;
            }

            if ($parentComponent->hasStatePath()) {
                return $parentComponent->getState();
            }

            $schemaContainer = $parentComponent->getContainer();
        }

        return $this->getSchemaComponent()?->getState();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function getSchemaState(): ?array
    {
        $schemaComponent = $this->getSchemaComponent();
        $itemKey = $this->getArguments()['item'] ?? null;

        if ($schemaComponent instanceof HasExtraItemActions && (is_string($itemKey) || is_int($itemKey)) && $itemKey !== '') {
            return $schemaComponent->getItemState((string) $itemKey);
        }

        $schemaContainer = $this->getSchemaContainer();

        while ($schemaContainer instanceof Schema) {
            if (filled($schemaContainer->getStatePath(isAbsolute: false))) {
                return $schemaContainer->getState();
            }

            $parentComponent = $schemaContainer->getParentComponent();

            if (!$parentComponent instanceof Component) {
                return $schemaContainer->getState();
            }

            $schemaContainer = $parentComponent->getContainer();
        }

        return null;
    }
}
