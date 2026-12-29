---
description: 'A panel''s navigation: the groups and items it registers, the navigation it assembles from its pages, resources and items, and the builder closure that replaces it.'
ports:
  - vendor/filament/filament/src/Panel/Concerns/HasNavigation.php
  - vendor/filament/filament/src/Navigation/NavigationBuilder.php
  - vendor/filament/filament/src/Navigation/NavigationManager.php
owns:
  - packages/panels/src/Navigation/NavigationBuilder.php
  - packages/panels/src/Panel/Concerns/HasNavigation.php
---
# Panel navigation (panels)

[`Panel/Concerns/HasNavigation`](../../../packages/panels/src/Panel/Concerns/HasNavigation.php) assembles the sidebar and topbar navigation a [panel](panel.md) draws, from its pages, its resources and its own items, unless a [`NavigationBuilder`](../../../packages/panels/src/Navigation/NavigationBuilder.php) closure replaces it.
The item and the group it assembles are [navigation-item.md](navigation-item.md)'s and [navigation-group.md](navigation-group.md)'s.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`HasNavigation`](../../../packages/panels/src/Panel/Concerns/HasNavigation.php): `navigationGroups()`, an enum class among them, / `navigationItems()` / their getters / `getNavigation()` | [`Panel/Concerns/HasNavigation.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasNavigation.php) and [`NavigationManager.php`](../../../vendor/filament/filament/src/Navigation/NavigationManager.php) | done | — | [semantics](#getnavigation-merges-every-source-before-it-sorts-and-buckets) · [diverges](#navigation-is-assembled-on-the-panel-not-by-a-navigationmanager) · [diverges](panel.md#the-brand-name-and-a-registered-navigation-group-may-be-messages) · [diverges](#resource-navigation-is-pulled-through-the-registry-not-pushed-by-the-resource) · [semantics](#a-new-built-panel-cannot-assemble-resource-navigation) · [diverges](#groups-follow-their-registration-then-enum-cases-in-case-order-then-the-remaining-names) · [diverges](#a-name-and-an-enum-case-of-that-name-stay-two-groups) · [diverges](#a-child-whose-parent-its-group-does-not-hold-and-a-registered-group-that-holds-items-are-refused) · [semantics](#a-page-whose-instance-refuses-access-is-withheld-as-an-opted-out-one) |
| [`HasNavigation`](../../../packages/panels/src/Panel/Concerns/HasNavigation.php): `navigation()` / `buildNavigation()` / `hasNavigation()` / `hasNavigationBuilder()`, and [`NavigationBuilder`](../../../packages/panels/src/Navigation/NavigationBuilder.php) | [`Panel/Concerns/HasNavigation.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasNavigation.php) and [`Navigation/NavigationBuilder.php`](../../../vendor/filament/filament/src/Navigation/NavigationBuilder.php) | done | — | [semantics](#the-navigation-builder-replaces-the-derived-navigation-built-once-per-assembly) · [semantics](#a-page-or-resource-you-do-not-own-is-tweaked-by-its-setters-the-builder-or-a-decorator) · [diverges](#the-builder-filters-a-clone-of-each-group-it-was-given) |
| `NavigationBuilder::when()` / `unless()` | Laravel's `Conditionable` on [`NavigationBuilder.php`](../../../vendor/filament/filament/src/Navigation/NavigationBuilder.php) | todo | — | [detail](#navigationbuilderwhen-waits-on-a-conditionable-port) |

## Details

### `NavigationBuilder::when()` waits on a `Conditionable` port

Filament's builder uses Laravel's `Conditionable`, so `$builder->when($condition, fn ($builder) => …)` adds items conditionally inside one fluent chain.
No Sylament class composes a `Conditionable` port, so the builder has neither `when()` nor `unless()`; a closure branches with a plain `if` around the builder calls until the trait is ported for every class Filament gives it.

## Semantics

### `getNavigation()` merges every source before it sorts and buckets

`getNavigation()` collects every item each registered page contributes, then every item each registered resource contributes, then the panel's own `navigationItems()`, clones each with its child items, drops the hidden ones, sorts by `getSort()`, and buckets what is left by `getGroup()`: a string, an enum case, or none.
All three sources land in one list before that pass, so a resource item sorts and groups against the page items rather than trailing them; source order decides ties alone, `usort` being stable.
In each bucket an item naming a parent by key or label is folded into that parent's `childItems()`, sorted, as Filament's `NavigationManager` folds it; a child whose parent its bucket holds only hidden is dropped silently, as in Filament, one whose parent sits in another group or matches no entry [is refused](#a-child-whose-parent-its-group-does-not-hold-and-a-registered-group-that-holds-items-are-refused), and `key()`, which a page or resource item fills with its class, is the [spelling that holds in every locale](navigation-item.md#an-item-is-keyed-by-its-label-unless-it-names-a-key-and-a-page-or-resource-item-by-its-class).
An item with neither a URL nor children is then dropped, as Filament drops it, so assembly reads every root item's URL.
The ungrouped bucket becomes the leading label-less group; a registration claims a bucket by key, by value or by label, an enum case by its name, and the group drawn is a clone of a registered `NavigationGroup`, or one made from the registered name; an enum case no `NavigationGroup` claims is labeled and iconed from its `HasLabel` and `HasIcon` (or, being a message, [by its translation](navigation-group.md#an-enum-case-that-is-a-message-labels-its-group-by-its-translation)), not collapsed from its `Collapsible`, as in Filament.
`navigationGroups(MyGroup::class)` registers [`NavigationGroup::fromEnum()`](navigation-group.md#fromenum-reads-a-cases-label-icon-and-collapsed-state-off-its-contracts) for each case, keyed by its name, and refuses a class that is no enum with Filament's `LogicException`.
Groups are ordered as [the divergence below](#groups-follow-their-registration-then-enum-cases-in-case-order-then-the-remaining-names) says, a group with no items is never built, and every group that comes out, a builder's too, is stamped with `collapsibleFallback($this->hasCollapsibleNavigationGroups())`.
Cloning at both ends is what makes the method idempotent: `items()` and `childItems()` mutate, and the registered objects are the panel's, not the render's.
A resource's items are built fresh on every call, so cloning them is not needed for that, and it is done anyway: it keeps the three loops identical to read, and a memoization inside `getNavigationItems()` could not leak one render's [destructive `isActive()`](#navigation-is-assembled-on-the-panel-not-by-a-navigationmanager) into the next.

### The navigation builder replaces the derived navigation, built once per assembly

`navigation(Closure|bool)` takes Filament's builder closure: `getNavigation()` evaluates it with a fresh `NavigationBuilder` and the panel injected by type, once per call, and draws what `NavigationBuilder::getNavigation()` returns in place of the derived navigation, unsorted, with no parent folding, its hidden items and emptied groups dropped and its loose items first, as Filament's builder answers.
The panel clones the groups and items the builder returns, child items included, so an item built outside the closure, on the provider, settles its active state afresh on every request.
Any other service reaches the closure through the provider's constructor, since `evaluate()` hands a closure no private service; a page's items come from `MyPage::getNavigationItems($panel)` and a resource's from the registry's instance, `$this->articles->getNavigationItems($panel)`, where Filament's are parameterless statics.
A closure answering `false`, or `navigation(false)`, makes `hasNavigation()` false, and one answering `true` keeps the derived navigation; `hasNavigation()` and `hasNavigationBuilder()` evaluate the closure each time they are asked, as Filament's do.
The builder is not filtered by authorization: the items it builds are asked `isVisible()` alone, as Filament's builder path does, so a link it offers to a resource or a page the user may not open stays in the sidebar, and the target's own gate refuses the visit.
`NavigationBuilder` is a plain class the panel builds with `new`, so the bundle's `Navigation/` services glob excludes it.

### A page or resource you do not own is tweaked by its setters, the builder or a decorator

Four routes reach a plugin's page or resource without editing it:
- the static setters (`PluginPage::navigationGroup('Content')`, `navigationParentItem()`, `navigationIcon()`, `navigationLabel()`, `navigationSort()`), called once per boot from a `ConfiguresDefaults` service, app-wide; a call on a class that does not [redeclare the static it writes](page.md#a-navigation-setter-refuses-a-page-that-does-not-declare-its-static) throws, so a plugin's class must redeclare the statics an application may set, while `Page::` and `Resource::` are the base-wide call;
- the [builder](#the-navigation-builder-replaces-the-derived-navigation-built-once-per-assembly), per panel, for anything else, removal included, at the cost of listing every item;
- `NavigationItem::configureUsing()`, for what survives the factory's chain: it runs inside `make()`, before a page's or resource's `->group()->icon()->sort()->badge()->url()`, which overwrite whatever it set, important or not, as in Filament, so it can change the label, the visibility, the new tab and the badge color, which [`badge()` keeps](navigation-item.md#badge-preserves-a-badge-color-set-before-it);
- an `#[AsDecorator]` of a resource, whose overridden getters reach the item because the panel takes resources from the registry; a decorator whose slug would derive from its own class name [is refused](resource.md#a-resource-decorator-keeps-the-resources-slug-unless-it-declares-one), so it keeps the resource's route; its entry, drawn or withheld, is keyed by the class `resources()` lists, which `getNavigationItems()` reads off `ResourceRegistry::getRegisteredClass()` where Filament keys by `static::class`, the decorator's own class here, so an entry naming the decorated class as its parent still nests under it.

A page decorator changes no navigation item, because the panel calls the static getters on the class `pages()` names, while the gate the panel asks is the decorator's, since [the resolver](page.md#a-pages-and-a-relation-managers-gate-is-an-instance-method-asked-on-an-unmounted-instance-from-the-panels-locators) hands it for that class.

### A `new`-built panel cannot assemble resource navigation

A registered resource is a class-string, and turning it into the instance whose `getNavigationItems($this)` answers means going through [`ResourceRegistry`](resource.md), so `HasNavigation` takes one through a `#[Required] setResourceRegistry()` setter, as [`NavigationItem`](navigation-item.md#the-item-hands-its-own-services-to-evaluated-closures) takes its three services.
`Panel` is a `sylament.component`-tagged, container-built, non-shared service, so the setter fires on every `Panel::make()`.
A panel built with `new` holds no registry, and `getNavigation()` then throws *"Resource navigation needs the container-built panel"* the moment it reaches a registered resource — the same [fail-fast](resource.md#a-new-built-resource-fails-fast-rather-than-degrading) shape `Resource`'s own service set uses, rather than silently dropping half the navigation.
A `new`-built panel that registers no resource still assembles normally, because the loop body is what needs the registry.
The registry is asked before any item's URL is read, so the refusal comes first; a panel whose routes are not mounted (an id no provider registers) then fails on the router's `RouteNotFoundException` as its page items' URLs are read.

### A page whose instance refuses access is withheld as an opted-out one

The pages loop offers a page when its static `shouldRegisterNavigation()` and then its unmounted instance's `canAccess()` pass, Filament's order, the instance coming from [`PageResolver`](page.md#a-pages-and-a-relation-managers-gate-is-an-instance-method-asked-on-an-unmounted-instance-from-the-panels-locators), fresh on every assembly, so the answer is the signed-in user's on each request while the panel itself lives for the process.
A refused page is withheld exactly as an opted-out one: it stays among the candidates [the orphan check](#a-child-whose-parent-its-group-does-not-hold-and-a-registered-group-that-holds-items-are-refused) reads, by its key, label and group, so a child naming it is dropped with it, as Filament drops it, and never makes the assembly throw, whoever is signed in.
A panel built with `new` holds no resolver, so it asks no instance and offers a page on its static flag alone.
The resources loop does the same with a resource: it is offered when its `shouldRegisterNavigation()` and then its `canAccess()` (`viewAny` through the application's voters, [asked on the resource itself](resource.md#a-resources-authorization-methods-are-instance-methods)) pass, and a refused one with an index page is withheld exactly as an opted-out one, so a child naming it is dropped with it and the answer never turns into the orphan `LogicException`.
Filament asks the resource's `canAccess()` after its early return for a nested resource, which the loop here has skipped already.

## Divergences

### Groups follow their registration, then enum cases in case order, then the remaining names

Filament sorts the groups by an `array_search()` over the registered values, or over the keys and then the labels when the first registration is a `NavigationGroup`, and lets an enum case's index replace that position.
Its index arithmetic has two quirks: with objects registered first, a group no registration names sorts before the registered ones, and with a string registered first, a group registered under a key is never found and sorts after every registered one.
Ours keeps one walk: the ungrouped group first; then each group a registration claims, in registration order, which for `navigationGroups(MyGroup::class)` is case order; then the groups of enum cases no registration claims, enum by enum in the order their first item sorts, each enum's by case index; then the remaining named groups, in the order their first item sorts.
A case registered under its name out of case order (`['Shop' => …, 'Content' => …]`) keeps its registration position, where Filament's case index would win.

### The builder filters a clone of each group it was given

Filament's `NavigationBuilder::getNavigation()` replaces the items of each group it was given with the visible ones, so a group built outside the closure, on the provider, loses for good an item hidden on the first request that asks.
Ours sets the visible items on a clone of the group, so that group answers each request with the items visible then.

### A name and an enum case of that name stay two groups

Filament matches a registration to an enum bucket by the case's name, so a string group `'Content'` and a case `Content` both claim the `NavigationGroup` registered as `'Content'`, and the second `items()` call replaces the first: the string's items are lost and the case's are drawn twice.
Ours clones the registered group for each bucket, so the two are drawn as two groups of one label, each with its own items.

### A child whose parent its group does not hold, and a registered group that holds items, are refused

Filament's `NavigationManager` drops a child whose parent sits in another group, or in none, or matches no item, without a word, and replaces the `items()` of a registered `NavigationGroup` with the entries that name it.
Ours throws a `LogicException` from `getNavigation()` for the child, naming it, its parent, and the group the parent sits in and the child does not, or saying that no entry of the panel has the parent; a parent that is there in the child's own group but hidden still drops the child, since a user's permission may hide it.
`navigationGroups()` throws for a registered group whose `getItems()` is not empty, since the panel fills the group with the entries that name it; the check evaluates a closure given to `items()` when the group is registered.
The parent is searched among every item the panel collects, hidden ones included, so a parent's visibility does not decide whether a visible child throws.
The same holds for a parent whose page or resource does not register navigation (`shouldRegisterNavigation()`, which may read the signed-in user), or whose page's instance or resource [refuses access](#a-page-whose-instance-refuses-access-is-withheld-as-an-opted-out-one): it counts by its key, label and group alone, so such a parent drops its child and never makes it throw, and its badge, icon and sort are never built.
A child hidden from the user is not checked, and a parent named by a label the user's locale words differently counts as no entry, so what throws can depend on the locale.
A page or resource that two panels list, whose parent only one of them draws, names the parent on that panel only, by overriding `getNavigationItems()` (a page's static takes the panel, a resource's instance method takes it too) and calling `parentItem()` on the entry it returns only where `getPages()` or `getResources()` holds the parent.
The builder of `navigation()` nests no parent and registers no group by `navigationGroups()`, so neither check reaches it.

### Navigation is assembled on the panel, not by a `NavigationManager`

Filament's `Panel::getNavigation()` resolves a `NavigationManager` out of the container, hands itself to it via a `$navigationManager` property the registration setters then redirect to, and reads the result back — a round trip that buys a per-request scratch object (it clones the panel's groups and items in its constructor) which `navigationGroups()`/`navigationItems()` can still be called on *while* the navigation is being built, the seam plugins register through.
Ours does the assembly in `HasNavigation::getNavigation()` directly.
The panel already holds every input (its pages, groups and items), the method needs no service beyond the resource registry, the page resolver and the translator of a group given as a message, and the manager's mid-build registration arm has no caller here: a plugin adds its groups and items through `navigationGroups()` and `navigationItems()` in its `register()`, while the provider builds the panel, before any navigation is assembled.
The piece worth keeping from it is the cloning discipline, which ours has: groups, items and the items' children are cloned on the way out, so repeated calls neither accumulate items on a registered group nor let one render's mutation reach the next.

That discipline covers `getNavigation()` and nothing else.
`getNavigationItems()` hands back the registered items and `getNavigationGroups()` hands back each registered `NavigationGroup` itself (a bare message comes back as its translation), and `PanelRegistry` builds each panel once and memoizes it — so under a long-running worker those objects are the same instances for every request the process serves.
Read against them, [`NavigationItem::isActive()`](navigation-item.md) is destructive: it overwrites its `activeWhen()` closure with the boolean the first evaluation produced, so a raw item asked once whether it is active answers that way for the life of the process, on every request, whatever the route.
Navigation is read through `getNavigation()`, whose clones absorb exactly that; the getters are registration-time composition surface — what a provider reads to add to what an earlier call registered — and are not a render path.

### Resource navigation is pulled through the registry, not pushed by the resource

Filament's `Resource::registerNavigationItems()` is a `void` static that reaches `Filament::getCurrentOrDefaultPanel()` and **pushes** its items onto the panel with `->navigationItems(...)`; `NavigationManager::mountNavigation()` calls it once per registered page and resource, then reads the accumulated list back off itself.
Both halves of that are forced by the same thing: a Filament resource is a static class with no panel in hand, so it needs the facade to find one, and pushing onto the real panel would accumulate items across requests, so it needs the manager's per-request scratch lists to push *into* — two arrays seeded by cloning the panel's own, which `Panel::navigationItems()` redirects into for as long as a manager is set.

Ours pulls.
`getNavigation()` resolves each registered class-string through [`ResourceRegistry`](resource.md) and calls `getNavigationItems($this)` on the instance — the panel is handed over, not looked up, the same inversion [`Page::getNavigationItems(Panel)`](page.md#getnavigationitems-takes-the-panel-rather-than-reaching-a-facade) uses — and merges the returned array locally.
Nothing mutates the panel, so there is no accumulation to clone away and no scratch object to own the result.
The one thing the push model buys that this does not is a third party queueing items into a build already under way; a plugin needs none of it, because its `register()` calls `navigationItems()` on the panel while the provider builds it, like any provider.

So `registerNavigationItems()` has no port, and its four early returns are distributed rather than dropped: `getParentResourceRegistration()` is consulted first by the panel-side loop — a [nested resource](nested-resources.md) is skipped there and nowhere else, so it still answers `getNavigationItems()` when something asks it directly and is never a withheld parent candidate — and the ported `shouldRegisterNavigation()` after it, the reverse of Filament's order, because a resource that registers no navigation is kept as a parent candidate for [the orphan check](#a-child-whose-parent-its-group-does-not-hold-and-a-registered-group-that-holds-items-are-refused).
`getCluster()` guards an unported subsystem; `canAccess()` is asked by [the resources loop](#a-page-whose-instance-refuses-access-is-withheld-as-an-opted-out-one).
Each of those lands in the loop when its subsystem does, not back inside the resource — a resource that answers `getNavigationItems()` with an array cannot also decide it should not have been asked.
