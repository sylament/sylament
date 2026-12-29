<?php

declare(strict_types=1);

namespace Sylament\Panels\Resources\Concerns;

use Closure;
use LogicException;
use Sylament\Actions\Action;
use Sylament\Actions\ActionGroup;
use Sylament\Actions\AssociateAction;
use Sylament\Actions\AttachAction;
use Sylament\Actions\CreateAction;
use Sylament\Actions\DeleteAction;
use Sylament\Actions\DeleteBulkAction;
use Sylament\Actions\DetachAction;
use Sylament\Actions\DetachBulkAction;
use Sylament\Actions\DissociateAction;
use Sylament\Actions\DissociateBulkAction;
use Sylament\Actions\EditAction;
use Sylament\Actions\ReplicateAction;
use Sylament\Actions\ViewAction;
use Sylament\Panels\Concerns\RefusesUndeclaredStatics;
use Sylament\Panels\CurrentPanel;
use Sylament\Panels\PanelRegistry;
use Sylament\Panels\Resources\ParentResourceRegistration;
use Sylament\Panels\Resources\Resource;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\Relationship;
use Sylament\Support\Authorization\AccessDecisions;
use Sylament\Tables\Table;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Authorization\AuthorizationCheckerInterface;
use Symfony\Contracts\Service\Attribute\Required;
use UnitEnum;

use function Sylament\Support\filled;
use function Symfony\Component\String\u;

/**
 * One owner record's association as a table: the association it lists, the
 * title it carries, and — where the records also have a resource of their own —
 * the schemas, labels and page URLs that resource answers with. Composed by
 * both hosts of the tier, the embedded relation manager and the routed
 * `ManageRelatedRecords` page.
 */
trait InteractsWithRelationshipTable
{
    /*
     * The insert stays ungrouped, like the `insteadof` blocks in both hosts:
     * Rector splits a grouped `use` and drops the adaptations with it.
     */
    use HasTabs;
    use HonorsAuthorizationMethodOverrides;
    use RefusesUndeclaredStatics;

    // Security: a relationship table asks the application's voters each ability Filament's policies answer, through its
    // related resource for that resource's records, else on the record or the table's record class under its own
    // switches; the relation actions ask nothing unless the host overrides their `get*AuthorizationResponse()` or
    // `can*()`.

    protected static string $relationship;

    protected static ?string $relationshipTitle = null;

    /**
     * @var class-string<Resource>|null
     */
    protected static ?string $relatedResource = null;

    protected static bool $shouldCheckPolicyExistence = true;

    protected static bool $shouldSkipAuthorization = false;

    private ?AuthorizationCheckerInterface $relationshipTableAuthorizationChecker = null;

    private ?CurrentPanel $relationshipTableCurrentPanel = null;

    private ?PanelRegistry $relationshipTablePanels = null;

    /**
     * @internal the application's checker, `null` in a kernel without SecurityBundle
     */
    #[Required]
    public function setRelationshipTableAuthorizationChecker(?AuthorizationCheckerInterface $authorizationChecker = null): void
    {
        $this->relationshipTableAuthorizationChecker = $authorizationChecker;
    }

    /**
     * @internal the panel whose `strictAuthorization()` the table's own questions answer to
     */
    #[Required]
    public function setRelationshipTablePanelServices(CurrentPanel $currentPanel, PanelRegistry $panels): void
    {
        $this->relationshipTableCurrentPanel = $currentPanel;
        $this->relationshipTablePanels = $panels;
    }

    /**
     * @return class-string<Resource>|null
     */
    public static function getRelatedResource(): ?string
    {
        return static::$relatedResource;
    }

    public static function checkPolicyExistence(bool $condition = true): void
    {
        static::assertDeclaresStatic('shouldCheckPolicyExistence', __FUNCTION__);

        static::$shouldCheckPolicyExistence = $condition;
    }

