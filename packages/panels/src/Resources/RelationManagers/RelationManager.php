<?php

declare(strict_types=1);

namespace Sylament\Panels\Resources\RelationManagers;

use BackedEnum;
use Closure;
use Doctrine\ORM\QueryBuilder;
use LogicException;
use Sylament\Actions\Action;
use Sylament\Actions\Concerns\HasActions;
use Sylament\Actions\Contracts\InteractsWithActions;
use Sylament\Actions\CreateAction;
use Sylament\Actions\EditAction;
use Sylament\Actions\ViewAction;
use Sylament\Panels\Concerns\BelongsToPanel;
use Sylament\Panels\Resources\Concerns\InteractsWithRelationshipTable;
use Sylament\Panels\Resources\Pages\Page;
use Sylament\Panels\Resources\RelationManagers\Concerns\CanAuthorizeAccess;
use Sylament\Panels\Resources\Resource;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Schemas\Components\Tabs\Tab;
use Sylament\Schemas\Concerns\HasSchemas;
use Sylament\Schemas\Contracts\HasRenderHookScopes;
use Sylament\Schemas\Contracts\InteractsWithSchemas;
use Sylament\Schemas\Schema;
use Sylament\Schemas\State\AssociationReader;
use Sylament\Schemas\State\Relationship;
use Sylament\Support\Authorization\AccessDecisions;
use Sylament\Support\Concerns\HasTranslator;
use Sylament\Support\Enums\IconPosition;
use Sylament\Tables\Concerns\HasTable;
use Sylament\Tables\Contracts\InteractsWithTable;
use Sylament\Tables\Table;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatableInterface;
use Symfony\UX\LiveComponent\Attribute\LiveProp;
use Symfony\UX\LiveComponent\DefaultActionTrait;
use Symfony\UX\LiveComponent\Metadata\UrlMapping;
use Symfony\UX\TwigComponent\Attribute\PostMount;
use Twig\Markup;

use function Sylament\Support\blank;
use function Sylament\Support\filled;

/**
 * One owner record's association, as a live component of its own: a table
 * scoped to the association, the actions that write it, and the modals those
 * actions open. It is mounted by an embed on the owning page's content schema,
 * never routed to.
 */
abstract class RelationManager implements HasRenderHookScopes, InteractsWithActions, InteractsWithSchemas, InteractsWithTable
{
    use BelongsToPanel {
        BelongsToPanel::hydratePanelId as protected hydrateBelongingPanelId;
    }
    use CanAuthorizeAccess;
    use DefaultActionTrait;
    use HasActions;
    use HasSchemas {
        HasSchemas::resolveSchemaByName as private resolveHostSchemaByName;
    }
    use HasTable;
    use HasTranslator;
    /*
     * One `use` statement per trait, and the exclusions naming traits inserted
     * above: Rector's `SeparateMultiUseImportsRector` splits a grouped insert and
     * drops every `insteadof` with it, which turns the composition into a fatal.
     */
    use InteractsWithRelationshipTable {
        InteractsWithRelationshipTable::makeTable insteadof HasTable;
        InteractsWithRelationshipTable::makeTable as makeBaseRelationshipTable;
        InteractsWithRelationshipTable::getTableQueryStringIdentifier insteadof HasTable;
        InteractsWithRelationshipTable::getDefaultActionUrl insteadof HasActions;
        InteractsWithRelationshipTable::isSchemaReachable insteadof HasSchemas;
    }

    /**
     * The owner page's ancestor route keys, keyed by the parameter each travels
     * under and ordered root-first, as the page's own `parentRecords` holds them;
     * empty under a page that nests under nothing.
     *
     * @var array<string, string>
     */
    #[LiveProp(hydrateWith: 'hydrateParentRecords')]
    public array $parentRecords = [];

    /**
     * The owner's route key, never the record itself — the wire carries a
     * scalar and {@see getOwnerRecord()} resolves it through the page's
     * resource.
     */
    #[LiveProp(hydrateWith: 'hydrateOwnerRecord', dehydrateWith: 'dehydrateOwnerRecord')]
    public ?string $ownerRecord = null;

    /**
     * @var class-string<Page>|null
     */
    #[LiveProp(hydrateWith: 'hydratePageClass', dehydrateWith: 'dehydratePageClass')]
    public ?string $pageClass = null;

