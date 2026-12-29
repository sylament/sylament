---
description: 'The panel page base Pages\Page: title, heading, navigation statics, routes, breadcrumbs and its registration as a live component.'
ports:
  - vendor/filament/filament/src/Pages/Page.php
  - vendor/filament/filament/src/Pages/BasePage.php
  - vendor/filament/filament/src/Pages/Concerns/HasRoutes.php
  - vendor/filament/filament/src/Panel/Concerns/HasComponents.php
  - vendor/filament/support/src/Concerns/CanCallHooks.php
  - vendor/filament/filament/src/Livewire/ValidatePanelOrigin.php
owns:
  - packages/panels/src/Concerns/BelongsToPanel.php
  - packages/panels/src/Concerns/RefusesUndeclaredStatics.php
  - packages/panels/src/DependencyInjection/Compiler/LiveComponentDecorators.php
  - packages/panels/src/DependencyInjection/Compiler/PageComponentPass.php
  - packages/panels/src/DependencyInjection/PageResolver.php
  - packages/panels/src/Pages/Page.php
---
# Page (panels)

[`Pages\Page`](../../../packages/panels/src/Pages/Page.php) is the base every panel page extends; the members a user writes a page against (the actions and schemas hosts, `content()`, the partial's blocks, the layout and width seams) are in [custom-pages.md](custom-pages.md), and the sub-navigation band it composes is in [has-sub-navigation.md](has-sub-navigation.md).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`$title` / `getTitle()`](../../../packages/panels/src/Pages/Page.php) | [`BasePage.php`](../../../vendor/filament/filament/src/Pages/BasePage.php) | done | — | [diverges](#a-static-getter-returns-a-message-and-the-item-that-reads-it-translates-it) · [translations.md](../translations.md#symfonys-kebab-and-title-differ-from-laravels-on-acronyms-a-leading-separator-and-hyphens) |
| [`$heading` / `$subheading` / `getHeading()` / `getSubheading()`](../../../packages/panels/src/Pages/Page.php) | [`BasePage.php`](../../../vendor/filament/filament/src/Pages/BasePage.php) | done | — | [diverges](#a-static-getter-returns-a-message-and-the-item-that-reads-it-translates-it) |
| [`$navigationIcon` / `$activeNavigationIcon` / `$navigationLabel` / `$navigationSort`](../../../packages/panels/src/Pages/Page.php) and their static getters, `getNavigationBadge()` / `getNavigationBadgeColor()` | [`Page.php`](../../../vendor/filament/filament/src/Pages/Page.php) | done | — | [diverges](#a-static-getter-returns-a-message-and-the-item-that-reads-it-translates-it) · [translations.md](../translations.md#symfonys-kebab-and-title-differ-from-laravels-on-acronyms-a-leading-separator-and-hyphens) |
| [`$navigationGroup` / `getNavigationGroup()`](../../../packages/panels/src/Pages/Page.php) | [`Page.php`](../../../vendor/filament/filament/src/Pages/Page.php) | done | — | [diverges](#a-static-getter-returns-a-message-and-the-item-that-reads-it-translates-it) · [panel-navigation.md](panel-navigation.md#getnavigation-merges-every-source-before-it-sorts-and-buckets) |
| [`$shouldRegisterNavigation` / `shouldRegisterNavigation()`](../../../packages/panels/src/Pages/Page.php) | [`Page.php`](../../../vendor/filament/filament/src/Pages/Page.php) | done | — | [semantics](#a-page-that-opts-out-of-navigation-is-absent-from-the-sidebar-and-the-band-alike) |
| [`getNavigationItems(Panel $panel)`](../../../packages/panels/src/Pages/Page.php) | [`Page.php`](../../../vendor/filament/filament/src/Pages/Page.php) | done | — | [diverges](#getnavigationitems-takes-the-panel-rather-than-reaching-a-facade) |
| [`$slug` / `getSlug()` / `getRoutePath()`](../../../packages/panels/src/Pages/Page.php) | [`Pages/Concerns/HasRoutes.php`](../../../vendor/filament/filament/src/Pages/Concerns/HasRoutes.php) | done | — | [diverges](#getnavigationitems-takes-the-panel-rather-than-reaching-a-facade) |
| [`getRouteName(Panel $panel)`](../../../packages/panels/src/Pages/Page.php) | [`Page.php`](../../../vendor/filament/filament/src/Pages/Page.php) | done | — | [diverges](#getnavigationitems-takes-the-panel-rather-than-reaching-a-facade) · [routing.md](routing.md#a-panel-on-two-or-more-domains-mounts-one-route-set-per-domain-named-after-it) |
| [`getComponentName()` / `$template` / `getTemplate()`](../../../packages/panels/src/Pages/Page.php), with `DefaultActionTrait` | no counterpart — Livewire names a component itself | done | — | — |
| [`DependencyInjection\Compiler\PageComponentPass`](../../../packages/panels/src/DependencyInjection/Compiler/PageComponentPass.php) | [`Panel/Concerns/HasComponents.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasComponents.php) (`registerLivewireComponents()` / `queueLivewireComponentForRegistration()`) | done | — | [diverges](#pages-register-as-live-components-through-a-compiler-pass-over-a-per-class-attribute) · [semantics](discovery.md#discovery-filters-the-classes-the-container-tags-from-a-list-built-at-compile-time) · [semantics](#a-decorated-page-swaps-the-behavior-and-keeps-the-originals-name-route-and-props) · [live-route.md](live-route.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules) |
| [`DependencyInjection\PageResolver`](../../../packages/panels/src/DependencyInjection/PageResolver.php): the unmounted page whose gate is asked by navigation, the band and a relation manager's access check | no counterpart: Filament calls the static `canAccess()` on the page's class | done | — | [diverges](#a-pages-and-a-relation-managers-gate-is-an-instance-method-asked-on-an-unmounted-instance-from-the-panels-locators) |
| [`getBreadcrumbs()`](../../../packages/panels/src/Pages/Page.php) | [`Page.php`](../../../vendor/filament/filament/src/Pages/Page.php) | done | — | [breadcrumbs.md](../support/breadcrumbs.md) · [diverges](#a-breadcrumb-may-be-a-message-which-the-page-partial-translates) · [diverges](../support/helpers.md#a-pages-breadcrumbs-and-iconmanagerregister-take-no-template) |
| [`Concerns\BelongsToPanel`](../../../packages/panels/src/Concerns/BelongsToPanel.php): `$panelId`, `getPanelId()` and `hydratePanelId()`, on the page, [`RelationManager`](relation-manager.md), [`GlobalSearch`](global-search.md), [`SimpleUserMenu`](simple-page.md) and the live [sidebar and topbar](layout-templates.md#the-topbar-and-the-sidebar-are-live-on-a-page-of-the-panel-serving-them) (`SylamentPanels:LiveSidebar` / `LiveTopbar`) | `SetUpPanel` as Livewire persistent middleware, bound by [`Livewire/ValidatePanelOrigin.php`](../../../vendor/filament/filament/src/Livewire/ValidatePanelOrigin.php) | done | — | [semantics](#the-panel-prop-names-and-boots-the-panel-while-it-hydrates) · [diverges](resource.md#url-generation-inside-a-live-action-resolves-the-panel-the-page-was-opened-in) · [diverges](#a-live-request-is-refused-on-a-host-that-is-none-of-its-panels-domains) |
| [`Concerns\RefusesUndeclaredStatics`](../../../packages/panels/src/Concerns/RefusesUndeclaredStatics.php): `assertDeclaresStatic()`, the guard of the five navigation setters here, [`Resource`](resource.md)'s five and the [alignment setters](form-actions.md) | no counterpart — Filament's setters write whichever class declares the static | done | — | [diverges](#a-navigation-setter-refuses-a-page-that-does-not-declare-its-static) |
| [`callHook()`](../../../packages/panels/src/Pages/Page.php) — the page's own hook method | [`support/Concerns/CanCallHooks.php`](../../../vendor/filament/support/src/Concerns/CanCallHooks.php) | done | — | [semantics](#a-page-lifecycle-hook-is-a-method-name-not-a-registration) |
| The per-trait hook arm (`<hook><TraitBasename>()`) | [`support/Concerns/CanCallHooks.php`](../../../vendor/filament/support/src/Concerns/CanCallHooks.php) | todo | — | [detail](#the-per-trait-hook-arm-is-not-ported) |
| `$breadcrumb` / `getBreadcrumb()` | [`Page.php`](../../../vendor/filament/filament/src/Pages/Page.php) | todo | — | — |
| The navigation-hierarchy breadcrumbs (`getNavigationHierarchyBreadcrumbs()` and its helpers) | [`Page.php`](../../../vendor/filament/filament/src/Pages/Page.php) | todo | — | [detail](#the-navigation-hierarchy-breadcrumbs-wait-on-the-panels-breadcrumb-settings) |
| [`$navigationBadgeTooltip` / `getNavigationBadgeTooltip()`](../../../packages/panels/src/Pages/Page.php) | [`Page.php`](../../../vendor/filament/filament/src/Pages/Page.php) | done | — | [layout-templates.md](layout-templates.md#a-navigation-badge-tooltip-is-the-badges-native-title) |
| [`$navigationParentItem` / `getNavigationParentItem()`](../../../packages/panels/src/Pages/Page.php) and the item `key()` | [`Page.php`](../../../vendor/filament/filament/src/Pages/Page.php) | done | — | [semantics](navigation-item.md#an-item-is-keyed-by-its-label-unless-it-names-a-key-and-a-page-or-resource-item-by-its-class) |
| `getUrl()` / `getNavigationUrl()` / `getNavigationItemActiveRoutePattern()` | [`Page.php`](../../../vendor/filament/filament/src/Pages/Page.php) | todo | — | [detail](#a-page-has-no-url-method-of-its-own) |
| The `BasePage` split | [`BasePage.php`](../../../vendor/filament/filament/src/Pages/BasePage.php) | todo | — | [detail](#the-basepage-split-is-not-ported) |
| [`getExtraHtmlAttributes()`](../../../packages/panels/src/Pages/Page.php) → `<html>` | no counterpart — Filament puts its own classes on `<html>` and offers no getter | done | — | [diverges](#getextrahtmlattributes-sets-the-documents-root-attributes-beside-its-lang) |
| [`getDefaultTestingSchemaName()`](../../../packages/panels/src/Pages/Page.php) | [`Page.php`](../../../vendor/filament/filament/src/Pages/Page.php) | done | — | [semantics](#a-page-tests-its-form-schema-by-default-else-its-content-whatever-it-declares) |
| [The static setters `navigationGroup()` / `navigationParentItem()` / `navigationIcon()` / `navigationLabel()` / `navigationSort()`](../../../packages/panels/src/Pages/Page.php) | [`Page.php`](../../../vendor/filament/filament/src/Pages/Page.php) | done | — | [diverges](#a-navigation-setter-refuses-a-page-that-does-not-declare-its-static) · [panel-navigation.md](panel-navigation.md#a-page-or-resource-you-do-not-own-is-tweaked-by-its-setters-the-builder-or-a-decorator) |
| [`$isDiscovered` / `isDiscovered()`](../../../packages/panels/src/Pages/Page.php) | [`Page.php`](../../../vendor/filament/filament/src/Pages/Page.php) | done | — | [semantics](discovery.md#an-abstract-class-an-opted-out-class-and-a-simple-page-are-left-out-of-the-list) |
| _rest not audited yet_ | — | — | — | — |

## Details

### The navigation-hierarchy breadcrumbs wait on the panel's breadcrumb settings

Filament's `getBreadcrumbs()` prepends the page's place in the navigation (its group and parent item) when the panel's `hasNavigationHierarchyInBreadcrumbs()` is on, then appends `$breadcrumb` or the title.
The port's `getBreadcrumbs()` returns `[]`, which is what Filament's answers for a page with no `$breadcrumb`, no cluster and the hierarchy setting off, its default.
The hierarchy arm needs the `$hasNavigationHierarchy` flag of `Panel::breadcrumbs()`, which waits as a todo row in panel.md; `breadcrumbs(false)` itself is ported, so a page renders the crumbs it returns unless its panel turns them off ([custom-pages.md](custom-pages.md#a-panel-without-breadcrumbs-renders-none-on-its-pages)).

### A page has no URL method of its own

Filament's `Page::getUrl()` generates the page's route URL for the current panel, and `getNavigationUrl()` and `getNavigationItemActiveRoutePattern()` feed the navigation item from it.
The port's navigation item resolves its URL and active state from `getRouteName($panel)` through closures typed `UrlGeneratorInterface` and `RequestStack`, so nothing on the page generates its URL directly.

### The per-trait hook arm is not ported

After the page's own hook method, Filament's `CanCallHooks::callHook()` walks `class_uses_recursive($this)` and calls `<hook><TraitBasename>()` once for every trait that declares one, so a trait composed into a page can join a lifecycle site without the page forwarding to it.
The port's `callHook()` stops after the page's own method, so a trait that declares such a method is never called.
No trait in the port relies on the arm.

### The `BasePage` split is not ported

Filament separates `BasePage` (the render and lifecycle half) from `Page` (the panel-aware half).
The port has one `Pages\Page`, which [`SimplePage` extends too](simple-page.md#simplepage-extends-page-so-it-is-routable-and-hides-itself-from-navigation).
Every auth page extends one of the two and is routed by its panel, so none needs a page that knows no panel.

## Semantics

### A page tests its form schema by default, else its content, whatever it declares

`getDefaultTestingSchemaName()` answers `form` when the page resolves a `form` schema, and `content` otherwise, as Filament's `Page` does, without reading the page's `schemas()`.
A list page and a related-records page resolve no `form` unless they list it there ([the gate](../schemas/interacts-with-schemas.md#a-client-can-name-only-the-schemas-a-host-shows)).
So a create or edit page tests its form, and a list, related-records or plain page its content.
A page that declares another schema before `form` still tests `form`, as Filament's does.

### A page lifecycle hook is a method name, not a registration

`callHook(string $hook)` is `method_exists($this, $hook)` and then a dynamic call, which is the first half of Filament's `CanCallHooks::callHook()`; the per-trait half is [not ported](#the-per-trait-hook-arm-is-not-ported).
Nothing registers a hook and nothing declares one: a page opts into `beforeSave` by *writing a method called* `beforeSave`, and a page that writes none pays one `method_exists()` per site.

Two consequences are worth stating because the shape hides them.
A **typo is silent** — `beforeSve()` is simply never called, with no error at load or at run, which is the cost Filament accepts for a zero-ceremony extension point and which we accept with it.
And the hooks are not an interface, so nothing on the base declares them; the list of names is the contract, and it lives in [create-record.md](create-record.md) and [edit-record.md](edit-record.md) rather than in code.
The sites and their order are Filament's exactly: `beforeFill` / `afterFill` around a fill, `beforeValidate` / `afterValidate` around the state read, `beforeCreate` / `afterCreate` around the create write, and `beforeSave` / `afterSave` around the save — with `beforeSave` firing *inside* the state read, before the mutator, which [the edit page](edit-record.md) keeps because normalizing it would be a divergence nobody would notice.

### The panel prop names and boots the panel while it hydrates

[`BelongsToPanel`](../../../packages/panels/src/Concerns/BelongsToPanel.php) gives `Pages\Page`, [`RelationManager`](relation-manager.md), [`GlobalSearch`](global-search.md), [`SimpleUserMenu`](simple-page.md) and the live [sidebar and topbar](layout-templates.md#the-topbar-and-the-sidebar-are-live-on-a-page-of-the-panel-serving-them) (`SylamentPanels:LiveSidebar` / `LiveTopbar`) one `#[LiveProp(hydrateWith: 'hydratePanelId')] public ?string $panelId`, because a live request goes to [the live route](live-route.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules), which carries no `_sylament_panel` default.
`hydratePanelId()` writes a non-null id onto the current request as `_sylament_panel`, [refuses a host the panel is not served on](#a-live-request-is-refused-on-a-host-that-is-none-of-its-panels-domains), calls [`CurrentPanel::boot()`](panel.md#the-current-panel-boots-once-per-request-before-the-page-is-built) and returns the id, so every URL the request mints and every component it builds answer for the panel the host was rendered in.
UX calls it once per hydration, for `null` too, after it has verified the props' checksum and before it runs any `onUpdated` hook or `#[PostHydrate]`.
On `Pages\Page` it then reports `panelId` to the page's access check, as the manager's does ([semantics](custom-pages.md#a-page-asks-its-gate-on-its-load-and-on-every-live-request-before-any-onupdated-hook)).
That order is the whole mechanism: tables' `updatedTableSearch()`, `updatedTableFilters()` and `updatedActiveTab()` build the table and its tabs in an `onUpdated` hook and memoize them for the rest of the request, and actions' `afterMountedActionsHydrated()` rebuilds the mounted actions at `#[PostHydrate(priority: 10)]`, minting the URLs inside them.
So a table a search request builds carries the defaults a `bootUsing()` callback registers, and a mounted header action links into the page's own panel, which a case on a non-default panel's list page and one on a custom page pin.
A public `setPanelId()` would not do, because UX's property accessor writes through it twice per hydration and once at mount.
Filament reaches the same point by running `SetUpPanel`, which sets and boots the current panel, as Livewire persistent middleware before the component hydrates.

The id is minted by the getter dehydration reads, `$this->panelId ??= CurrentPanel::get()?->getId()`, during the request that renders the host: a page's GET, and for a relation manager the page request that mounts it.
It is minted there rather than in a mount, because a page's `mount()` signature is the page's own and the base has none; `GlobalSearch` reads the getter at mount and falls back to the default panel, and `SimpleUserMenu` sets the id at mount and throws a `LogicException` where no panel is current.
A `_batch` request hydrates once, on the main request, and runs each action in a sub-request whose attributes UX replaces, so `_sylament_panel` is not on it; `CurrentPanel::get()` falls back to the main request's, so every action of a batch answers for the batch's panel, and the panel booted once, during that hydration.
A live component that composes no `BelongsToPanel`, such as an application's own component inside a panel page, carries the panel in its attributes instead, which [a listener restores on its live requests](panel.md#an-applications-own-live-component-in-a-panel-page-carries-the-panel-through-its-live-requests).
A host built with `new` never ran the `#[Required]` setter that hands it `CurrentPanel` and the request stack, so `getPanelId()` and `hydratePanelId()` throw a `LogicException` saying to register the class, rather than naming and booting no panel.

### A decorated page swaps the behavior and keeps the original's name, route and props

An application replaces a shipped or own page everywhere by decorating its service id, [`#[AsDecorator(decorates: EditPost::class)]`](../support/component.md#asdecorator-replaces-a-component-everywhere) on a subclass, as Filament's `bind()` replaces a page class in Laravel's container.
`PageController` and UX resolve the original's id, which then names the decorator, so the panel's route, the live component name and the props metadata stay the original's while every request runs the decorator's overrides.
[`PageComponentPass`](../../../packages/panels/src/DependencyInjection/Compiler/PageComponentPass.php) and `RelationManagerComponentPass` hand each decorator of a page or relation manager they collect to [`LiveComponentDecorators`](../../../packages/panels/src/DependencyInjection/Compiler/LiveComponentDecorators.php), which does four things.
It makes the decorator non-shared, because a shared one hydrates into one object for every request of a worker and keeps the previous request's state.
It requires the decorator's own bare `#[AsLiveComponent]`, as every concrete page carries one, because UX finds a live parent by reflecting the runtime object's own class and attributes do not inherit, so without it a decorated `EditRecord` re-creates its relation managers on every re-render and loses their sort, page and selection.
It removes the `twig.component` tag that attribute adds to the decorator, so UX keeps one component, under the original's name, and the decorator raises no `twig_component.defaults` compile error.
It refuses a decorator declaring a `#[LiveProp]` the original lacks, because UX reflects the props on the original's class, so the decorator's prop is never dehydrated and a client write to it is dropped without an error; a new `LiveProp` needs a page class of its own registered in the panel.

A decorator of a panel's own page, not a resource page whose URLs its resource mints, must derive the original's slug, and the pass refuses one that does not, naming the slug to declare.
A page's slug derives from its class name unless `$slug` is declared, and the decorated instance reads its own, so without the declaration it would mint URLs under a route the panel never registered.
The title and the component name a decorator derives from its own class also follow the instance: a decorated page without `$title` shows the decorator's humanized class name in its `<title>` and heading while the sidebar keeps the original's label, and `getComponentName()` on the instance names a component nobody registered, which no shipped caller reads, since the controller and the passes call it on a class string.
Filament's `bind()` behaves the same, so a decorator that wants the original's title declares `$title`.
The class the panel or resource lists the page under is not left to the instance: the pass hands each page decorator the class it decorates through `setRegisteredClass()`, and `getRegisteredClass()` answers it, else the page's own class, so a band item naming the page by its listed class [lights on the decorated page](has-sub-navigation.md#the-active-state-is-page-class-identity-not-a-route-match), where `static::class` names the decorator.

### A page that opts out of navigation is absent from the sidebar and the band alike

`shouldRegisterNavigation()` gates both surfaces: the [sub-navigation band](has-sub-navigation.md) filters on it, and `Panel::getNavigation()`'s page loop skips the page, which is the position Filament's `Page::registerNavigationItems()` early-returns from.
Both then ask the page's `canAccess()`, the method's third arm, on an unmounted instance ([diverges](#a-pages-and-a-relation-managers-gate-is-an-instance-method-asked-on-an-unmounted-instance-from-the-panels-locators)), and the sidebar withholds a refused page as it withholds an opted-out one ([panel-navigation.md](panel-navigation.md#a-page-whose-instance-refuses-access-is-withheld-as-an-opted-out-one)).
Its `getCluster()` arm stays unported on the terms the [resource loop](panel-navigation.md#resource-navigation-is-pulled-through-the-registry-not-pushed-by-the-resource) states: it guards an unported subsystem.

### The actions host sits on the base because a trait outranks an inherited method

`Pages\Page` — not `Resources\Pages\Page`, and not `ListRecords`, `CreateRecord` or `EditRecord` — `implements InteractsWithActions` and `use`s `HasActions` (through the ungrouped alias `use HasActions { getAction as private getCachedOrDeclaredAction; }`), while `Resources\Pages\Page` writes `getDefaultActionUrl()` and the rest of the `getDefault*` family in its class body.
That placement is forced, not stylistic.
PHP's precedence is *current class > inserted trait > inherited class*, so a subclass that re-`use`d `HasActions` would insert the trait's `getDefaultActionUrl(): ?string { return null; }` **over** the resource base's override, and every `CreateAction` on that page would render with no href — no error, no warning, just a dead button.
A `ListRecords` with its own `use HasActions` is exactly the arrangement that would swallow the hook, so the trait sits above the resource base, on the plain page base.

That placement is also the closer parity: Filament composes `InteractsWithActions` on `BasePage`, so *every* page is an actions host there too — and here it is what lets a hand-written page declare header actions without extending a resource.
The **same** rule and the same hazard apply one tier down to `HasSchemas`, which sits on the page base too, and there the failure is not a dead button but a 500 on the first dehydrate ([why every leaf had to drop it](custom-pages.md#the-empty-discovery-list-is-mandatory-and-so-is-its-removal-from-every-leaf)).
So the rule for this hierarchy is simply: **a page never re-`use`s a trait its base already carries.**
It reads like tidiness and is not.

## Divergences

### A navigation setter refuses a page that does not declare its static

`navigationGroup()`, `navigationParentItem()`, `navigationIcon()`, `navigationLabel()` and `navigationSort()` take Filament's signatures and assign `static::$…`, which PHP resolves to the nearest class declaring the property.
Filament lets a setter called on a page that does not redeclare the static write `Pages\Page`'s slot, moving every page that shares it; each setter here first calls [`assertDeclaresStatic()`](../../../packages/panels/src/Concerns/RefusesUndeclaredStatics.php), which throws a `LogicException` naming the setter, the declaring class and the static to declare, because a call that moves classes it never named reads as a change to one.
Called on a page that redeclares the static, a setter changes that page alone; called on `Pages\Page`, which declares every one, it is the deliberate base-wide call (`Page::navigationIcon()`), and `Dashboard::navigationSort()` works because `Dashboard` declares `$navigationSort`.
A plugin that wants its pages tweaked one by one redeclares each static an application may set, and an application calls the setters once per boot from a `ConfiguresDefaults` service ([php.md](../../internals/php.md#where-a-default-lives)), never from the request path, because the value outlives the request and every kernel the process boots.
`navigationIcon()` takes no `null`, as Filament's does, so an icon is cleared only by redeclaring the static.
`Resource`'s five setters share the guard ([resource.md](resource.md#a-navigation-setter-is-static-and-writes-the-statics-the-instance-getters-read)), and so do the [form-actions alignment setters](form-actions.md#a-form-actions-alignment-setter-refuses-a-page-that-does-not-declare-the-static).

### A live request is refused on a host that is none of its panel's domains

When a live request's panel prop names a panel with [domains](routing.md#a-panel-on-two-or-more-domains-mounts-one-route-set-per-domain-named-after-it), [`hydratePanelId()`](../../../packages/panels/src/Concerns/BelongsToPanel.php), through `CurrentPanel::restore()`, throws a `NotFoundHttpException` before the panel boots unless the request's host is one of the panel's domains, compared in lower case.
Filament refuses a Livewire update whose origin, the scheme, host and port the component was first rendered on, differs from the request's (Livewire's `PersistentMiddleware`), so it refuses a hop between two domains of one panel, which the domain list here lets through, and it checks a panel on no domain too, which here is refused only [where another panel answers the page's path](live-route.md#a-live-request-runs-only-where-its-own-panel-answers-its-pages-path).
It covers the components composing `BelongsToPanel`, pages, relation managers, global search, the user menu and the live sidebar and topbar, and an application's own live component in a panel page, whose restored panel goes through the same `CurrentPanel::restore()`.
A tester's call in the test process, which runs outside any request, and a page mounted with a `null` `panelId` are not checked; a test sends its live requests on one of the panel's domains as [routing.md](routing.md#a-test-reaches-a-panel-on-domains-through-a-client-given-one-of-them) says.
It is no authorization: the props checksum binds no user, and what guards a page's live requests is [the application's rules on the page's own path](live-route.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules).

### `getExtraHtmlAttributes()` sets the document's root attributes beside its `lang`

`getExtraHtmlAttributes()` is a Sylament-own seam beside Filament's `getExtraBodyAttributes()`: Filament's layout writes its own `lang`, `dir` and classes on `<html>` and offers a page no getter for it.
`PageController` reads it off the un-mounted page and merges it over the `lang` and `dir` [of the locale switcher](routing.md#the-documents-lang-and-dir-follow-the-locale-switcher-and-dir-comes-from-icu-not-a-catalogue-key) into the Document's `htmlAttributes`, so a page's own `lang` or `dir` replaces the shipped one and any other attribute is added, through `sy_attrs()`.
On a panel that forces dark mode, `dark` leads the page's own `class` rather than being replaced by it ([panel.md](panel.md#a-panels-dark-mode-settings-reach-html-the-first-paint-script-and-the-switcher)).

### Pages register as live components through a compiler pass over a per-class attribute

Filament registers a panel's pages as Livewire components imperatively, from `Panel::register()` through `registerLivewireComponents()` and `queueLivewireComponentForRegistration()`.
The Symfony translation is split in two, and both halves are load-bearing: a **bare `#[AsLiveComponent]`** on every concrete page class, and [`PageComponentPass`](../../../packages/panels/src/DependencyInjection/Compiler/PageComponentPass.php) writing the registration over the top of it.

A pass alone is not enough.
UX does not recognize a live component by its container tag — it **reflects for the attribute**: `LiveComponentStack::isLiveComponent()` is `[] !== new \ReflectionClass($classname)->getAttributes(AsLiveComponent::class)` (`vendor/symfony/ux-live-component/src/Util/LiveComponentStack.php`), and that class is `final` with the method `private`, so there is no seam to teach it about a tag.
A tag-only page is therefore not a live *parent*: every live component nested inside it is silently re-created on each re-render, with no error anywhere.
Relation managers are exactly that nesting.
The attribute is also the idiomatic answer (principles §2): the ecosystem ships the marker for "this class is a live component", and tagging without it would be the deviation.

Class attributes do not inherit, and neither does the reflection check, so the attribute cannot be hoisted onto the abstract `Page` base: every concrete page a consumer writes repeats one line.
The pass throws at compile time when a page lacks it, naming the class and the fix, so the missing marker is a container-build error rather than a live child that quietly loses its state.
It throws as well when the attribute carries an argument (`name`, `template`, `method` and the rest), because the pass re-adds the tag from the page's own name and route and `getTemplate()`, so each argument would be dropped without a sound.

What the attribute does *not* do is register the component usefully.
Attribute autoconfiguration (`LiveComponentExtension`'s attribute autoconfiguration) adds `twig.component` carrying `AsLiveComponent::serviceConfig()` with the null and empty entries filtered — a tag with **no `key`** and no template, which would leave `TwigComponentPass` deriving a name from the FQCN against the *application's* `twig_component.defaults` and throwing for a class outside them.
So the pass `clearTag('twig.component')` and re-adds the full eight-key payload (`key`, `live`, `route`, `method`, `url_reference_type`, `expose_public_props`, `attributes_var` and `template_from_method: 'getTemplate'`), plus `controller.service_arguments`, which is harmlessly duplicated.
Its `route` is the live route, `SylamentPanelsBundle::LIVE_ROUTE`, so a page's live requests go to its own path ([live-route.md](live-route.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules)).
The ordering that makes the clear work is Symfony's own: `AttributeAutoconfigurationPass` and `ResolveInstanceofConditionalsPass` run at beforeOptimization **priority 100**, so by the time this pass runs at priority 10 the attribute-derived tag is already materialized, and `TwigComponentPass` at priority 0 sees exactly one tag with an explicit key.
`template_from_method` is the payload the attribute's `new FromMethod('getTemplate')` form produces, and it is the arm that matters: a literal `template:` string is fixed at compile time, where `getTemplate()` lets the base class supply the default and a subclass override `$template`.

Owning the tag rather than accepting the attribute's is what buys the two things an attribute could not do.
Two pages deriving the same component name throw at compile time naming both services, where a duplicate attribute key would silently leave one registration standing (`TwigComponentPass` has no duplicate guard on the explicit-key path).
And the pass builds the class-keyed `ServiceLocator` `PageController` resolves pages through, so the same tag that makes a page renderable makes it reachable.

The pass' shape — *clear the attribute-derived tag, re-add ours, throw without the attribute* — is the contract every live-component pass in this package follows.

What the pass tags is every `Page` service the application registers, not every page a panel lists — `pages()` is read by [`PanelRouteLoader`](routing.md), never by the pass.
So a page class that no panel attaches still becomes a live component on the live route and still becomes a public controller service through `controller.service_arguments`; it has no panel GET route, so the only props handed out for it are those of a page that renders it, whose live requests [fall under that page's path](live-route.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules).
It could not be otherwise: the pass runs at container compile time and a panel is assembled at runtime, by `PanelRegistry` calling each provider's `panel()`, so no `pages()` list exists to filter by when the tags are written.
The one list the pass does write from the classes alone is the [discoverable pages](discovery.md#discovery-filters-the-classes-the-container-tags-from-a-list-built-at-compile-time), which a panel filters by namespace when `discoverPages()` runs.
This is accepted, and it is why **a page's authorization gate runs on the component's mount and live requests, not on the panel routes** ([semantics](custom-pages.md#a-page-asks-its-gate-on-its-load-and-on-every-live-request-before-any-onupdated-hook)).
A check written against the route defaults (`_sylament_panel`, `_sylament_page`) secures exactly the half of the surface the pass did not create, and misses every live request, which carries neither default.

The cost is an authoring-surface addition Filament does not have: one `#[AsLiveComponent]` line per concrete page class, which a consumer coming from Filament has no reason to expect.
It buys the only live-parent recognition UX offers, and the throw means it is never *silently* missing.

### A static getter returns a message, and the item that reads it translates it

`getNavigationLabel()`, `getNavigationGroup()` and `getNavigationBadge()` are static, so no translator can sit on the object that calls them, and each return type widens to take a `TranslatableInterface`: the label is `string|Markup|TranslatableInterface` where Filament's is `string | Htmlable`, the group `string|UnitEnum|TranslatableInterface|null` where Filament's is `string | UnitEnum | null`, the badge `string|TranslatableInterface|null` where Filament's is `?string`, and the badge tooltip `string|Markup|TranslatableInterface|null`.
[`NavigationItem`](navigation-item.md#a-label-a-badge-or-a-group-may-be-a-message-translated-in-its-getter) translates at its own getters, so the sidebar, the band and every other reader still receive strings, and the translation runs before the panel keys items by group.
The static `$title` and `$navigationLabel` and the instance `$heading` and `$subheading` stay `?string`, `$navigationGroup` is Filament's `string|UnitEnum|null` ([i18n.md](../../internals/i18n.md#where-no-translator-sits-on-the-source-the-reader-translates)), and a page supplies a message by overriding the getter; the resource pages' static `$breadcrumb` stays `?string` the same way.
The instance getters (`getTitle()`, `getHeading()`, `getSubheading()` and the resource pages' `getBreadcrumb()`) keep their `string|Markup` or `string` types, because a page holds a translator through `HasTranslator`: the shipped defaults translate in place, and a page override returns text, or translates a message itself with `translateText()`.
[`Dashboard`](dashboard.md#the-dashboard-title-is-read-from-the-catalogue-and-a-title-override-still-wins) is the shipped example of both halves.

### A breadcrumb may be a message, which the page partial translates

A page's breadcrumb array takes messages where its other instance getters take text: `getBreadcrumbs()`, `getResourceBreadcrumbs()` and `appendBreadcrumb()` take `string|Markup|TranslatableInterface` values, and the key stays the crumb's URL or a plain-text position.
Its type is a docblock and an override replaces the getter, so the page partial is the one place a message can become text: it maps every value through `translateText()` before it hands the array to support's [`Breadcrumbs`](../support/breadcrumbs.md), which receives text, and a string or a `Markup` passes through unchanged.
The other instance getters keep their native types, as [the static-getter entry](#a-static-getter-returns-a-message-and-the-item-that-reads-it-translates-it) says.

### `getNavigationItems()` takes the panel rather than reaching a facade

Filament's `Page::getNavigationItems()` is parameterless and reaches the current panel through the `Filament` facade — `getRouteName(?Panel $panel = null)` defaults to `Filament::getCurrentOrDefaultPanel()` when the argument is omitted.
A **static** method cannot reach a service in Symfony, which is the same constraint the [`Resource` carried decision](resource.md#resource-is-a-service-not-a-static-class-string-registry) opens with, so the panel travels as a required argument: `getNavigationItems(Panel $panel)` and `getRouteName(Panel $panel)`.
Both callers already hold one — [`Panel::getNavigation()`](panel-navigation.md) passes `$this`, [`PanelRouteLoader`](routing.md) passes the panel it is mounting — so nothing has to find a panel it did not already have.

The argument moves the other way where nothing reads it.
Filament's `getRoutePath(Panel $panel)` and `getSlug(?Panel $panel = null)` take a panel solely to look up a per-panel `PageConfiguration` (the same page registered twice in one panel under different keys); that surface is unported, so both are parameterless here and gain the argument when configurations land.
The policy is the same in both directions: the panel is an argument exactly where the method reads it, never as a uniform prefix.

### A page's and a relation manager's gate is an instance method, asked on an unmounted instance from the panel's locators

Filament's `Page::canAccess()`, a resource page's `canAccess(array $parameters = [])` and `RelationManager::canViewForRecord()` are statics, which navigation, the band, the relation-manager tabs and `RelationGroup` call on a class-string, so a gate reaches the signed-in user only through a facade.
Here each is an instance method, so an override asks a voter, or any service its class receives through its constructor or a `#[Required]` setter, as [the resource's own hooks](resource.md#resource-is-a-service-not-a-static-class-string-registry) do.
Navigation and the band take the page from the `@internal` [`PageResolver`](../../../packages/panels/src/DependencyInjection/PageResolver.php), over the class-keyed locator `PageComponentPass` builds for `PageController`, and the tabs and `RelationGroup` take the manager from the `@internal` [`RelationManagerResolver`](../../../packages/panels/src/DependencyInjection/RelationManagerResolver.php), over the one `RelationManagerComponentPass` builds, never with `new` and never through UX's `@internal` `ComponentFactory`.
So the instance's services are set, and a decorator answers for the class it decorates, since the locator's entry for a decorated class names the decorator.
Each get hands a fresh, unmounted instance whose live props are unset, so an override reads the record or the owner its arguments carry, never `getRecord()` or `getOwnerRecord()`, which have nothing to resolve there.
A manager's own access check asks the mounted manager itself.
It asks its owner page on an instance from `PageResolver`, as the tabs' and a relation group's owner checks do ([diverges](relation-manager.md#the-access-check-also-asks-what-the-owner-page-asks-of-its-record)).
What builds the items stays static, as Filament has it: `shouldRegisterNavigation()`, `getNavigationItems()` and the label, icon, sort and badge getters.
A page built with `new` holds no resolver, so its band asks no instance and offers a page on its static `shouldRegisterNavigation()` alone, as [a panel built with `new`](panel-navigation.md#a-page-whose-instance-refuses-access-is-withheld-as-an-opted-out-one) does in its sidebar; a record page or a relation group built with `new` throws a `LogicException` when it filters its managers.