    public static function skipAuthorization(bool $condition = true): void
    {
        // Security: skipping authorization allows every ability of this table to every user who reaches its host, save what
        // the host's own `can*()` overrides refuse.

        static::assertDeclaresStatic('shouldSkipAuthorization', __FUNCTION__);

        static::$shouldSkipAuthorization = $condition;
    }

    public static function shouldCheckPolicyExistence(): bool
    {
        return static::$shouldCheckPolicyExistence;
    }

    public static function shouldSkipAuthorization(): bool
    {
        return static::$shouldSkipAuthorization;
    }

    public static function getRelationshipName(): string
    {
        if (! isset(static::$relationship)) {
            throw new LogicException(sprintf('The relationship table [%s] names no relationship — set the $relationship static property to the owner association it lists.', static::class));
        }

        return static::$relationship;
    }

    /**
     * The declared title, else the related resource's own plural label, else the
     * association name humanized.
     */
    public function getRelationshipTitle(): string
    {
        $title = static::$relationshipTitle;

        if (filled($title)) {
            return $title;
        }

        $relatedResource = static::getRelatedResource();

        if ($relatedResource !== null) {
            return $this->getResourceRegistry()->get($relatedResource)->getTitleCasePluralRecordLabel();
        }

        return static::getHumanizedRelationshipName();
    }

    public function getRelationship(): Relationship
    {
        return new Relationship($this->getOwnerRecord(), static::getRelationshipName());
    }

    abstract public function getOwnerRecord(): object;

    public function form(Schema $schema): Schema
    {
        $relatedResource = static::getRelatedResource();

        if ($relatedResource === null) {
            return $schema;
        }

        return $this->getResourceRegistry()->get($relatedResource)->form($schema);
    }

    public function infolist(Schema $schema): Schema
    {
        $relatedResource = static::getRelatedResource();

        if ($relatedResource === null) {
            return $schema;
        }

        return $this->getResourceRegistry()->get($relatedResource)->infolist($schema);
    }

    /**
     * @internal
     */
    // Security: the host's `form()` and `infolist()` only feed its modals, so a client naming either would run its
    // actions with no record on a page that never shows it.
    protected function isSchemaReachable(string $name): bool
    {
        return ! in_array($name, ['form', 'infolist'], true);
    }

    /**
     * A related page of the records this table lists, carrying the owner record
     * where that page hangs under it. Null for a tier listing records no
     * resource speaks for — the host's own arms answer then.
     */
    public function getDefaultActionUrl(Action $action): ?string
    {
        $relatedResource = static::getRelatedResource();

        if ($relatedResource === null) {
            return null;
        }

        $resource = $this->getResourceRegistry()->get($relatedResource);
        $recordClass = $action->getRecordClass();

        if ($recordClass !== null && $recordClass !== $resource->getRecordClass()) {
            return null;
        }

        $parameters = $this->getRelatedResourceParentParameters($resource);

        if ($action instanceof CreateAction && $resource->hasPage('create')) {
            return $resource->getUrl('create', $parameters, shouldGuessMissingParameters: true);
        }

        if ($action instanceof EditAction && $resource->hasPage('edit') && $action->getRecord() !== null) {
            return $resource->getUrl('edit', [...$parameters, 'record' => $action->getRecord()], shouldGuessMissingParameters: true);
        }

        if ($action instanceof ViewAction && $resource->hasPage('view') && $action->getRecord() !== null) {
            return $resource->getUrl('view', [...$parameters, 'record' => $action->getRecord()], shouldGuessMissingParameters: true);
        }

        return null;
    }

    /**
     * The prefix this tier's page parameter takes, so two listings reached
     * through one URL never share a page number. Static by construction: a
     * `LiveProp` modifier reads it during hydration, where the table cannot be
     * built.
     */
    public function getTableQueryStringIdentifier(): ?string
    {
        return lcfirst(u(static::class)->afterLast('\\')->toString());
    }

