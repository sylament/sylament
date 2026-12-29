---
description: The band of sibling pages a page draws beside its content, its three positions and the position ladder, and the item factory that fills it.
ports:
  - vendor/filament/filament/src/Pages/Concerns/HasSubNavigation.php
  - vendor/filament/filament/src/Pages/Enums/SubNavigationPosition.php
  - vendor/filament/filament/src/Panel/Concerns/HasSubNavigation.php
  - vendor/filament/filament/src/Resources/Resource/Concerns/HasNavigation.php
  - vendor/filament/filament/resources/views/components/page/sub-navigation/
  - vendor/filament/filament/resources/css/components/page.css
owns:
  - packages/panels/assets/src/styles/components/sub-navigation.css
  - packages/panels/src/Pages/Concerns/HasSubNavigation.php
  - packages/panels/src/Pages/Enums/
  - packages/panels/src/Panel/Concerns/HasSubNavigation.php
  - packages/panels/templates/components/SubNavigation/
  - packages/panels/templates/components/SubNavigationMobileMenu/
  - packages/panels/templates/components/SubNavigationSidebar/
  - packages/panels/templates/components/SubNavigationTabs/
---
# Sub-navigation (panels)

The band of sibling pages a page draws beside its own content — Edit ↔ Manage Sections on one article's record pages.
[`Pages\Concerns\HasSubNavigation`](../../../packages/panels/src/Pages/Concerns/HasSubNavigation.php) sits on the base [`Pages\Page`](page.md), and on a record page [`InteractsWithRecord`](interacts-with-record.md) fills its hook from the resource.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`SubNavigationPosition`](../../../packages/panels/src/Pages/Enums/SubNavigationPosition.php) | [`Pages/Enums/SubNavigationPosition.php`](../../../vendor/filament/filament/src/Pages/Enums/SubNavigationPosition.php) | done | — | — |
| [`getSubNavigation()`](../../../packages/panels/src/Pages/Concerns/HasSubNavigation.php) | `HasSubNavigation::getSubNavigation()` | done | — | [diverges](#the-cluster-arms-are-not-ported-so-the-resource-page-hard-override-is-moot) |
| [`getCachedSubNavigation()`](../../../packages/panels/src/Pages/Concerns/HasSubNavigation.php) | `HasSubNavigation::getCachedSubNavigation()` | done | — | [semantics](#the-normalization-answers-groups-only-and-the-ungrouped-bucket-comes-first) |
| [`generateNavigationItems()`](../../../packages/panels/src/Pages/Concerns/HasSubNavigation.php) | `HasSubNavigation::generateNavigationItems()` | done | — | [diverges](#a-plain-page-item-is-built-here-where-filament-asks-the-page-for-it) · [diverges](#the-active-state-is-page-class-identity-not-a-route-match) |
| [`getSubNavigationParameters()`](../../../packages/panels/src/Pages/Concerns/HasSubNavigation.php) | same | done | — | [diverges](interacts-with-record.md#the-sub-navigation-parameters-carry-keys-and-the-parent-chain) |
| [`getSubNavigationPosition()`](../../../packages/panels/src/Pages/Concerns/HasSubNavigation.php) + `$subNavigationPosition` — the page tier | `HasSubNavigation::getSubNavigationPosition()` | done | — | [diverges](#the-position-is-one-instance-method-with-no-static-twin) |
| [`Panel::subNavigationPosition()`](../../../packages/panels/src/Panel/Concerns/HasSubNavigation.php) / `getSubNavigationPosition()` | [`Panel/Concerns/HasSubNavigation.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasSubNavigation.php) | done | — | — |
| [`Resource::getSubNavigationPosition()`](../../../packages/panels/src/Resources/Resource.php) + its static | `Resource\Concerns\HasNavigation::getSubNavigationPosition()` | done | — | [diverges](#the-position-is-one-instance-method-with-no-static-twin) |
| [`Resources\Pages\Page::getSubNavigationPosition()`](../../../packages/panels/src/Resources/Pages/Page.php) | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | done | — | [diverges](#a-resource-page-keeps-its-own-position-static-where-filaments-drops-it) |
| [`Resource::getRecordSubNavigation()`](../../../packages/panels/src/Resources/Resource.php) | `HasNavigation::getRecordSubNavigation()` | done | — | — |
| [`Resources\Pages\Page::generateResourcePageNavigationItems()`](../../../packages/panels/src/Resources/Pages/Page.php) | `Resources\Pages\Page::getNavigationItems(array $urlParameters)` | done | — | [diverges](#a-resource-page-item-is-built-by-the-band-because-a-page-cannot-name-its-own-route) |
| [`SubNavigation`](../../../packages/panels/templates/components/SubNavigation/index.html.twig) — the dispatcher | the position branch inside [`page/index.blade.php`](../../../vendor/filament/filament/resources/views/components/page/index.blade.php) | done | — | [semantics](#the-dispatcher-forwards-no-attributes-because-its-two-halves-have-no-single-root) · [diverges](#three-sibling-components-not-one-with-variants) |
| [`SubNavigationSidebar`](../../../packages/panels/templates/components/SubNavigationSidebar/index.html.twig) — `Start` / `End` | [`page/sub-navigation/sidebar.blade.php`](../../../vendor/filament/filament/resources/views/components/page/sub-navigation/sidebar.blade.php) | done | — | [semantics](#the-band-reuses-the-sidebar-group-and-prefixes-its-dom-ids) |
| [`SubNavigationTabs`](../../../packages/panels/templates/components/SubNavigationTabs/index.html.twig) — `Top` | [`page/sub-navigation/tabs.blade.php`](../../../vendor/filament/filament/resources/views/components/page/sub-navigation/tabs.blade.php) | done | — | [semantics](#the-active-tab-is-selected-by-aria-currentpage-because-an-active-group-trigger-carries-aria-currenttrue) |
| [`SubNavigationMobileMenu`](../../../packages/panels/templates/components/SubNavigationMobileMenu/index.html.twig) | [`page/sub-navigation/mobile-menu.blade.php`](../../../vendor/filament/filament/resources/views/components/page/sub-navigation/mobile-menu.blade.php) | done | — | [diverges](#the-mobile-menu-renders-no-group-headers) |
| The band on the base page chrome + the root modifiers | the same block in `page/index.blade.php` | done | — | [semantics](#an-empty-band-never-resolves-a-panel) |
| [`sub-navigation.css`](../../../packages/panels/assets/src/styles/components/sub-navigation.css) + the two `page.css` rules | [`components/page.css`](../../../vendor/filament/filament/resources/css/components/page.css) | done | — | [diverges](#the-top-modifier-is-emitted-and-styled-by-nothing) |
| The edit page's own `getNavigationLabel()` / `getNavigationIcon()` overrides — what labels an `EditRecord` in a band | [`Resources/Pages/EditRecord.php`](../../../vendor/filament/filament/src/Resources/Pages/EditRecord.php) | done | — | [edit-record.md](edit-record.md#the-edit-pages-band-item-reads-edit-and-its-icon-is-an-overridable-alias) |
| [`processParentNavigationItems()`](../../../packages/panels/src/Pages/Concerns/HasSubNavigation.php) — the `key` / `parentItem` / `childItems` nesting pass, and an enum case as a band group | `HasSubNavigation::processParentNavigationItems()` and `getCachedSubNavigation()`'s `UnitEnum` arm | done | — | [semantics](#a-band-nests-an-item-under-its-parent-and-builds-an-enum-cases-group-from-the-case) |
| Collapsible sub-navigation groups | the Alpine collapse key Filament namespaces per band | blocked | a storage namespace on the sidebar controller | [detail](#band-groups-never-collapse-because-sidebar-collapse-state-is-keyed-by-label) |
| [`badgeTooltip` on a band item](../../../packages/panels/src/Pages/Concerns/HasSubNavigation.php) | `NavigationItem::badgeTooltip()` on the plain-page item | done | — | [semantics](#a-plain-page-band-item-carries-its-badge-tooltip-and-a-resource-page-item-none) |
| [The `canAccess()` filter in `generateNavigationItems()`](../../../packages/panels/src/Pages/Concerns/HasSubNavigation.php) | the `$isResourcePage ? canAccess($parameters) : canAccess()` pair | done | — | [diverges](page.md#a-pages-and-a-relation-managers-gate-is-an-instance-method-asked-on-an-unmounted-instance-from-the-panels-locators) · [diverges](resource-pages.md#a-resource-pages-canaccess-is-asked-on-an-unmounted-instance-its-record-in-the-parameters) |
| The cluster arms — `getSubNavigation()`'s cluster branch, the position's cluster tier | same | skipped | — | [diverges](#the-cluster-arms-are-not-ported-so-the-resource-page-hard-override-is-moot) |
| Render hooks around the band | `PanelsRenderHook::PAGE_SUB_NAVIGATION_*` | done | — | [semantics](#the-band-renders-filaments-positions-with-the-pages-scopes) · [diverges](#the-mobile-menus-positions-sit-after-the-header) |
| [The narrow-screen-only container around each mobile-menu position](../../../packages/panels/templates/components/SubNavigation/index.html.twig) + [`sub-navigation.css`](../../../packages/panels/assets/src/styles/components/sub-navigation.css) | `fi-page-main-sub-navigation-mobile-menu-render-hook-ctn` in `page/index.blade.php` and `components/page.css` | done | — | [semantics](#each-mobile-menu-position-shows-on-a-narrow-screen-only) |

## Blocks

The dispatcher names each block by the band's position, and `SubNavigationMobileMenu` and `SubNavigationTabs` declare none, because each is one region whose whole body is a `<twig:>` tag, which `sub_navigation_mobile` and `sub_navigation_top` replace.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `sub_navigation_mobile` | [`SubNavigation`](../../../packages/panels/templates/components/SubNavigation/index.html.twig) | the mobile menu | the `SubNavigationMobileMenu` call in the pre-content pass, the `{% else %}` of `{% if end %}` | no |
| `sub_navigation_start` | [`SubNavigation`](../../../packages/panels/templates/components/SubNavigation/index.html.twig) | the band at the start | the `SubNavigationSidebar` call inside `{% if positionValue == 'start' %}` | no |
| `sub_navigation_top` | [`SubNavigation`](../../../packages/panels/templates/components/SubNavigation/index.html.twig) | the band on top | the `SubNavigationTabs` call inside `{% elseif positionValue == 'top' %}` | no |
| `sub_navigation_end` | [`SubNavigation`](../../../packages/panels/templates/components/SubNavigation/index.html.twig) | the band at the end | the `SubNavigationSidebar` call inside `{% if positionValue == 'end' %}` of the end pass | no |
| `sub_navigation_sidebar_groups` | [`SubNavigationSidebar`](../../../packages/panels/templates/components/SubNavigationSidebar/index.html.twig) | the group list | `<ul class="sy-pa-sub-navigation-sidebar">` | no |

## Details

### Band groups never collapse, because sidebar collapse state is keyed by label

Every group `getCachedSubNavigation()` returns is stamped `collapsible(false)`, so a labeled band group renders as a plain labeled list.
Filament's groups collapse, keyed by a namespaced Alpine store entry; ours would share [`SidebarGroup`'s label-keyed storage](layout-templates.md#sidebar-group-ids-are-positional-not-derived-from-the-label) with the **main** sidebar, so a band group and a sidebar group of the same label would collapse each other.
The fix is a storage namespace on the sidebar controller, not on the band.

## Semantics

### The normalization answers groups only, and the ungrouped bucket comes first

`getCachedSubNavigation()` always answers `array<NavigationGroup>` — the templates never branch on an item-versus-group union.
Ungrouped items are wrapped in one label-less group placed **first**, each labeled group follows in declaration order, every group's items are filtered by `isVisible()` and sorted by `getSort()`, and the result is memoized for the render.

Two shapes are worth stating because the vendor reaches them from the other direction.
A **declared** `NavigationGroup` carrying no label folds its items into the ungrouped bucket rather than drawing a second unlabeled group; Filament keys its groups by label — `null` becoming the `''` key — and then folds loose items *into* that declared group, so both codebases end with exactly one label-less group holding both sets.
And declared items come before loose ones on a sort tie, again matching, because the fold happens before the bucket is sorted and `usort` is stable.

### An empty band never resolves a panel

The band is emitted **once**, by [the base page chrome](custom-pages.md#the-block-contract-is-the-page-bodys-public-api) every page template extends.
The chrome reads `this.getCachedSubNavigation` first and only asks for the **position** when that is non-empty:

```twig
{% set subNavigation = this.getCachedSubNavigation %}
{% set subNavigationPosition = subNavigation is not empty ? this.getSubNavigationPosition : null %}
```

The position ladder ends at the panel, so a plain page with no band would otherwise resolve `CurrentPanel` (and, failing that, the default panel) on every render just to pick a class it then does not emit.
With the guard, a page with no sub-navigation emits neither root modifier and touches no panel at all — which is also what keeps the trait usable on a page built with `new`, holding no services: it answers `Start` and nothing asks.

[`SimplePage`](simple-page.md)'s own partial is the one page template that draws no band at all: a centered card has no room for one, so it reads neither the navigation nor the position.

### The band reuses the sidebar group and prefixes its DOM ids

`SubNavigationSidebar` renders one `<twig:SylamentPanels:SidebarGroup>` per group rather than a band-specific list component — the group's markup is already the label-plus-items shape the band wants, its CSS is not sidebar-scoped, and a non-collapsible group renders as a plain labeled `<div>` with no disclosure semantics and no control to operate.

The reuse costs one thing, and the template pays it at the call site: `SidebarGroup` builds `id="sy-pa-sidebar-group-items-{groupIndex}"` unconditionally, and a `Start`/`End` band renders on the same document as the panel sidebar, both starting at index 0.
The band passes `:groupIndex="'sub-' ~ loop.index0"`, so the two id families cannot collide, which is pinned.
Filament has no such collision because its band is a different component with no ids at all.

### The active tab is selected by `[aria-current="page"]`, because an active group trigger carries `aria-current="true"`

The `Top` band renders support's `Tabs` with `tag="a"` `TabsItem`s carrying `:href` and `:active` — the band is the one renderer of that component's anchor arm.
A labeled group becomes a dropdown-triggering tab over support's `Dropdown`, which is Filament's shape.

`TabsItem` emits `aria-current="page"` on an active anchor and `aria-current="true"` on an active button, and the trigger tab of the group holding the active item is a button.
So an assertion on the active tab targets `[aria-current="page"]` and never a bare `[aria-current]`, which also matches that group trigger.

### Each mobile-menu position shows on a narrow screen only

`SubNavigation` wraps each of `panels::page.sub-navigation.module-menu.before` and `.after` in its own `sy-pa-sub-navigation-mobile-menu-render-hook-ctn`, which [`sub-navigation.css`](../../../packages/panels/assets/src/styles/components/sub-navigation.css) styles `contents md:hidden` as Filament's `page.css` styles `fi-page-main-sub-navigation-mobile-menu-render-hook-ctn`, so a hook there shows beside the menu it brackets and only where that menu does.
The container renders whether or not a hook is registered, as Filament's does, and sits outside the `sub_navigation_mobile` block, so overriding the menu keeps both.
Its class takes the band's `sy-pa-sub-navigation-` prefix rather than Filament's `page-main-`, because the dispatcher that renders it is the band's component, not the page.
The band's other hooks follow the same prefix: Filament's `fi-page-sub-navigation-tabs`, `-dropdown`, `-sidebar` and `-sidebar-ctn` are `sy-pa-sub-navigation-tabs`, `-dropdown`, `-sidebar` and `-sidebar-ctn`, because each belongs to the band's component rather than to the page.

### The band renders Filament's positions with the page's scopes

`SubNavigation` renders `panels::page.sub-navigation.start.before` and `.after` around the band at the start, `.top.before` and `.after` around the tab strip, and `.end.before` and `.after` around the band at the end, each outside the block of the band it brackets, where `page/index.blade.php` renders them.
`SubNavigationSidebar` renders `panels::page.sub-navigation.sidebar.before` and `.after` inside its container around the group list, for the start and the end band alike, as `page/sub-navigation/sidebar.blade.php` does.
The page passes `this.getRenderHookScopes` to the dispatcher as its `renderHookScopes` prop, which the dispatcher hands the sidebar, since neither anonymous component has the page's `this`; both default to no scopes.
The constants are Filament's, `PAGE_SUB_NAVIGATION_MOBILE_MENU_BEFORE` and `_AFTER` included, whose values Filament spells `panels::page.sub-navigation.module-menu.before` and `.after`; the port keeps that spelling, since a hook registered by the constant or by Filament's value then renders alike.

### A band nests an item under its parent and builds an enum case's group from the case

`getCachedSubNavigation()` runs Filament's protected `processParentNavigationItems()` over the ungrouped bucket and over each group, so an item naming a parent by key or label hangs off that parent's `childItems()` in sort order, and a child whose parent its bucket does not hold is dropped, as in the panel's [navigation](panel-navigation.md#getnavigation-merges-every-source-before-it-sorts-and-buckets).
A listed page's item carries `key()` of the page's class and the page's `$navigationParentItem`, so `CardIndex::$navigationParentItem = LoanDesk::class` nests the one under the other in the band as in the sidebar.
An item grouped by an enum case is bucketed by the case's name and its group built by [`NavigationGroup::fromEnum()`](navigation-group.md#fromenum-reads-a-cases-label-icon-and-collapsed-state-off-its-contracts), as Filament's is.
`SubNavigationSidebar` draws the children through the shared `SidebarItem`, the mobile menu lists each item followed by its children, and `SubNavigationTabs` ignores them, as Filament's three templates do.

### A plain-page band item carries its badge tooltip, and a resource-page item none

The plain-page item `generateNavigationItems()` builds carries the page's `getNavigationBadgeTooltip()`, as Filament's `Pages\Page::getNavigationItems()` does.
Filament's resource-page item factory sets no tooltip, and `generateResourcePageNavigationItems()` matches it.

### The dispatcher forwards no attributes, because its two halves have no single root

`SubNavigation` prints no `attributes`, so a class passed to `<twig:SylamentPanels:SubNavigation>` is dropped; it renders the mobile menu and the band side by side, each its own element, and the position branch of Filament's `page/index.blade.php` it ports has no element of its own to forward them to.
A class belongs on the tag it styles: `SubNavigationMobileMenu`, `SubNavigationTabs` and `SubNavigationSidebar` each forward the caller's attributes to their root, as `page/sub-navigation/mobile-menu.blade.php`, `tabs.blade.php` and `sidebar.blade.php` do.

## Divergences

### The position is one instance method, with no static twin

Filament's `getSubNavigationPosition()` is **static** at every tier, and reaches the panel through the `Filament` facade.
Ours is an **instance** method on the page trait, on `Resource` and on the panel — a static that needs a dependency is exactly the signal [principles §1](../../internals/principles.md#the-test) names for dropping `static`, and there is no facade to reach a panel through.
Shipping both — a static answering without the panel tier and an instance twin answering with it — would be worse than the divergence: two methods of one name, one of them quietly wrong.

The ladder itself is Filament's, one rung shorter: the page's own `protected static ?SubNavigationPosition $subNavigationPosition` → (on a resource page) the resource's own static → the panel knob → `Start`.
Filament's missing rung is the cluster tier, deferred with clusters.

One authoring trap comes with the static: a page that **assigns** `static::$subNavigationPosition` rather than declaring it writes the property on `Pages\Page` itself and sets the position for every page in the process.
A concrete page that means to set its position from PHP must redeclare the property; declaring it (`protected static ?SubNavigationPosition $subNavigationPosition = SubNavigationPosition::Top;`) is the ordinary way and has no such edge.

### A resource page keeps its own position static where Filament's drops it

Filament's `Resources\Pages\Page::getSubNavigationPosition()` is `static::getResource()::getSubNavigationPosition()` — a flat override, so the page-level static it inherits from `HasSubNavigation` is dead on every resource page.
Ours reads `static::$subNavigationPosition ?? $this->getResourceInstance()->getSubNavigationPosition()`, so the tier a user would reasonably expect to work does work: one page of a resource can name a position the rest of the resource does not.
It is pinned in both directions, because the difference is invisible until someone declares the static and it is ignored.

### A plain page item is built here, where Filament asks the page for it

Filament's `generateNavigationItems()` delegates to each component's own `getNavigationItems()`.
Ours does that for a **resource** page, through [the seam below](#a-resource-page-item-is-built-by-the-band-because-a-page-cannot-name-its-own-route), but builds a plain panel page's item inline from the same statics (`getNavigationLabel()`, `getNavigationGroup()`, `getNavigationParentItem()`, `getNavigationIcon()`, `getNavigationSort()`, `getNavigationBadge()`/`getNavigationBadgeColor()`, `getNavigationBadgeTooltip()`, and the class as its `key()`), and mints its URL through `$component::getRouteName($panel)` plus the injected `UrlGeneratorInterface`.

The reason is one signature: `Pages\Page::getNavigationItems(Panel $panel)` [takes the panel](page.md#getnavigationitems-takes-the-panel-rather-than-reaching-a-facade) where Filament's reaches a facade, and the band has a panel — but calling it would also inherit that method's own URL and active-state closures, which are built for a *sidebar* item (active on the page's route, resolved through the `Invoker` at render time) rather than for a band item that must be active by [page-class identity](#the-active-state-is-page-class-identity-not-a-route-match).
So the band builds what it needs.
The two item shapes agree on everything a user declares; a page listed in a band gets its `->group()` exactly as a sidebar item does, which is what lets a labeled band group hold plain pages at all.

A page whose panel or URL generator cannot be resolved raises a `LogicException` naming the page rather than rendering an item that links nowhere.

### A resource page item is built by the band because a page cannot name its own route

Filament's `Resources\Pages\Page::getNavigationItems(array $urlParameters)` mints its own URL through `static::getUrl($parameters)`, which reaches `getResourcePageName()` — a static reverse-lookup of the page's own `getPages()` key.
Neither is available here: [a resource page's inherited route statics answer for the wrong route](resource-pages.md#a-resource-page-inherits-page-route-statics-that-answer-for-the-wrong-route), and that decision is deliberately parked.

So the band builds the item instead, in `Resources\Pages\Page::generateResourcePageNavigationItems()` — a **protected** override of a throwing seam on the trait, which is what keeps a plain page from silently building a broken resource-page item.
It looks the page's key up by scanning its **own** resource's `getPages()` for the registration whose `page` matches, then mints `$resource->getUrl($key, $parameters, isAbsolute: false, shouldGuessMissingParameters: true)` — a path, where Filament's are absolute (`getNavigationUrl()` leaves `getUrl()`'s `$isAbsolute = true` default alone).
A page no resource registers contributes nothing, silently — which is what Filament's `hasPage()` gates do too.
The item carries what Filament's carries besides its URL: the page's class as its `key()`, the page's `$navigationParentItem`, its group, icons, sort and badge, and no badge tooltip.
It is active, as a plain page's is, when the class listed is the rendering page's [registered class](#the-active-state-is-page-class-identity-not-a-route-match), so a record page a decorator replaces lights the item its resource lists under the class it decorates.

Two consequences worth naming.
The sibling's **own** resource mints the URL, so a band may list pages of another resource.
And the band therefore routes *around* the parked static-shape decision rather than forcing it: nothing new is public, and `getResourcePageName()` has no port.

### The active state is page-class identity, not a route match

Filament's item is active when `original_request()->routeIs(<the page's route>)`.
A route match is wrong here for a reason that only shows up after the first click: our pages **are** live components, so on every live re-render the current route is the panels' live route, `sylament_live`, and no band item would match — the band would lose its active tab the moment the page did anything.

`generateNavigationItems()` builds each item with `->activeWhen(fn (): bool => $component === $this->getRegisteredClass())`, evaluated against the page doing the rendering, whose registered class is its own, or for a [page decorator](page.md#a-decorated-page-swaps-the-behavior-and-keeps-the-originals-name-route-and-props) the class it decorates, which the panel and the resource list it under, where `static::class` would name the decorator and leave its own item dark.
Deterministic, live-safe, and equivalent for every item the generator builds: an item for page X is active exactly when X is rendering.
A hand-built `NavigationItem` in `getRecordSubNavigation()` keeps whatever `activeWhen()` it declares.

### Three sibling components, not one with variants

The band is four templates under `templates/components/` — `SubNavigation/index.html.twig` dispatching to `SubNavigationSidebar`, `SubNavigationTabs` and `SubNavigationMobileMenu` — rather than one `SubNavigation` with `<Variant>.html.twig` files beside its index.
That is not a preference: [`ComponentTemplateLocationTest`](../../../tests/Architecture/ComponentTemplateLocationTest.php) admits only `components/<Name>/index.html.twig`, and variants only under `partials/` — so a variant file here would fail an architecture test.
The rule and its enforcement agree in [`.claude/rules/twig/templates.md`](../../../.claude/rules/twig/templates.md) (*Variants only under `partials/`*).

The dispatcher is where the `end` flag is read: the base page chrome mounts the component **twice**, once before its content and once after with `:end="true"`, and the component draws the sidebar at exactly one of them (`Start` before, `End` after), the tabs before, and the mobile menu on the pre-content pass only.
One component serving both sidebar edges with the DOM order decided by the caller is Filament's own arrangement.

### The mobile menu renders no group headers

Filament's `< md` band (`page/sub-navigation/mobile-menu.blade.php`) is a dropdown that emits a `dropdown.header` per labeled group.
Ours flattens every group's items, each followed by its children, into one list under a trigger labeled by the active item (falling back to the first), and draws no `<twig:SylamentSupport:DropdownHeader>` for a group's label, though support ships one.
Groups are an affordance of the two wide variants only.
It closes when the menu renders a `DropdownHeader` per labeled group; nothing else about the menu changes with it.

### The `Top` modifier is emitted and styled by nothing

`page.css` carries two band rules — `gap-8` on `sy-pa-page-main` under `sy-pa-page-has-sub-navigation`, and `md:flex-row md:items-start` under the `-start` / `-end` modifiers — while `sy-pa-page-has-sub-navigation-top` is emitted on the root and matched by no rule at all.
That is deliberate rather than missing: the `Top` band is a `Tabs` component that styles itself and stacks above the content the column layout already produces, so a rule would have nothing to say.
The class ships because it is the hook a consumer styles a top band through, and because the three modifiers are one family.

The neighboring divergence narrows with the band: [the page's main container is a flex column](assets.md#the-pages-main-container-is-a-flex-column-where-v5-gates-that-on-a-full-height-page) where vendor gates that on `.fi-page-has-sub-navigation`.
The sub-navigation half of that gate behaves identically — the band renders beside the content at `md` and above in both codebases — so what remains deferred there is the `fullHeight` half alone.

### The cluster arms are not ported, so the resource-page hard override is moot

Filament's `getSubNavigation()` returns a cluster's components when the page belongs to one, and its `Resources\Pages\Page` overrides the method back to `[]` so a resource page never picks up its cluster's band by accident.
Clusters are not ported, so the base hook is a plain `[]` and the resource-page override has nothing to guard against — it is not ported either.
[`InteractsWithRecord::getSubNavigation()`](interacts-with-record.md) is what fills the hook on a **record** page, bridging to the resource, which is Filament's arrangement exactly once the cluster arm is gone.

### The mobile menu's positions sit after the header

`panels::page.sub-navigation.module-menu.before` and `.after` sit around the narrow-screen menu on the dispatcher's pre-content pass, inside `.sy-pa-page-main` after the page header, where Filament mounts the menu and its two positions before the header, since the port's band is one dispatcher mounted on both sides of the content ([three sibling components](#three-sibling-components-not-one-with-variants)).
