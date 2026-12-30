---
description: 'The sidebar navigation item: key, label, icon, url, badge and its tooltip, sort, group, parent and children, attributes, visibility and active state.'
ports:
  - vendor/filament/filament/src/Navigation/NavigationItem.php
owns:
  - packages/panels/src/Navigation/NavigationItem.php
---
# NavigationItem (panels)

`Sylament\Panels\Navigation\NavigationItem` extends support's `Component` and composes its `HasIcon`, `HasBadgeTooltip` and `HasExtraAttributes`.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`make()`](../../../packages/panels/src/Navigation/NavigationItem.php) / `label()` / `getLabel()` | [`NavigationItem.php`](../../../vendor/filament/filament/src/Navigation/NavigationItem.php)'s constructor, `make()` and label pair | done | — | [semantics](#make-without-a-label-leaves-getlabel-fatal) · [semantics](#a-label-a-badge-or-a-group-may-be-a-message-translated-in-its-getter) |
| [`key()` / `getKey()`](../../../packages/panels/src/Navigation/NavigationItem.php) | the key pair | done | — | [semantics](#an-item-is-keyed-by-its-label-unless-it-names-a-key-and-a-page-or-resource-item-by-its-class) |
| [`icon()` / `getIcon()`](../../../packages/support/src/Components/Concerns/HasIcon.php) through `HasIcon` | the icon pair | done | — | — |
| [`activeIcon()` / `getActiveIcon()`](../../../packages/panels/src/Navigation/NavigationItem.php) | the active-icon pair | done | — | — |
| [`url()` / `getUrl()`](../../../packages/panels/src/Navigation/NavigationItem.php) / `openUrlInNewTab()` / `shouldOpenUrlInNewTab()` | the url and new-tab pairs | done | — | [diverges](#a-navigation-url-outside-http-https-mailto-and-tel-is-dropped) |
| [`badge()` / `getBadge()`](../../../packages/panels/src/Navigation/NavigationItem.php) | the badge pair | done | — | [diverges](#badge-preserves-a-badge-color-set-before-it) · [semantics](#a-label-a-badge-or-a-group-may-be-a-message-translated-in-its-getter) |
| [`badgeColor()` / `getBadgeColor()`](../../../packages/panels/src/Navigation/NavigationItem.php) | the badge-color pair | done | — | — |
| [`group()` / `getGroup()`](../../../packages/panels/src/Navigation/NavigationItem.php) | the group pair | done | — | [semantics](#a-label-a-badge-or-a-group-may-be-a-message-translated-in-its-getter) · [panel-navigation.md](panel-navigation.md#getnavigation-merges-every-source-before-it-sorts-and-buckets) |
| [`sort()` / `getSort()`](../../../packages/panels/src/Navigation/NavigationItem.php) | the sort pair | done | — | — |
| [`visible()` / `hidden()` / `isVisible()` / `isHidden()`](../../../packages/panels/src/Navigation/NavigationItem.php) | the visibility pairs, hidden winning | done | — | — |
| [`activeWhen()` / `isActive()`](../../../packages/panels/src/Navigation/NavigationItem.php) | the memoizing active-state pair | done | — | [panel-navigation.md](panel-navigation.md#navigation-is-assembled-on-the-panel-not-by-a-navigationmanager) |
| [`setEvaluationServices()`](../../../packages/panels/src/Navigation/NavigationItem.php) and its closure seam | `app()->make()` inside Filament's closure evaluation | done | — | [diverges](#the-item-hands-its-own-services-to-evaluated-closures) · [semantics](#the-evaluation-services-are-a-container-build-requirement) |
| [`parentItem()` / `getParentItem()` / `childItems()` / `getChildItems()` / `hasActiveChildItems()`](../../../packages/panels/src/Navigation/NavigationItem.php), and `getIcon()`'s parent-without-icon refusal | the nesting arm | done | — | [semantics](#a-parent-item-must-carry-an-icon-and-a-hidden-child-it-is-given-still-renders) · [diverges](#getchilditems-evaluates-a-closure-where-filament-accepts-an-arrayable) · [panel-navigation.md](panel-navigation.md#getnavigation-merges-every-source-before-it-sorts-and-buckets) |
| `isChildItemsActive()` | the nesting arm | skipped | — | [deprecated for `hasActiveChildItems()`](../README.md#statuses) |
| `isActiveWhen()` | the active-state pair | skipped | — | [deprecated for `activeWhen()`](../README.md#statuses) |
| [`HasBadgeTooltip`](../../../packages/support/src/Components/Concerns/HasBadgeTooltip.php): `badgeTooltip()` / `getBadgeTooltip()` | [`Support/Concerns/HasBadgeTooltip.php`](../../../vendor/filament/support/src/Concerns/HasBadgeTooltip.php) | done | — | [layout-templates.md](layout-templates.md#a-navigation-badge-tooltip-is-the-badges-native-title) |
| [`HasExtraAttributes`](../../../packages/support/src/Components/Concerns/HasExtraAttributes.php): `extraAttributes()` / `getExtraAttributes()` / `getExtraAttributeBag()` | [`Support/Concerns/HasExtraAttributes.php`](../../../vendor/filament/support/src/Concerns/HasExtraAttributes.php) | done | — | [has-extra-attributes.md](../support/has-extra-attributes.md) |

## Semantics

### `make()` without a label leaves `getLabel()` fatal

`NavigationItem::$label` is typed `string|Markup|Template|TranslatableInterface|Closure` with no default and no constructor assignment, so it is a typed-but-uninitialized property.
`NavigationItem::make()` only calls `label()` when a label is `filled()`, which means `NavigationItem::make()->getLabel()` throws `Error: Typed property … must not be accessed before initialization` rather than returning `null`.
That is Filament's shape exactly — its constructor guards the same `label()` call with `filled()` over the same undefaulted property — and it is deliberate: a navigation item with no label is not a valid item, and the fatal names the missing call.
The reason it reads like a bug is the nullable parameter on `make()`, which exists so a `Closure` label can be passed positionally; nothing else about it says the label is optional.
Anything building items from data must supply the label at `make()` or call `label()` before rendering.

### The evaluation services are a container-build requirement

`setEvaluationServices()` is a plain `#[Required]` setter on an autowired service, so `UrlGeneratorInterface`, `RequestStack` and `IconManager` must all be resolvable when the container compiles.
An application that disables `framework.router`, leaving no `UrlGeneratorInterface` to autowire, fails at container build with an unresolved argument, not at the first navigation render.
The coupling is benign in practice, since a panel exists to mount routes and cannot work without the router anyway, and it is the price of not publishing three public aliases in every consuming application.
It is recorded because the failure names `NavigationItem`, which is not where a reader would look for a router dependency.
A `new`-built item is unaffected, because the setter only fires through the container.

### A label, a badge or a group may be a message, translated in its getter

`label()` and `make()` take the human-text union (`string|Markup|Template|TranslatableInterface|Closure`, where Filament types `string|Htmlable|Closure`), and `getLabel()` returns a string or a `Markup`.
`badge()` and `group()` take a `TranslatableInterface` beside Filament's arms, and `getBadge()` and `getGroup()` return the translated string, so a template and the panel's navigation assembly never meet a message.
`group()` also takes a `UnitEnum`, which `getGroup()` returns as it is, checked before the message arm: an enum case that is itself a `TranslatableInterface` stays the case, so the panel buckets it as an enum group and reads its label off the case.
A message passes `make()`'s `filled()` gate, as any object does.
The translation runs before the panel [uses the group as a key](panel.md#the-brand-name-and-a-registered-navigation-group-may-be-messages).
An item built with `new` has no translator, so a message throws a `LogicException` naming the class, while a string renders as it is.
A message badge is translated like a label; a numeric badge is the caller's string and is never touched.
Page and resource navigation reach the item through [static getters that return messages](page.md#a-static-getter-returns-a-message-and-the-item-that-reads-it-translates-it).

### An item is keyed by its label unless it names a key, and a page or resource item by its class

`getKey()` answers `key()`, else the label's text, as Filament's does; a child names its parent through `parentItem()` by key or label.
The panel's assembly and a page's protected `processParentNavigationItems()` both fold children through the item's `@internal` `nestUnderParentItems()`, so the panel and the band nest alike.
Every item a page, a resource or a resource page builds carries `key(static::class)`, so `$navigationParentItem = ParentPage::class` names its parent in every locale, while a translated label only matches in the locale it was written in.

### A parent item must carry an icon, and a hidden child it is given still renders

`getIcon()` throws Filament's `LogicException` (*"Navigation item [Shelves] has child items but no icon."*) for an item that has children and no icon, so the sidebar, the band's menu and any other reader of the icon refuses the parent rather than drawing a list with no anchor.
`childItems()` takes an array or a closure; children folded in by the panel's assembly are visible ones, but a hidden item passed to `childItems()` by hand is rendered, as Filament's templates render it, since nothing filters a child list.

## Divergences

### `getChildItems()` evaluates a `Closure` where Filament accepts an `Arrayable`

Filament types `childItems(array | Arrayable $items)` and returns the value untouched from `getChildItems(): array | Arrayable`, leaving callers to iterate either shape.
`Arrayable` is a Laravel contract with no Symfony counterpart, so the arm is translated as [the group's `items()`](navigation-group.md#getitems-evaluates-a-closure-where-filament-accepts-an-arrayable) is: `childItems()` takes `array<NavigationItem> | Closure` and `getChildItems()` evaluates it through the `Invoker`, so a child list can be built lazily and reach container services.
An `Arrayable` object passed here is simply an unsupported type.

### `badge()` preserves a badge color set before it

Filament's `badge($badge, $color = null)` assigns `$this->badgeColor = $color` unconditionally, so `->badgeColor('danger')->badge('12')` silently clears the color back to `null`.
Ours writes the color only when one is passed, so the earlier `badgeColor()` survives and the two setters compose in either order.
The cost is that `badge()` cannot clear a color; `badgeColor(null)` does that, which is the explicit spelling anyway.

### A navigation URL outside http, https, mailto and tel is dropped

Filament's `url()` carries a `// Security:` comment telling the caller to validate a URL derived from user input, or a `javascript:` URL becomes XSS when rendered into an `href`, and validates nothing.
[`getUrl()`](../../../packages/panels/src/Navigation/NavigationItem.php) runs the URL through [`sanitize_url()`](../../../packages/support/src/helpers.php) against `http`, `https`, `mailto` and `tel`, held in a private constant of the class; a [column's url](../schemas/can-open-url.md#a-column-url-is-sanitized-where-filament-only-warns) is sanitized the same way.
A relative URL has no scheme and passes, and a refused URL answers `null`, so the item renders as one without a URL: a link with no `href`, and no entry at all when it has no children either.
The one check covers every template that prints `item.getUrl`: `SidebarItem`, `SidebarGroup`, `Topbar` (its entries and the dropdown of a labeled group), `SubNavigationTabs` and `SubNavigationMobileMenu`.

### The item hands its own services to evaluated closures

Filament resolves an unbound class hint in an evaluated closure through `app()->make()`, so any service is reachable from any closure with no wiring at all.
Symfony's container cannot do that: the [`Invoker`](../../../packages/support/src/Evaluation/Invoker.php) reads through `ContainerInterface::has()`/`get()`, and every alias worth hinting here — FrameworkBundle's `RequestStack::class` and `UrlGeneratorInterface::class`, support's `IconManager::class` — is private, so the lookup answers nothing and the closure dies at render time on *"[$icons] was unresolvable"*, with nothing at container-build time to catch it.
Publishing those aliases would fix the symptom by making three services public in every consuming application, for the benefit of closures **we** ship.

So the item carries them instead.
`NavigationItem` takes `UrlGeneratorInterface`, `RequestStack` and `IconManager` through one `#[Required]` setter — it is a `sylament.component`-tagged, container-built, non-shared service, so the setter fires on every `make()` — and hands them to closures from `resolveDefaultClosureDependencyForEvaluationByType()`, the [`EvaluatesClosures`](../../../packages/support/src/Concerns/EvaluatesClosures.php) seam the `Invoker` consults **before** the container arm.
Those are exactly the three types sylament's own closures hint ([`Page::getNavigationItems()`](page.md) builds the url and active-state ones, [`Dashboard`](dashboard.md) the icon one), so the shipped navigation works against a stock container.

Two things the design deliberately leaves alone.
A `new`-built item keeps its three properties `null`, the hook returns `null` and the container arm is consulted, so nothing that works outside the container depends on the setter.
And `NavigationGroup` gets **no** override: its closures have no shipped service-hinting examples, so a group closure reaches only what the container arm reaches, and one hinting `RequestStack` stays unresolvable until the application publishes that alias.
A consumer hinting a fourth service type in an item's closure publishes its alias the same way, since the item hands its closures only the three types above.