    /**
     * @throws LogicException when no voter answers under the panel's `strictAuthorization()`, or a kernel without
     *                        SecurityBundle cannot answer `strictAuthorization()` or `checkPolicyExistence(false)`
     */
    public function getAuthorizationResponse(string|UnitEnum $action, ?object $record = null): AccessDecision
    {
        if (static::shouldSkipAuthorization()) {
            return AccessDecisions::make(isGranted: true);
        }

        $ability = Resource::getAuthorizationAbility($action);
        $relatedResource = static::getRelatedResource();

        if ($relatedResource !== null) {
            $resource = $this->getResourceRegistry()->get($relatedResource);
            $recordClass = $resource->getRecordClass();

            if (($record === null) || ($record instanceof $recordClass)) {
                return $this->getRelatedResourceAuthorizationResponse($resource, $ability, $record);
            }
        }

        return $this->getRelationshipTableSubjectAuthorizationResponse($ability, $record ?? $this->getRelationshipTableRecordClass());
    }

    /**
     * Asks an ability on any subject under this table's own switches and its panel's strictness, reading injected
     * services alone, so a host's gate may ask it of an instance nothing mounted.
     *
     * @internal
     *
     * @param object|class-string $subject
     *
     * @throws LogicException when no voter answers under the panel's `strictAuthorization()`, or a kernel without
     *                        SecurityBundle cannot answer `strictAuthorization()` or `checkPolicyExistence(false)`
     */
    public function getRelationshipTableSubjectAuthorizationResponse(string|UnitEnum $action, object|string $subject): AccessDecision
    {
        if (static::shouldSkipAuthorization()) {
            return AccessDecisions::make(isGranted: true);
        }

        // Security: a host built with `new` holds no checker either, which would read as a kernel without SecurityBundle
        // and allow, so it throws first.
        if ((! $this->relationshipTableCurrentPanel instanceof CurrentPanel) || (! $this->relationshipTablePanels instanceof PanelRegistry)) {
            throw new LogicException(sprintf('The relationship table [%s] was built outside the container, so it holds no authorization services; register it as an autowired service.', static::class));
        }

        return Resource::answerAuthorization(
            authorizationChecker: $this->relationshipTableAuthorizationChecker,
            currentPanel: $this->relationshipTableCurrentPanel,
            panels: $this->relationshipTablePanels,
            shouldCheckPolicyExistence: static::shouldCheckPolicyExistence(),
            asker: static::class,
            ability: Resource::getAuthorizationAbility($action),
            subject: $subject,
        );
    }

    /**
     * The ability a prebuilt table action asks, for the hosts' default action authorization; `null` for an action that
     * asks none.
     *
     * @internal
     */
    public function getRelationshipTableActionAuthorizationResponse(Action $action): ?AccessDecision
    {
        $record = $action->getRecord();
        $record = is_object($record) ? $record : null;

        return match (true) {
            $action instanceof ViewAction => ($record === null) ? $this->getAuthorizationResponse('view') : $this->getViewAuthorizationResponse($record),
            $action instanceof AssociateAction => $this->getOverriddenAuthorizationResponse('getAssociateAuthorizationResponse'),
            $action instanceof AttachAction => $this->getOverriddenAuthorizationResponse('getAttachAuthorizationResponse'),
            $action instanceof DetachAction => $this->getOverriddenRecordAuthorizationResponse('getDetachAuthorizationResponse', 'detach', $record),
            $action instanceof DetachBulkAction => $this->getOverriddenAuthorizationResponse('getDetachAnyAuthorizationResponse'),
            $action instanceof DissociateAction => $this->getOverriddenRecordAuthorizationResponse('getDissociateAuthorizationResponse', 'dissociate', $record),
            $action instanceof DissociateBulkAction => $this->getOverriddenAuthorizationResponse('getDissociateAnyAuthorizationResponse'),
            $action instanceof CreateAction => $this->getCreateActionAuthorizationResponse($action),
            $action instanceof DeleteAction => ($record === null) ? $this->getAuthorizationResponse('delete') : $this->getDeleteAuthorizationResponse($record),
            $action instanceof DeleteBulkAction => $this->getDeleteAnyAuthorizationResponse(),
            $action instanceof EditAction => ($record === null) ? $this->getAuthorizationResponse('update') : $this->getEditAuthorizationResponse($record),
            $action instanceof ReplicateAction => ($record === null) ? $this->getAuthorizationResponse('replicate') : $this->getReplicateAuthorizationResponse($record),
            default => null,
        };
    }

