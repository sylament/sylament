<?php

declare(strict_types=1);

namespace Sylament\Panels\Resources\Pages;

use Closure;
use LogicException;
use Sylament\Actions\Action;
use Sylament\Actions\CreateAction;
use Sylament\Actions\DeleteAction;
use Sylament\Actions\DeleteBulkAction;
use Sylament\Actions\EditAction;
use Sylament\Actions\ReplicateAction;
use Sylament\Actions\ViewAction;
use Sylament\Panels\Navigation\NavigationItem;
use Sylament\Panels\Pages\Enums\SubNavigationPosition;
use Sylament\Panels\Pages\Page as BasePage;
use Sylament\Panels\Panel;
use Sylament\Panels\Resources\Pages\Concerns\CanAuthorizeResourceAccess;
use Sylament\Panels\Resources\Pages\Concerns\InteractsWithParentRecord;
use Sylament\Panels\Resources\Resource;
use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Schemas\State\Relationship;
use Sylament\Support\Authorization\AccessDecisions;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Security\Core\Authorization\AccessDecision;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Contracts\Service\Attribute\Required;
use Symfony\Contracts\Translation\TranslatableInterface;
use Twig\Markup;

use function Sylament\Support\filled;

abstract class Page extends BasePage
{
    use CanAuthorizeResourceAccess;
    use InteractsWithParentRecord;

    /**
     * @var class-string<Resource>
     */
    protected static string $resource;

    protected static ?string $breadcrumb = null;

    protected static bool $isDiscovered = false;

    private ?ResourceRegistry $resourceRegistry = null;

    #[Required]
    public function setResourceRegistry(ResourceRegistry $resourceRegistry): void
    {
        $this->resourceRegistry = $resourceRegistry;
    }

    /**
     * @return class-string<Resource>
     */
    public static function getResource(): string
    {
        return static::$resource;
    }

    /**
     * @return array<string>
     */
    public function getRenderHookScopes(): array
    {
        return [
            ...parent::getRenderHookScopes(),
            static::getResource(),
        ];
    }

    public static function route(string $path): PageRegistration
    {
        return new PageRegistration(static::class, $path);
    }

    /**
     * The answer of the page's resource.
     */
    public static function isEmailVerificationRequired(Panel $panel): bool
    {
        return static::getResource()::isEmailVerificationRequired($panel);
    }

    public function getResourceInstance(): Resource
    {
        return $this->getResourceRegistry()->get(static::getResource());
    }

    /**
     * @internal the registry the resource tier reaches its siblings through
     */
    protected function getResourceRegistry(): ResourceRegistry
    {
        return $this->resourceRegistry
            ?? throw new LogicException(sprintf('The resource page [%s] was built outside the container, so it holds no resource registry; register it as an autowired service.', static::class));
    }

    public function getBreadcrumb(): string|Markup
    {
        return static::$breadcrumb ?? $this->getTitle();
    }

    /**
     * @return array<int|string, string|Markup|TranslatableInterface>
     */
    public function getBreadcrumbs(): array
    {
        return [
            ...$this->getResourceBreadcrumbs(),
            $this->getBreadcrumb(),
        ];
    }

    public function hasResourceBreadcrumbs(): bool
    {
        return true;
    }

    /**
     * The trail above this page's own crumb: for every ancestor, root-first, the
     * resource's own listing and then the record itself, and last this
     * resource's listing. A crumb whose URL the trail already spends renders
     * unlinked rather than replacing the earlier one — a nested resource with no
     * listing of its own is reached through its parent's record page, which is
     * the crumb directly above it.
     *
     * @return array<int|string, string|Markup|TranslatableInterface>
     */
    public function getResourceBreadcrumbs(): array
    {
        if (! $this->hasResourceBreadcrumbs()) {
            return [];
        }

        $breadcrumbs = [];
        $parameters = [];

        foreach ($this->getResolvedParentRecords() as $link) {
            $ancestorResource = $link['resource'];
            $ancestorRecord = $link['record'];

            $breadcrumbs = $this->appendBreadcrumb($breadcrumbs, $ancestorResource->getIndexUrl($parameters), $ancestorResource->getBreadcrumb());
            $breadcrumbs = $this->appendBreadcrumb(
                $breadcrumbs,
                $this->getRecordBreadcrumbUrl($ancestorResource, $parameters, $ancestorRecord),
                $ancestorResource->hasRecordTitle() ? $ancestorResource->getRecordTitle($ancestorRecord) : $ancestorResource->getTitleCaseRecordLabel(),
            );

            $parameters[$link['parameter']] = $ancestorResource->getRecordRouteKey($ancestorRecord);
        }

        $resource = $this->getResourceInstance();

        return $this->appendBreadcrumb($breadcrumbs, $resource->getIndexUrl($parameters), $resource->getBreadcrumb());
    }