    protected static ?string $title = null;

    protected static string|BackedEnum|null $icon = null;

    protected static IconPosition $iconPosition = IconPosition::Before;

    protected static ?string $badge = null;

    protected static ?string $badgeColor = null;

    protected static string|Markup|null $badgeTooltip = null;

    protected string $template = '@SylamentPanels/partials/RelationManager/index.html.twig';

    private ?object $cachedOwnerRecord = null;

    /**
     * @var list<array{parameter: string, resource: Resource, record: object}>|null
     */
    private ?array $resolvedParentRecords = null;

    private ?ResourceRegistry $resourceRegistry = null;

    private ?AssociationReader $associationReader = null;

    #[Required]
    public function setResourceRegistry(ResourceRegistry $resourceRegistry): void
    {
        $this->resourceRegistry = $resourceRegistry;
    }

    /**
     * @internal the reader `canViewForRecord()` reads the owner's association through
     */
    #[Required]
    public function setAssociationReader(AssociationReader $associationReader): void
    {
        $this->associationReader = $associationReader;
    }

    /**
     * @param array<string, mixed> $properties
     */
    public static function make(array $properties = []): RelationManagerConfiguration
    {
        return new RelationManagerConfiguration(static::class, $properties);
    }

    public static function getComponentName(): string
    {
        return str_replace('\\', ':', static::class);
    }

    public static function getTitle(object $ownerRecord, string $pageClass): string|TranslatableInterface
    {
        return static::$title ?? (filled(static::$relationshipTitle) ? static::$relationshipTitle : static::getHumanizedRelationshipName());
    }

    public static function getIcon(object $ownerRecord, string $pageClass): string|BackedEnum|Markup|null
    {
        return static::$icon;
    }

    public static function getIconPosition(object $ownerRecord, string $pageClass): IconPosition
    {
        return static::$iconPosition;
    }

    public static function getBadge(object $ownerRecord, string $pageClass): string|TranslatableInterface|null
    {
        return static::$badge;
    }

    public static function getBadgeColor(object $ownerRecord, string $pageClass): ?string
    {
        return static::$badgeColor;
    }

    public static function getBadgeTooltip(object $ownerRecord, string $pageClass): string|Markup|TranslatableInterface|null
    {
        return static::$badgeTooltip;
    }

    public static function getTabComponent(object $ownerRecord, string $pageClass): Tab
    {
        return Tab::make(static::getTitle($ownerRecord, $pageClass))
            ->badge(static::getBadge($ownerRecord, $pageClass))
            ->badgeColor(static::getBadgeColor($ownerRecord, $pageClass))
            ->badgeTooltip(static::getBadgeTooltip($ownerRecord, $pageClass))
            ->icon(static::getIcon($ownerRecord, $pageClass))
            ->iconPosition(static::getIconPosition($ownerRecord, $pageClass));
    }

    /**
     * Whether the signed-in user may list this manager's records under the owner: always under `skipAuthorization()`,
     * else the related resource's `canAccess()`, else `viewAny` on the class the owner's association holds; a
     * `canViewAny()` override of the manager may then refuse. The tabs and
     * a relation group ask an unmounted instance, so an override reads the owner from its argument, never
     * `getOwnerRecord()`.
     *
     * @throws LogicException when no voter answers under the panel's `strictAuthorization()`, or a kernel without
     *                        SecurityBundle cannot answer `strictAuthorization()` or `checkPolicyExistence(false)`
     */
    public function canViewForRecord(object $ownerRecord, string $pageClass): bool
    {
        $relatedResource = static::getRelatedResource();

        $response = match (true) {
            static::shouldSkipAuthorization() => AccessDecisions::make(isGranted: true),
            $relatedResource !== null => AccessDecisions::make(isGranted: $this->getResourceRegistry()->get($relatedResource)->canAccess()),
            default => $this->getRelationshipTableSubjectAuthorizationResponse('viewAny', $this->getAssociationReader()->describeRelationship(new Relationship($ownerRecord, static::getRelationshipName()))->targetClass),
        };

        return $this->applyAuthorizationMethodOverride('canViewAny', $response, null)->isGranted;
    }