    /**
     * The per-record answer of a bulk action that authorizes its records one by one: `delete` for the bulk delete.
     *
     * @internal
     */
    public function getRelationshipTableIndividualRecordAuthorizationResponseResolver(Action $action): ?Closure
    {
        return ($action instanceof DeleteBulkAction) ? $this->getDeleteAuthorizationResponse(...) : null;
    }

    /**
     * @internal
     */
    protected static function getHumanizedRelationshipName(): string
    {
        return u(static::getRelationshipName())->kebab()->replace('-', ' ')->title(allWords: true)->toString();
    }

    /**
     * The association seeds the table, the active tab scopes it and the row is
     * seeded to open the record — an action carrying no URL becomes the row's
     * click target, one carrying a URL becomes its link. A related resource
     * stamps its labels and then configures it, so a column the resource
     * declares lands here too.
     */
    protected function makeTable(): Table
    {
        $table = Table::make($this)
            ->relationship(fn(): Relationship => $this->getRelationship())
            ->modifyQueryUsing($this->modifyQueryWithActiveTab(...))
            ->recordAction(static function (object $record, Table $table): ?string {
                foreach (['view', 'edit'] as $name) {
                    $action = $table->getAction($name);

                    if (!$action instanceof Action) {
                        continue;
                    }

                    $action = static::stampRecordOnActionChain($action, $record);

                    if ($action->isHidden() || filled($action->getUrl())) {
                        continue;
                    }

                    return $action->getName();
                }

                return null;
            });

        if (!$table->hasCustomRecordUrl()) {
            $table->recordUrl(static function (object $record, Table $table): ?string {
                foreach (['view', 'edit'] as $name) {
                    $action = $table->getAction($name);

                    if (!$action instanceof Action) {
                        continue;
                    }

                    $action = static::stampRecordOnActionChain($action, $record);

                    if ($action->isHidden()) {
                        continue;
                    }

                    $url = $action->getUrl();

                    if (filled($url)) {
                        return $url;
                    }
                }

                return null;
            });
        }

        $relatedResource = static::getRelatedResource();

        if ($relatedResource !== null) {
            $resource = $this->getResourceRegistry()->get($relatedResource);

            $table
                ->recordLabel($resource->getRecordLabel(...))
                ->pluralRecordLabel($resource->getPluralRecordLabel(...))
                ->recordTitleAttribute($resource->getRecordTitleAttribute(...))
                ->recordTitle($resource->getRecordTitle(...));

            $table = $resource->table($table);
        }

        $reorderAuthorization = $table->getReorderAuthorization();

        return $table->authorizeReorder(fn(Table $table): bool => $this->getReorderAuthorizationResponse()->isGranted && (bool) $table->evaluate($reorderAuthorization));
    }

    /**
     * The record an action is asked about rides its whole group chain: a hidden
     * or URL arm reading the record through its group otherwise answers for the
     * row the chain last carried.
     *
     * @internal
     */
    protected static function stampRecordOnActionChain(Action $action, object $record): Action
    {
        $clone = $action->getClone();
        $clone->record($record);

        $group = $clone->getGroup();

        while ($group instanceof ActionGroup) {
            $group->record($record);

            $group = $group->getGroup();
        }

        return $clone;
    }