    /**
     * A string key is the crumb's URL and renders as a link; an int key renders
     * as plain text, which is what a URL the trail already spends becomes.
     *
     * @internal
     *
     * @param array<int|string, string|Markup|TranslatableInterface> $breadcrumbs
     *
     * @return array<int|string, string|Markup|TranslatableInterface>
     */
    protected function appendBreadcrumb(array $breadcrumbs, ?string $url, string|Markup|TranslatableInterface $label): array
    {
        if ($url === null || array_key_exists($url, $breadcrumbs)) {
            $breadcrumbs[] = $label;

            return $breadcrumbs;
        }

        $breadcrumbs[$url] = $label;

        return $breadcrumbs;
    }

    /**
     * Where a record crumb points: the resource's view page when the user may view the record, else its edit page when
     * they may edit it, else nowhere. The URL takes the route key where the page holds one, else the record.
     *
     * @internal
     *
     * @param array<string, string> $parameters the ancestor keys above the record
     */
    protected function getRecordBreadcrumbUrl(Resource $resource, array $parameters, object $record, ?string $key = null): ?string
    {
        $parameters['record'] = $key ?? $record;

        return match (true) {
            $resource->hasPage('view') && $resource->canView($record) => $resource->getUrl('view', $parameters),
            $resource->hasPage('edit') && $resource->canEdit($record) => $resource->getUrl('edit', $parameters),
            default => null,
        };
    }

    /**
     * A URL of this page's own resource, the record filled in from the page when
     * it carries one and the parent keys threaded as every other URL arm does.
     *
     * @param array<string, mixed> $parameters
     */
    public function getResourceUrl(?string $name = null, array $parameters = [], bool $isAbsolute = true, Panel|string|null $panel = null, bool $shouldGuessMissingParameters = true): string
    {
        if (filled($name) && $name !== 'index' && method_exists($this, 'getRecordKey')) {
            $parameters['record'] ??= $this->getRecordKey();
        }

        return $this->getResourceInstance()->getUrl($name, [...$this->parentRecords, ...$parameters], $isAbsolute, $panel, $shouldGuessMissingParameters);
    }

    public function getDefaultActionRecordClass(Action $action): ?string
    {
        return $this->getResourceInstance()->getRecordClass();
    }

    public function getDefaultActionRecordLabel(Action $action): ?string
    {
        return $this->getResourceInstance()->getRecordLabel();
    }

    public function getDefaultActionUrl(Action $action): ?string
    {
        $resource = $this->getResourceInstance();
        $recordClass = $action->getRecordClass();
        $ownsRecordClass = $recordClass === null || $recordClass === $resource->getRecordClass();

        if ($action instanceof CreateAction && $resource->hasPage('create') && $ownsRecordClass) {
            return $resource->getUrl('create', [...$this->parentRecords]);
        }

        if ($action instanceof EditAction && $resource->hasPage('edit') && ! $this instanceof EditRecord && $ownsRecordClass && $action->getRecord() !== null) {
            return $resource->getUrl('edit', [...$this->parentRecords, 'record' => $action->getRecord()]);
        }

        if ($action instanceof ViewAction && $resource->hasPage('view') && $ownsRecordClass && $action->getRecord() !== null) {
            return $resource->getUrl('view', [...$this->parentRecords, 'record' => $action->getRecord()]);
        }

        return null;
    }