    /**
     * The mount props every registration of this manager carries. Empty here —
     * Filament's only entry is the lazy flag, which does not port.
     *
     * @return array<string, mixed>
     */
    public static function getDefaultProperties(): array
    {
        return [];
    }

    /**
     * UX sets the prop only once this returns, so it sets it first for the access check.
     *
     * @internal
     *
     * @param array<string, string> $parentRecords
     *
     * @return array<string, string>
     */
    public function hydrateParentRecords(array $parentRecords): array
    {
        $this->parentRecords = $parentRecords;
        $this->authorizeAccessOnceHydrated('parentRecords');

        return $parentRecords;
    }

    /**
     * UX sets the prop only once this returns, so it sets it first for the access check.
     *
     * @internal
     */
    public function hydrateOwnerRecord(?string $ownerRecord): ?string
    {
        $this->ownerRecord = $ownerRecord;
        $this->authorizeAccessOnceHydrated('ownerRecord');

        return $ownerRecord;
    }

    /**
     * The wire value is the route key the property holds, not the entity
     * `PropertyAccessor` reads out of the same-named `getOwnerRecord()`.
     */
    public function dehydrateOwnerRecord(mixed $value): ?string
    {
        return $this->ownerRecord;
    }

    /**
     * UX sets the prop only once this returns, so it sets it first for the access check.
     *
     * @internal
     *
     * @param class-string<Page>|null $pageClass
     *
     * @return class-string<Page>|null
     */
    public function hydratePageClass(?string $pageClass): ?string
    {
        $this->pageClass = $pageClass;
        $this->authorizeAccessOnceHydrated('pageClass');

        return $pageClass;
    }

    /**
     * @return class-string<Page>|null
     */
    public function dehydratePageClass(mixed $value): ?string
    {
        return $this->pageClass;
    }

    /**
     * The access check resolves the owner inside the panel this restores and boots, so it waits for this too.
     *
     * @internal
     */
    public function hydratePanelId(?string $panelId): ?string
    {
        $panelId = $this->hydrateBelongingPanelId($panelId);
        $this->authorizeAccessOnceHydrated('panelId');

        return $panelId;
    }

    public function getTemplate(): string
    {
        return $this->template;
    }

    /**
     * @return class-string<Page>
     */
    public function getPageClass(): string
    {
        return $this->pageClass
            ?? throw new LogicException(sprintf('The relation manager [%s] carries no page class — mount it with the class of the page that embeds it.', static::class));
    }

    /**
     * @return array<string>
     */
    public function getRenderHookScopes(): array
    {
        return [
            static::class,
            $this->getPageClass(),
        ];
    }

    /**
     * The owner, resolved within the last record of the owner page's parent chain where the page nests under one.
     */
    public function getOwnerRecord(): object
    {
        if ($this->cachedOwnerRecord !== null) {
            return $this->cachedOwnerRecord;
        }

        $key = $this->ownerRecord;

        if (blank($key)) {
            throw new NotFoundHttpException(sprintf('The relation manager [%s] carries no owner record key to resolve.', static::class));
        }

        $resource = $this->getOwnerPageResource();
        $chain = $this->getResolvedParentRecords();
        $parentRecord = $chain === [] ? null : array_last($chain)['record'];
        $record = $resource->resolveRecordRouteBinding($key, $parentRecord === null ? null : fn(): QueryBuilder => $resource->getParentScopedRecordQuery($parentRecord));

        if ($record === null) {
            throw new NotFoundHttpException(sprintf('No record matching [%s] exists for the resource [%s].', $key, $this->getPageClass()::getResource()));
        }

        return $this->cachedOwnerRecord = $record;
    }

    public function getDefaultActionSchemaResolver(Action $action): ?Closure
    {
        return match (true) {
            $action instanceof CreateAction, $action instanceof EditAction => $this->form(...),
            $action instanceof ViewAction => fn(Schema $schema): Schema => $this->infolist($this->form($schema)),
            default => null,
        };
    }

    public function getDefaultActionRelationship(Action $action): ?Relationship
    {
        return $action instanceof CreateAction ? $this->getRelationship() : null;
    }