    protected function getAssociateAuthorizationResponse(): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canAssociate', 'associate');
    }

    protected function getAttachAuthorizationResponse(): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canAttach', 'attach');
    }

    protected function getCreateAuthorizationResponse(): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canCreate', 'create');
    }

    protected function getDeleteAuthorizationResponse(object $record): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canDelete', 'delete', $record);
    }

    protected function getDeleteAnyAuthorizationResponse(): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canDeleteAny', 'deleteAny');
    }

    protected function getDetachAuthorizationResponse(object $record): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canDetach', 'detach', $record);
    }

    protected function getDetachAnyAuthorizationResponse(): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canDetachAny', 'detachAny');
    }

    protected function getDissociateAuthorizationResponse(object $record): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canDissociate', 'dissociate', $record);
    }

    protected function getDissociateAnyAuthorizationResponse(): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canDissociateAny', 'dissociateAny');
    }

    protected function getEditAuthorizationResponse(object $record): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canEdit', 'update', $record);
    }

    protected function getForceDeleteAuthorizationResponse(object $record): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canForceDelete', 'forceDelete', $record);
    }

    protected function getForceDeleteAnyAuthorizationResponse(): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canForceDeleteAny', 'forceDeleteAny');
    }

    protected function getReorderAuthorizationResponse(): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canReorder', 'reorder');
    }

    protected function getReplicateAuthorizationResponse(object $record): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canReplicate', 'replicate', $record);
    }

    protected function getRestoreAuthorizationResponse(object $record): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canRestore', 'restore', $record);
    }

    protected function getRestoreAnyAuthorizationResponse(): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canRestoreAny', 'restoreAny');
    }

    protected function getViewAnyAuthorizationResponse(): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canViewAny', 'viewAny');
    }

    protected function getViewAuthorizationResponse(object $record): AccessDecision
    {
        return $this->getAuthorizationResponseUsingMethodOverride('canView', 'view', $record);
    }

    protected function canAssociate(): bool
    {
        return $this->getAssociateAuthorizationResponse()->isGranted;
    }

    protected function canAttach(): bool
    {
        return $this->getAttachAuthorizationResponse()->isGranted;
    }

    protected function canCreate(): bool
    {
        return $this->getCreateAuthorizationResponse()->isGranted;
    }

    protected function canDelete(object $record): bool
    {
        return $this->getDeleteAuthorizationResponse($record)->isGranted;
    }

    protected function canDeleteAny(): bool
    {
        return $this->getDeleteAnyAuthorizationResponse()->isGranted;
    }

    protected function canDetach(object $record): bool
    {
        return $this->getDetachAuthorizationResponse($record)->isGranted;
    }

    protected function canDetachAny(): bool
    {
        return $this->getDetachAnyAuthorizationResponse()->isGranted;
    }

    protected function canDissociate(object $record): bool
    {
        return $this->getDissociateAuthorizationResponse($record)->isGranted;
    }

    protected function canDissociateAny(): bool
    {
        return $this->getDissociateAnyAuthorizationResponse()->isGranted;
    }

    protected function canEdit(object $record): bool
    {
        return $this->getEditAuthorizationResponse($record)->isGranted;
    }

    protected function canForceDelete(object $record): bool
    {
        return $this->getForceDeleteAuthorizationResponse($record)->isGranted;
    }

    protected function canForceDeleteAny(): bool
    {
        return $this->getForceDeleteAnyAuthorizationResponse()->isGranted;
    }

    protected function canReorder(): bool
    {
        return $this->getReorderAuthorizationResponse()->isGranted;
    }

    protected function canReplicate(object $record): bool
    {
        return $this->getReplicateAuthorizationResponse($record)->isGranted;
    }

    protected function canRestore(object $record): bool
    {
        return $this->getRestoreAuthorizationResponse($record)->isGranted;
    }

    protected function canRestoreAny(): bool
    {
        return $this->getRestoreAnyAuthorizationResponse()->isGranted;
    }

    protected function canViewAny(): bool
    {
        return $this->getViewAnyAuthorizationResponse()->isGranted;
    }

    protected function canView(object $record): bool
    {
        return $this->getViewAuthorizationResponse($record)->isGranted;
    }

    protected function can(string|UnitEnum $action, ?object $record = null): bool
    {
        return $this->getAuthorizationResponse($action, $record)->isGranted;
    }

    protected function getOverriddenAuthorizationResponse(string $method, ?object $record = null): ?AccessDecision
    {
        // Security: the associate, attach, detach and dissociate actions ask no ability by default, so their
        // `get*AuthorizationResponse()` methods answer only where the host overrides them or their `can*()` method.
        if (! $this->isAuthorizationResponseOverridden($method)) {
            return null;
        }

        return AccessDecisions::narrow(($record === null) ? $this->{$method}() : $this->{$method}($record), owner: sprintf('the relationship table [%s]', static::class));
    }

    abstract protected function getResourceRegistry(): ResourceRegistry;

    /**
     * The owner as the related resource's own parent parameter, where that
     * resource nests under a resource speaking for the owner. A related
     * resource nesting under nothing — or under something else — gets none.
     *
     * @return array<string, object>
     */
    private function getRelatedResourceParentParameters(Resource $resource): array
    {
        $registration = $resource->getParentResourceRegistration();

        if (! $registration instanceof ParentResourceRegistration) {
            return [];
        }

        $parentRecordClass = $this->getResourceRegistry()->get($registration->parentResource)->getRecordClass();
        $ownerRecord = $this->getOwnerRecord();

        if (! $ownerRecord instanceof $parentRecordClass) {
            return [];
        }

        return [$resource->getParentRouteParameterName() => $ownerRecord];
    }

    private function getRelatedResourceAuthorizationResponse(Resource $resource, string $ability, ?object $record): AccessDecision
    {
        $response = match ($ability) {
            'viewAny' => $resource->getViewAnyAuthorizationResponse(),
            'create' => $resource->getCreateAuthorizationResponse(),
            'deleteAny' => $resource->getDeleteAnyAuthorizationResponse(),
            'forceDeleteAny' => $resource->getForceDeleteAnyAuthorizationResponse(),
            'reorder' => $resource->getReorderAuthorizationResponse(),
            'restoreAny' => $resource->getRestoreAnyAuthorizationResponse(),
            default => null,
        };

        if ($response instanceof AccessDecision) {
            return $response;
        }

        if ($record === null) {
            return $resource->getAuthorizationResponse($ability);
        }

        return match ($ability) {
            'update' => $resource->getEditAuthorizationResponse($record),
            'view' => $resource->getViewAuthorizationResponse($record),
            'delete' => $resource->getDeleteAuthorizationResponse($record),
            'forceDelete' => $resource->getForceDeleteAuthorizationResponse($record),
            'replicate' => $resource->getReplicateAuthorizationResponse($record),
            'restore' => $resource->getRestoreAuthorizationResponse($record),
            default => $resource->getAuthorizationResponse($ability, $record),
        };
    }

    /**
     * An overridden record method cannot answer for an action holding no record, so the ability is asked of the
     * record class instead.
     */
    private function getOverriddenRecordAuthorizationResponse(string $method, string $ability, ?object $record): ?AccessDecision
    {
        if (($record === null) && $this->isAuthorizationResponseOverridden($method)) {
            return $this->getAuthorizationResponse($ability);
        }

        return $this->getOverriddenAuthorizationResponse($method, $record);
    }

    private function isAuthorizationResponseOverridden(string $method): bool
    {
        $canMethod = u($method)->trimPrefix('get')->trimSuffix('AuthorizationResponse')->prepend('can')->toString();

        return $this->isAuthorizationMethodOverridden($method) || (method_exists($this, $canMethod) && $this->isAuthorizationMethodOverridden($canMethod));
    }

    private function getCreateActionAuthorizationResponse(CreateAction $action): AccessDecision
    {
        $recordClass = $action->getRecordClass();

        if (($recordClass === null) || ($recordClass === $this->getRelationshipTableRecordClass())) {
            return $this->getCreateAuthorizationResponse();
        }

        return $this->getRelationshipTableSubjectAuthorizationResponse('create', $recordClass);
    }

    /**
     * @return class-string
     */
    private function getRelationshipTableRecordClass(): string
    {
        return $this->getTable()->getRecordClass()
            ?? throw new LogicException(sprintf('The relationship table [%s] lists no record class to ask an ability about.', static::class));
    }
}