    /**
     * A record created on a nested page joins the parent it was created under —
     * the relationship a `CreateAction`'s own write flushes it through.
     */
    public function getDefaultActionRelationship(Action $action): ?Relationship
    {
        $parentRecord = $this->getParentRecord();

        if (! $action instanceof CreateAction || $parentRecord === null) {
            return null;
        }

        return new Relationship($parentRecord, $this->getResourceInstance()->getParentRelationshipName());
    }

    /**
     * The resource's answer for each prebuilt action, on the record the action holds, else on the record class: `create`
     * for a create, asked of another record class under this resource's switches where the action names one; `view`,
     * `update`, `delete` and `replicate` for the record actions; `deleteAny` for the bulk delete.
     *
     * @throws LogicException when no voter answers under the panel's `strictAuthorization()`, or a kernel without
     *                        SecurityBundle cannot answer `strictAuthorization()` or `checkPolicyExistence(false)`
     */
    public function getDefaultActionAuthorizationResponse(Action $action): ?AccessDecision
    {
        $resource = $this->getResourceInstance();

        return match (true) {
            $action instanceof CreateAction => $this->getResourceCreateActionAuthorizationResponse($resource, $action),
            $action instanceof DeleteAction => $this->getResourceRecordActionAuthorizationResponse($resource, $action, 'delete', $resource->getDeleteAuthorizationResponse(...)),
            $action instanceof EditAction => $this->getResourceRecordActionAuthorizationResponse($resource, $action, 'update', $resource->getEditAuthorizationResponse(...)),
            $action instanceof ReplicateAction => $this->getResourceRecordActionAuthorizationResponse($resource, $action, 'replicate', $resource->getReplicateAuthorizationResponse(...)),
            $action instanceof ViewAction => $this->getResourceRecordActionAuthorizationResponse($resource, $action, 'view', $resource->getViewAuthorizationResponse(...)),
            $action instanceof DeleteBulkAction => $resource->getDeleteAnyAuthorizationResponse(),
            default => null,
        };
    }

    /**
     * The resource's answer for each record a bulk delete that authorizes its records one by one acts on: `delete`.
     */
    public function getDefaultActionIndividualRecordAuthorizationResponseResolver(Action $action): ?Closure
    {
        return ($action instanceof DeleteBulkAction) ? $this->getResourceInstance()->getDeleteAuthorizationResponse(...) : null;
    }

    /**
     * The page static still wins on a resource page; the resource is what
     * answers underneath it, rather than the panel directly.
     */
    public function getSubNavigationPosition(): SubNavigationPosition
    {
        return static::$subNavigationPosition ?? $this->getResourceInstance()->getSubNavigationPosition();
    }

    /**
     * The band item for a sibling page of a resource: its own resource mints the
     * URL, keyed by the registration the page is mounted under and pathed like
     * every other navigation item panels emit. A page the resource registers
     * nowhere contributes nothing — Filament's `hasPage()` gates skip it just as
     * silently.
     *
     * @param class-string<BasePage> $pageClass
     * @param array<string, mixed>   $parameters
     *
     * @return array<NavigationItem>
     */
    protected function generateResourcePageNavigationItems(string $pageClass, array $parameters): array
    {
        if (! is_subclass_of($pageClass, self::class)) {
            return [];
        }

        $resource = $this->getResourceRegistry()->get($pageClass::getResource());
        $pageKey = null;

        foreach ($resource->getPages() as $key => $registration) {
            if ($registration->page === $pageClass) {
                $pageKey = (string) $key;

                break;
            }
        }

        if ($pageKey === null) {
            return [];
        }

        return [
            NavigationItem::make($pageClass::getNavigationLabel())
                ->key($pageClass)
                ->group($pageClass::getNavigationGroup())
                ->parentItem($pageClass::getNavigationParentItem())
                ->icon($pageClass::getNavigationIcon())
                ->activeIcon($pageClass::getActiveNavigationIcon())
                ->sort($pageClass::getNavigationSort())
                ->badge($pageClass::getNavigationBadge(), color: $pageClass::getNavigationBadgeColor())
                ->url($resource->getUrl($pageKey, $parameters, isAbsolute: false, shouldGuessMissingParameters: true))
                ->activeWhen(fn(): bool => $pageClass === $this->getRegisteredClass()),
        ];
    }