    /**
     * The ability a prebuilt action asks when it is the table's, holds a record or is a create action; `null` for any
     * other action, which the developer authorizes on the action itself.
     */
    public function getDefaultActionAuthorizationResponse(Action $action): ?AccessDecision
    {
        if ((! $action instanceof CreateAction) && (! $action->getTable() instanceof Table) && (! is_object($action->getRecord()))) {
            return null;
        }

        return $this->getRelationshipTableActionAuthorizationResponse($action);
    }

    public function getDefaultActionIndividualRecordAuthorizationResponseResolver(Action $action): ?Closure
    {
        if (! $action->getTable() instanceof Table) {
            return null;
        }

        return $this->getRelationshipTableIndividualRecordAuthorizationResponseResolver($action);
    }

    /**
     * The manager declares no named schema of its own: an action modal's schema
     * is minted per mount and cached, so discovery has nothing to walk.
     *
     * @return array<string>
     */
    public function schemas(): array
    {
        return [];
    }

    public function getDefaultTestingSchemaName(): ?string
    {
        return 'tableFiltersForm';
    }

    public function resolveSchemaByName(string $name): ?Schema
    {
        // A table without filters caches no filters form, and the testing default must resolve on any table.
        if ($name === 'tableFiltersForm') {
            return $this->getTableFiltersForm();
        }

        return $this->resolveHostSchemaByName($name);
    }

    /**
     * The page of the browser's URL, for a manager a live request mounts: UX's client sends that URL in `X-Live-Url`.
     *
     * @internal
     */
    #[PostMount]
    public function seedTablePageFromLiveUrl(): void
    {
        $request = $this->getBelongingPanelRequests()->getMainRequest();
        $mapping = $this->getTableUrlMapping('page');

        if (! $mapping instanceof UrlMapping) {
            return;
        }

        $parameter = $mapping->as ?? 'tablePage';

        if (! $request instanceof Request || ! $request->attributes->has('_live_component') || $request->query->has($parameter)) {
            return;
        }

        parse_str((string) parse_url((string) $request->headers->get('X-Live-Url'), PHP_URL_QUERY), $query);
        $page = $query[$parameter] ?? null;

        if (is_string($page) && ctype_digit($page)) {
            $this->tablePage = (int) $page;
        }
    }

    protected function getTableUrlMapping(string $prop): ?UrlMapping
    {
        return $prop === 'page' ? new UrlMapping(as: $this->getTablePageUrlParameter()) : null;
    }

    protected function makeTable(): Table
    {
        return $this->makeBaseRelationshipTable()
            ->heading(fn(): string|TranslatableInterface => static::getTitle($this->getOwnerRecord(), $this->getPageClass()));
    }

    private function getTablePageUrlParameter(): string
    {
        return $this->getTableQueryStringIdentifier() . 'Page';
    }

    /**
     * The ancestors above the owner page, root-first, as the page's resource resolves the keys {@see $parentRecords}
     * carries. Memoized for the request; the keys are re-resolved on the next one.
     *
     * @internal
     *
     * @return list<array{parameter: string, resource: Resource, record: object}>
     */
    protected function getResolvedParentRecords(): array
    {
        return $this->resolvedParentRecords ??= $this->getOwnerPageResource()->resolveParentRecordChain($this->parentRecords);
    }

    /**
     * @internal the registry the resource tier reaches its siblings through
     */
    protected function getResourceRegistry(): ResourceRegistry
    {
        return $this->resourceRegistry
            ?? throw new LogicException(sprintf('The relation manager [%s] was built outside the container, so it holds no resource registry; register it as an autowired service.', static::class));
    }

    private function getAssociationReader(): AssociationReader
    {
        return $this->associationReader
            ?? throw new LogicException(sprintf('The relation manager [%s] was built outside the container, so it holds no association reader; register it as an autowired service.', static::class));
    }

    private function getOwnerPageResource(): Resource
    {
        return $this->getPageResource($this->getPageClass());
    }

    private function getPageResource(string $pageClass): Resource
    {
        if (! is_subclass_of($pageClass, Page::class)) {
            throw new NotFoundHttpException(sprintf('The relation manager [%s] was mounted against [%s], which is not a resource page.', static::class, $pageClass));
        }

        return $this->getResourceRegistry()->get($pageClass::getResource());
    }
}
