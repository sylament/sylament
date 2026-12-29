---
description: 'The base every resource page extends: the resource hop, route registration, breadcrumb trail and host action defaults it adds to the panel page.'
ports:
  - vendor/filament/filament/src/Resources/Pages/Page.php
  - vendor/filament/filament/src/Resources/Pages/Concerns/CanAuthorizeResourceAccess.php
owns:
  - packages/panels/src/Resources/Pages/Page.php
  - packages/panels/src/Resources/Pages/Concerns/CanAuthorizeResourceAccess.php
---
# Resource pages (panels)

`Sylament\Panels\Resources\Pages\Page` extends the panel [`Page`](page.md), as Filament's does, so a resource page keeps the whole page surface — title, heading, template, live-component registration, the actions and schemas hosts — and adds what needs a resource.
It composes [`InteractsWithParentRecord`](nested-resources.md), as Filament's does; the record pages add [`InteractsWithRecord`](interacts-with-record.md) and [`HasRelationManagers`](has-relation-managers.md), and the list page tables' `HasTable`.
`getResourceUrl()` is [custom-pages.md](custom-pages.md#getresourceurl-fills-the-record-and-threads-the-parent-chain)'s row, and the band item seam and `getSubNavigationPosition()` are [has-sub-navigation.md](has-sub-navigation.md)'s.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`$resource` / `getResource()`](../../../packages/panels/src/Resources/Pages/Page.php) | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | done | — | [diverges](#getresourceinstance-is-the-hop-filaments-static-calls-cannot-make) |
| [`getResourceInstance()`](../../../packages/panels/src/Resources/Pages/Page.php) | — | done | — | [diverges](#getresourceinstance-is-the-hop-filaments-static-calls-cannot-make) |
| [`route()`](../../../packages/panels/src/Resources/Pages/Page.php) | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | done | — | [diverges](#route-returns-a-registration-rather-than-registering-a-route) |
| `getRouteName()` / `getUrl()` / `getNavigationUrl()` / `getResourcePageName()` / `getNavigationItems()` / `getNavigationItemActiveRoutePattern()` / `shouldRegisterNavigation($parameters)` | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | todo | — | [detail](#a-resource-page-inherits-page-route-statics-that-answer-for-the-wrong-route) |
| [`$isDiscovered`](../../../packages/panels/src/Resources/Pages/Page.php), `false` | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | done | — | [semantics](discovery.md#an-abstract-class-an-opted-out-class-and-a-simple-page-are-left-out-of-the-list) |
| [`isEmailVerificationRequired()`](../../../packages/panels/src/Resources/Pages/Page.php) | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | done | — | [email-verification.md](email-verification.md#an-unverified-user-is-held-on-a-page-load-and-on-every-live-request-under-its-path) |
| `getEmailVerifiedMiddleware()` | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | skipped | — | [email-verification.md](email-verification.md#the-gate-is-a-request-listener-and-takes-no-middleware-name) |
| `getTenantSubscribedMiddleware()` / `isTenantSubscriptionRequired()` | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | blocked | panel tenancy | — |
| [`$breadcrumb` / `getBreadcrumb()`](../../../packages/panels/src/Resources/Pages/Page.php) | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | done | — | [diverges](#getbreadcrumb-widens-to-stringmarkup) |
| [`getBreadcrumbs()` / `getResourceBreadcrumbs()` / `hasResourceBreadcrumbs()`](../../../packages/panels/src/Resources/Pages/Page.php) — the ancestor trail | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | done | — | [semantics](#the-trail-walks-the-already-resolved-ancestor-chain) · [nested-resources.md](nested-resources.md#a-crumb-whose-url-the-trail-already-spends-renders-unlinked) |
| The navigation-hierarchy and cluster arms of `getResourceBreadcrumbs()`, with `getNavigationBreadcrumbItemKey()` / `getNavigationBreadcrumbItemUrl()` / `getSubNavigationBreadcrumbItemKey()` / `getSubNavigationBreadcrumbItemUrl()` | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | blocked | `Panel::breadcrumbs()`'s navigation-hierarchy flag | [page.md](page.md#the-navigation-hierarchy-breadcrumbs-wait-on-the-panels-breadcrumb-settings) |
| [`canAccess($parameters)`](../../../packages/panels/src/Resources/Pages/Page.php) — the record ladder on a record object, and the `view` response too on the page under `view` | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | done | — | [diverges](#a-resource-pages-canaccess-is-asked-on-an-unmounted-instance-its-record-in-the-parameters) · [resource.md](resource.md#the-record-ladder-asks-view-and-update-on-the-record-others-hang-under) · [diverges](#a-page-under-the-view-key-asks-the-record-ladder-and-also-refuses-a-denied-view) |
| [`CanAuthorizeResourceAccess::authorizeResourceAccess()`](../../../packages/panels/src/Resources/Pages/Concerns/CanAuthorizeResourceAccess.php) and the page's [`authorizeAccess()`](../../../packages/panels/src/Resources/Pages/Page.php) hook, on the load and on every live request | [`Resources/Pages/Concerns/CanAuthorizeResourceAccess.php`](../../../vendor/filament/filament/src/Resources/Pages/Concerns/CanAuthorizeResourceAccess.php) | done | — | [diverges](#a-resource-pages-check-asks-the-404s-the-resource-the-parents-the-gate-and-the-hook-in-one-order) |
| [`getDefaultActionAuthorizationResponse()` / `getDefaultActionIndividualRecordAuthorizationResponseResolver()`](../../../packages/panels/src/Resources/Pages/Page.php) | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | done | — | [diverges](#a-prebuilt-action-holding-no-record-asks-its-record-class-and-a-create-of-another-class-asks-under-the-resources-default) |
| `getModel()` on the page | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | todo | — | [renames.md](../renames.md#the-model-vocabulary-collapses-onto-record) |
| `getModelLabel()` (deprecated) | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | skipped | — | [diverges](#the-deprecated-page-level-getmodellabel-is-not-ported) |
| [`getRenderHookScopes()`](../../../packages/panels/src/Resources/Pages/Page.php) | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | done | — | [custom-pages.md](custom-pages.md#a-page-scopes-its-render-hooks-to-its-class) |
| `afterActionCalled()` — the `RecordCreated` / `RecordSaved` / `RecordUpdated` events | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | todo | — | — |
| [`getDefaultActionRecordClass()` / `getDefaultActionRecordLabel()`](../../../packages/panels/src/Resources/Pages/Page.php) | `getDefaultActionModel()` / `getDefaultActionModelLabel()` | done | — | [semantics](#the-host-defaults-answer-off-the-resource) · [renames.md](../renames.md#the-model-vocabulary-collapses-onto-record) |
| [`getDefaultActionUrl()`](../../../packages/panels/src/Resources/Pages/Page.php) | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | done | — | [semantics](#the-host-defaults-answer-off-the-resource) |
| [`getDefaultActionRelationship()`](../../../packages/panels/src/Resources/Pages/Page.php) — a modal create under the parent | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | done | — | [semantics](#the-host-defaults-answer-off-the-resource) |

## Details

### A resource page inherits page-route statics that answer for the wrong route

`Resources\Pages\Page` extends the panel [`Page`](page.md), so it inherits `getSlug()`, `getRoutePath()`, `getRouteName(Panel)`, `getNavigationItems(Panel)` and the navigation getters, every one of which describes a page mounted **directly on a panel**.
A resource page is not: its path comes from the `PageRegistration` its resource declares and its route name is `getRouteBaseName($panel) . '.' . $key`.
So `ListArticles::getRouteName($panel)` answers `sylament.admin.pages.list-articles`, a route that does not exist, and `getNavigationItems()` would build an item pointing at it.

Filament closes the same inheritance by overriding `getRouteName()` to read `static::getResource()::getRouteBaseName($panel) . '.' . static::getResourcePageName()`, and builds `getUrl()`, `getNavigationUrl()` and `getNavigationItems()` on it, with `getResourcePageName()` the reverse lookup of the page's own `getPages()` key.
Here both hops are instance methods on a service, and these are static methods with no `$this` to reach the registry from — the wall [the service decision](resource.md#resource-is-a-service-not-a-static-class-string-registry) puts in front of every resource static.
Fixing it means either turning the statics into instance methods, which changes a Filament API shape, or carrying the page's registration key on the instance; it waits for the task that needs a resource page to name its own route.
The sub-navigation band, which needs a sibling resource page's URL, [routes around it](has-sub-navigation.md#a-resource-page-item-is-built-by-the-band-because-a-page-cannot-name-its-own-route) by scanning the sibling's resource `getPages()` from a page instance, and builds the item Filament's `getNavigationItems()` would, keyed by the page's class and nested by its `$navigationParentItem`.

Nothing in the framework calls those statics on a resource page: `Panel::getNavigation()` loops over `pages()`, which lists panel pages only, and the route loader takes a resource page's path from the registration.
The wrong answers are reachable only by a user who calls them directly, or who also lists a resource page in `pages()`, which mounts it a second time under the panel's page family (`/admin/list-articles` beside `/admin/articles`, two names, no collision for the [duplicate guard](routing.md) to catch) — the one arrangement in which the inherited statics answer truthfully.

## Semantics

### The host defaults answer off the resource

`getDefaultActionRecordClass()` and `getDefaultActionRecordLabel()` answer the last hop of actions' [record chain](../actions/action.md#the-record-chain-reaches-the-schema-the-component-and-the-host) with the resource's record class and singular label, so a prebuilt record action on a resource page knows what it acts on and a `DeleteAction`'s "Delete article" heading needs nothing declared on the action.
The contract types the class hook `?string`, but a resource page never answers null: `Resource::getRecordClass()` [throws for a resource that declares none](resource.md#the-record-class-is-declared-never-derived-from-an-application-namespace).

`getDefaultActionUrl()` links a `CreateAction` at the `create` page, an `EditAction` at the `edit` page and a `ViewAction` at the `view` page, each only when the resource registers that page, and answers null for every other action, which is what keeps a `DeleteAction` mounting its confirmation ([why the hook must discriminate](../actions/interacts-with-actions.md#a-host-answering-the-url-hook-must-discriminate-by-action)).
Each arm also requires that the action's record class is null or the resource's own — Filament's `blank($actionModel) || $actionModel === …::getModel()` — so `CreateAction::make()->recordClass(Comment::class)` on an articles page mounts its modal instead.
Since `Action::getRecordClass()` walks down to `getDefaultActionRecordClass()`, the two sides agree unless the action was told otherwise, and the null half is reachable only through a subclass overriding that hook with null.
The `edit` arm skips an `EditRecord`, which would link the page at itself; the `view` arm carries no `ViewRecord` twin of that guard, where Filament's does, because there is no view page class to name.
The two record arms also require the action to carry a record, where Filament's do not, because a URL for a record the action does not carry would be generated with a null parameter.
Every arm spreads the page's `parentRecords` into the URL, so a nested page links within its own chain.
These hooks sit in the class body rather than in a trait, because [a trait outranks an inherited method](page.md#the-actions-host-sits-on-the-base-because-a-trait-outranks-an-inherited-method).

`getDefaultActionRelationship()` answers a `CreateAction` on a page holding a parent record with a schemas `Relationship` over the parent and the resource's [derived relationship name](nested-resources.md#the-relationship-name-is-read-off-doctrines-mapping-never-inflected), so a modal create on a nested page joins the parent as the routed create page does; every other action gets null.

### The trail walks the already-resolved ancestor chain

`getBreadcrumbs()` is `[...getResourceBreadcrumbs(), $this->getBreadcrumb()]`, and `getResourceBreadcrumbs()` walks the page's [resolved ancestor chain](nested-resources.md#the-chain-is-resolved-once-per-request-and-each-step-is-scoped-to-the-one-above-it) root-first, contributing each ancestor's own listing and then the record itself, and ends with this resource's listing, so it costs no query beyond the resolution the page does anyway.
Filament walks the other way, from the parent record up through each inverse relationship.
A listing crumb reads [`Resource::getBreadcrumb()`](nested-resources.md) and its URL is that resource's `getIndexUrl()`; a record crumb reads the record title, or the title-case label when the resource names no title attribute, and links to that resource's `view` page when its `canView()` allows the record, else its `edit` page when its `canEdit()` does, else nothing, Filament's ladder, through `getRecordBreadcrumbUrl()`.
The page's own record crumb hands both questions the record the page's check has already resolved, and keeps minting its URL from the route key the page holds.
The crumb asks Filament's `canView()` and `canEdit()`, not [the record ladder](resource.md#the-record-ladder-asks-view-and-update-on-the-record-others-hang-under) a record page asks, so where a voter abstains on `view` and denies `update` the crumb still links a `view` page whose own gate then refuses the user, as Filament's would link a page its policy refuses.
Each linked record crumb asks up to two questions of the voters on every render, as Filament's does.
A record page inserts its own record crumb through [`InteractsWithRecord`](interacts-with-record.md), so a plain resource page trails `Articles → Create`, a titled record page `Articles → Alpha → Edit`, and a nested one the whole chain, `Articles → Genesis → Sections → In the beginning → Edit`.

## Divergences

### `route()` returns a registration rather than registering a route

The call shape is Filament's — `ListArticles::route('/')` inside a resource's `getPages()` — and everything behind it differs.
Filament's builds a `PageRegistration` around a `Closure(Panel): ?Route` that, when the resource's `registerRoutes()` invokes it, calls Laravel's `Route::get()` facade: the closure **registers** the route as a side effect and hands back the `Route` so the caller can keep mutating it (`$route?->name($name)`, middleware).
Ours returns [`PageRegistration`](resource.md), a `readonly` pair of the page class-string and the path, and nothing happens until [`PanelRouteLoader`](routing.md) reads it.
The path's leading slash is optional: the loader joins the resource prefix and the registration path with exactly one separator, so `'/{record}/edit'` and `'{record}/edit'` mount identically and both `'/'` and `''` collapse onto the resource root.

A Symfony route loader must **return** a `RouteCollection`; there is no ambient router to push into mid-call, and a value that mutated global state during `getPages()` would be unreachable to the loader anyway.
So the name, which Filament applies after the fact from the `getPages()` key, is composed by the loader from `getRouteBaseName()` plus that key, and the middleware Filament's closure attaches has no counterpart: route middleware is a Laravel concept, and its Symfony equivalents, firewall and access control, belong to authorization.
A registration cannot express a per-page route option Filament would set on the returned `Route`; when one is needed, it belongs on `PageRegistration` as data the loader reads, not as a closure that reaches the collection.

### `getResourceInstance()` is the hop Filament's static calls cannot make

Filament reaches the resource with `static::getResource()::getModel()` and its siblings, a static call on a class-string, throughout `Resources/Pages/`, and a service-backed resource cannot be reached that way.
`getResourceInstance(): Resource` resolves `static::getResource()` through the [`ResourceRegistry`](resource.md) an `#[Required] setResourceRegistry()` setter injects, and throws a `LogicException` naming container registration when the setter never fired, the fail-fast shape [a `new`-built resource](resource.md#a-new-built-resource-fails-fast-rather-than-degrading) has.
The name follows schemas' `getRecordInstance()` (class-string in, instance out) rather than inventing a third convention.
`getResource()` keeps Filament's name and return type, so a migrating user's `static::getResource()` still answers the class-string, and `protected static string $resource` stays uninitialized by default, so a page that forgets it fails on the first read rather than resolving something plausible.

### `getBreadcrumb()` widens to `string|Markup`

`getBreadcrumb()` is Filament's default, `static::$breadcrumb ?? $this->getTitle()`, typed `string|Markup` where Filament types it `?string`.
`getTitle()` returns `string|Markup`, so Filament's own default can hand an `Htmlable` title into a `?string` return, which survives there only because its code is not under `strict_types`, and which would stringify the markup and let the template escape it, breaking the `Htmlable` → `Markup` escaping contract.
The list, create and edit pages narrow it to `string` and answer `List`, `Create` and `Edit` — v5's `list-records.breadcrumb`, `create-record.breadcrumb` and `edit-record.breadcrumb` lang values, read from [the `sylament-panels` catalogue](create-record.md#the-pages-texts-are-read-from-the-sylament-panels-catalogue-under-filaments-key-paths) like the notification titles.
The trail those crumbs sit in takes [messages as values](page.md#a-breadcrumb-may-be-a-message-which-the-page-partial-translates), which the page partial translates.

### The deprecated page-level `getModelLabel()` is not ported

Filament's `Resources\Pages\Page::getModelLabel()` is `@deprecated` in favor of overriding the resource's `getModelLabel()`, which is [`Resource::getRecordLabel()`](resource.md#the-deprecated-label-pair-is-not-ported) here.
So `getDefaultActionRecordLabel()` answers the resource's label directly, without Filament's `$this->getModelLabel() ??` arm in front of it.

### A resource page's `canAccess()` is asked on an unmounted instance, its record in the parameters

Filament's `Resources\Pages\Page::canAccess(array $parameters = [])` is a static that answers the page's own `canAccess()`, `true` whatever the record, and the band calls it on each sibling page's class with the parameters `getSubNavigationParameters()` answers, the record among them.
Ours is an instance method ([the instance gates](page.md#a-pages-and-a-relation-managers-gate-is-an-instance-method-asked-on-an-unmounted-instance-from-the-panels-locators)), and the base answers the resource's [record ladder](resource.md#the-record-ladder-asks-view-and-update-on-the-record-others-hang-under) on a `record` object, `false` for a `record` that is no object, and `true` without one, so a custom record page refuses a record the user may neither view nor update, on its own check and in the band, with nothing declared.
On the page its resource registers under `view` it asks the resource's `getViewAuthorizationResponse()` as well ([diverges](#a-page-under-the-view-key-asks-the-record-ladder-and-also-refuses-a-denied-view)).
The band asks it on an unmounted instance of each sibling page, with the parameters the mounted page answers and, on a record page, that page's own record object under `record` where those parameters carry its route key, which the band's URLs keep ([interacts-with-record.md](interacts-with-record.md#the-sub-navigation-parameters-carry-keys-and-the-parent-chain)).
So an override reads its record from `$parameters['record']`, never `$this->getRecord()`, which an unmounted instance cannot resolve.
A `getSubNavigationParameters()` override that names another record's key under `record` hands the gate that key as it answers it, as Filament hands the gate whatever the hook answers, so the gate never judges a link to one record on another, and the base refuses it, hiding the link, since a key is no record the ladder can ask about and the band resolves none.

### A page under the `view` key asks the record ladder and also refuses a denied `view`

Filament's `ViewRecord` refuses its record through `authorizeAccess()`, which asks `authorizeView()`, and drops its band item through `shouldRegisterNavigation($parameters)`, which asks `canView()`, so it asks `view` alone of the record.
The port has no `ViewRecord`, and the base `canAccess($parameters)` answers for whichever page the resource's `getPages()` registers under `view`, a decorator answering for the class it decorates: it asks the [record ladder](resource.md#the-record-ladder-asks-view-and-update-on-the-record-others-hang-under), as on every record page, and then the resource's `getViewAuthorizationResponse()`, the response Filament's `authorizeView()` asks.
So a denial of `view`, by a voter or by a deny-only `canView()` override, refuses the page and hides its band item even where a granted `update` passes the ladder, as Filament's page refuses it.
A `canView()` override that allows the record lifts no voter's denial there, since the response asks an override only after a granted answer ([semantics](resource.md#a-resource-allows-an-ability-no-voter-has-an-opinion-on-unless-it-asks-to-be-answered)), so where one allows a record a voter denies `view`, the band hides the item Filament's `canView()` would show.
The ladder makes it stricter than Filament's in one arm: a user whose `view` no voter answers and whose `update` a voter denies is refused, where Filament's page opens on the default allowance.
The response has none of the ladder's exemption from strict's throw, so under `strictAuthorization()` the page throws for a user whose `update` a voter grants and whose `view` no voter answers, as Filament's `authorizeView()` does, and under `checkPolicyExistence(false)` it refuses that user.
Once the ladder passes, the page's check and its band item each ask `view` a second time.
The crumbs and global search ask `canView()` alone before they link the page, as Filament's do, so they still link a page the ladder refuses, and a page whose response a voter denies where a `canView()` override allows the record ([semantics](#the-trail-walks-the-already-resolved-ancestor-chain)).

### A resource page's check asks the 404s, the resource, the parents, the gate and the hook, in one order

Filament spreads a resource page's refusals over Livewire's hooks: the parent chain resolves and asks each ancestor resource's `canAccess()` as the page boots on its load and as it hydrates on a live request, each page's `authorizeAccess()` runs inside its own `mount()` and `hydrate()`, and `CanAuthorizeResourceAccess` and `CanAuthorizeAccess` ask the resource's and the page's gates in their trait hooks after them.
Here the page runs [one check](custom-pages.md#a-page-asks-its-gate-on-its-load-and-on-every-live-request-before-any-onupdated-hook), in a fixed order: it resolves the parent chain and the record, so a key naming no row answers 404 before any refusal, then asks `authorizeResourceAccess()` (the resource's `canAccess()`), `authorizeParentRecordAccess()` (each ancestor's `canAccess()` and [ladder](nested-resources.md#each-ancestor-passes-its-resources-canaccess-and-the-record-ladder)), the page's own `canAccess()`, on a record page with its record, and last the page's `authorizeAccess()` hook, which the base declares empty for a page to fill, where Filament declares it on each page that has one.
`CanAuthorizeResourceAccess` therefore carries `authorizeResourceAccess()` alone, an instance method where Filament's is a static, and no hooks of its own.
On the load the edit and create pages run the whole check inside their `mount()`, through `authorizeAccessOnce()`, once the record and parent keys are set and before `fillForm()`, so a refused user's load runs no fill hook and no `mutateFormDataBeforeFill()`, and the `#[PostMount]` run finds the check passed and does nothing.
Filament's edit and create pages call only `authorizeAccess()` there and ask the resource's and the page's gates after `mount()`, in their trait hooks, so its fill runs for a user only those gates refuse.
Every other resource page runs the check at `#[PostMount]`, after its `mount()`, as does an edit or create page whose `mount()` override calls neither the parent's nor `authorizeAccessOnce()`.
UX assigns the mount data that `mount()` takes no parameter for, and seeds a prop mapped to the query string, only after `mount()` returns, so on these two pages a gate or an `authorizeAccess()` override that reads such a prop of the page's own reads its default on the load.
Each refusal throws [the firewall's denial](../support/deny-response.md#a-refusal-wraps-security-cores-accessdeniedexception-and-carries-no-voters-reason).

### A prebuilt action holding no record asks its record class, and a create of another class asks under the resource's default

`getDefaultActionAuthorizationResponse()` maps each prebuilt action to the resource's answer, as Filament's does: a `CreateAction` of the resource's record class asks `getCreateAuthorizationResponse()`, `ViewAction`, `EditAction`, `DeleteAction` and `ReplicateAction` ask `view`, `update`, `delete` and `replicate` on the action's record through the typed `get*AuthorizationResponse()` methods, so a `canView()`, `canEdit()`, `canDelete()` or `canReplicate()` override still denies, `DeleteBulkAction` asks `deleteAny`, and anything else answers `null`, which allows it.
`getDefaultActionIndividualRecordAuthorizationResponseResolver()` hands a bulk delete that authorizes its records one by one the resource's `getDeleteAuthorizationResponse()`.
Two arms differ.
A record action holding no record, a header action on a list page or one whose `record()` closure waits for its arguments, asks its ability of the record class through `getAuthorizationResponse()`, where Filament's would hand a `null` to a method that takes a record.
A `CreateAction` of another record class asks `create` on that class under this resource's own switches and its panel's strictness, where Filament's asks the gate as it is, `Gate::inspect('create', $model)`, which denies where no policy answers, so a create no voter answers stays offered, as the [abstain default](resource.md#a-resource-allows-an-ability-no-voter-has-an-opinion-on-unless-it-asks-to-be-answered) promises; the relationship table's [create arm](interacts-with-relationship-table.md#a-create-action-of-another-record-class-asks-create-under-the-tables-switches) does the same under its own switches.
The force-delete and restore arms wait for their actions, which the port does not ship.