    /**
     * Whether the signed-in user may open this page with these parameters: under a `record` object, the resource's
     * ladder on it, and on the page its resource registers under `view`, its `getViewAuthorizationResponse()` too; under a
     * `record` that is no object, never. `record` holds the record object where the band links the mounted page's own
     * record, and otherwise what `getSubNavigationParameters()` answers, which may be a route key. The band asks an
     * unmounted instance, so an override reads its record from the parameters, never `getRecord()`.
     *
     * @param array<string, mixed> $parameters
     *
     * @throws LogicException when the page was built outside the container, no voter answers under the panel's
     *                        `strictAuthorization()`, or a kernel without SecurityBundle cannot answer
     *                        `strictAuthorization()` or `checkPolicyExistence(false)`
     */
    public function canAccess(array $parameters = []): bool
    {
        if (! array_key_exists('record', $parameters)) {
            return true;
        }

        $record = $parameters['record'];

        if (! is_object($record)) {
            return false;
        }

        $resource = $this->getResourceInstance();

        if (! $resource->getRecordAccessResponse($record)->isGranted) {
            return false;
        }

        $viewPage = $resource->getPages()['view'] ?? null;

        // Security: the `view` response, as Filament's `authorizeView()` asks it, never `canView()`, so a `canView()`
        // override that allows lifts no voter's denial.
        return ($viewPage?->page !== $this->getRegisteredClass()) || $resource->getViewAuthorizationResponse($record)->isGranted;
    }

    /**
     * The page's own refusal, asked after its resource, its parents and its gate, on its load and on every live request.
     *
     * @throws AccessDeniedHttpException when the page refuses the signed-in user
     * @throws AccessDeniedException     when an override refuses through security-core's own exception
     */
    protected function authorizeAccess(): void {}

    /**
     * The parents' and the record's 404s, then the resource, the parents, the page's own gate and its hook.
     *
     * @internal
     *
     * @throws NotFoundHttpException when a parent or the record names no row
     * @throws AccessDeniedHttpException when the page refuses the signed-in user
     */
    protected function authorizePageAccess(): void
    {
        $this->getResolvedParentRecords();
        $parameters = $this->getCanAccessParameters();

        $this->authorizeResourceAccess();
        $this->authorizeParentRecordAccess();

        if (! $this->canAccess($parameters)) {
            throw AccessDecisions::denial(subject: $parameters['record'] ?? null);
        }

        $this->authorizeAccess();
    }

    /**
     * @internal
     *
     * @return list<string>
     */
    protected function getAccessCheckedProps(): array
    {
        return [...parent::getAccessCheckedProps(), 'parentRecords'];
    }

    /**
     * What the check hands the page's own gate.
     *
     * @internal
     *
     * @return array<string, mixed>
     */
    protected function getCanAccessParameters(): array
    {
        return [];
    }

    /**
     * A create of the resource's own record class asks its `create`, through a `canCreate()` override; one of another
     * record class asks `create` on that class under this resource's switches and default.
     */
    private function getResourceCreateActionAuthorizationResponse(Resource $resource, CreateAction $action): AccessDecision
    {
        $recordClass = $action->getRecordClass();

        return (($recordClass === null) || ($recordClass === $resource->getRecordClass()))
            ? $resource->getCreateAuthorizationResponse()
            : $resource->getSubjectAuthorizationResponse('create', $recordClass);
    }

    /**
     * @param Closure(object): AccessDecision $onRecord the ability asked of the record the action holds
     */
    private function getResourceRecordActionAuthorizationResponse(Resource $resource, Action $action, string $ability, Closure $onRecord): AccessDecision
    {
        $record = $action->getRecord();

        return is_object($record) ? $onRecord($record) : $resource->getAuthorizationResponse($ability);
    }
}
