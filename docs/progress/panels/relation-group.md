---
description: 'RelationGroup, several relation managers behind one tab, and RelationManagerConfiguration, one manager registration with its mount props.'
ports:
  - vendor/filament/filament/src/Resources/RelationManagers/RelationGroup.php
  - vendor/filament/filament/src/Resources/RelationManagers/RelationManagerConfiguration.php
owns:
  - packages/panels/src/Resources/RelationManagers/RelationGroup.php
  - packages/panels/src/Resources/RelationManagers/RelationManagerConfiguration.php
---
# RelationGroup (panels)

[`RelationGroup`](../../../packages/panels/src/Resources/RelationManagers/RelationGroup.php) puts several [relation managers](relation-manager.md) behind one tab: the group supplies the tab's label and chrome, and the page mounts every manager it holds inside that tab.

[`RelationManagerConfiguration`](../../../packages/panels/src/Resources/RelationManagers/RelationManagerConfiguration.php) is the value object `RelationManager::make()` returns — a manager class-string plus the mount props that one registration adds — and it appears in a `getRelations()` list wherever a bare class-string can, groups included.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`make(string\|TranslatableInterface\|Closure $label, array\|Closure $managers = [])`](../../../packages/panels/src/Resources/RelationManagers/RelationGroup.php) | `make()` / `__construct()` | done | — | [diverges](#the-two-constructor-arguments-arrive-through-setters) |
| [`getLabel()`](../../../packages/panels/src/Resources/RelationManagers/RelationGroup.php) | `getLabel()` | done | — | [semantics](#the-label-may-be-a-message-translated-in-its-getter) |
| [`getManagers()`](../../../packages/panels/src/Resources/RelationManagers/RelationGroup.php) | `getManagers()` | done | — | [diverges](#the-closure-manager-list-is-evaluated-filaments-is-returned-raw) · [diverges](page.md#a-pages-and-a-relation-managers-gate-is-an-instance-method-asked-on-an-unmounted-instance-from-the-panels-locators) · [diverges](relation-manager.md#the-access-check-also-asks-what-the-owner-page-asks-of-its-record) |
| [`ownerRecord()` / `getOwnerRecord()` / `pageClass()` / `getPageClass()`](../../../packages/panels/src/Resources/RelationManagers/RelationGroup.php) | same four | done | — | — |
| [`resolvedParentRecords()`](../../../packages/panels/src/Resources/RelationManagers/RelationGroup.php), the owner page's ancestors, which the owner checks of `getManagers()` walk | no counterpart: Filament's group asks `canViewForRecord()` alone | done | — | [semantics](has-relation-managers.md#the-registrations-are-read-once-per-request-and-filtered-by-the-record) |
| [`badge()` / `badgeColor()` / `badgeTooltip()` / `icon()` / `iconPosition()`](../../../packages/panels/src/Resources/RelationManagers/RelationGroup.php) and their getters, through support's concerns | `HasBadgeTooltip`, `HasIcon`, `HasIconPosition` and the group's own `badge()` / `badgeColor()` | done | — | — |
| [`tab()` / `getTabComponent()`](../../../packages/panels/src/Resources/RelationManagers/RelationGroup.php) | `tab()` / `getTabComponent()` | done | — | [diverges](#the-badge-is-resolved-before-the-color-and-tooltip-closures-read-it) |
| [`resolveDefaultClosureDependencyForEvaluationBy{Name,Type}()`](../../../packages/panels/src/Resources/RelationManagers/RelationGroup.php) — `$ownerRecord` / `$pageClass` injection | the same two overrides | done | — | — |
| [`RelationManagerConfiguration`](../../../packages/panels/src/Resources/RelationManagers/RelationManagerConfiguration.php) — `$relationManager` + `getProperties()` | [`RelationManagerConfiguration.php`](../../../vendor/filament/filament/src/Resources/RelationManagers/RelationManagerConfiguration.php) | done | — | — |
| `lazyLoadedBadge()` / `isBadgeLazyLoaded()` | `RelationGroup.php` | todo | — | [detail](relation-manager.md#lazy-loaded-tab-badges-are-not-ported-yet) |
| The deprecated `deferBadge()` / `isBadgeDeferred()` | `RelationGroup.php` | skipped | — | [renames.md](../renames.md#a-deprecated-filament-member-is-not-ported) |

## Semantics

### The label may be a message, translated in its getter

`make()` and `label()` take a `TranslatableInterface`, and `getLabel()` keeps returning `string`, translated through the group's own translator before `getTabComponent()` hands it to the tab.
A group built with `new` has no translator, so a message throws a `LogicException` naming the class.

## Divergences

### The two constructor arguments arrive through setters

Filament's `RelationGroup` takes `$label` and `$managers` as constructor arguments and builds through `app(static::class, [...])`.
Every Sylament component is built by `Component::newInstance()` through the container's component locator, which cannot pass constructor arguments, so `make()` follows the shape schemas' [`LiveComponent`](../schemas/live-component.md#the-two-constructor-arguments-arrive-through-setters) and [`Flex`](../schemas/flex.md) already use: `newInstance()`, the two setters, then `configure()`.
The two setters are additions the public `make()` signature hides; `$label` stays **required**, exactly as Filament has it, and `$managers` takes an empty default because a group with none is a well-formed (if useless) object here where Filament would fatal.

Reaching that locator at all takes a service definition, and the group gets an explicit one in [`SylamentPanelsBundle::loadExtension()`](../../../packages/panels/src/SylamentPanelsBundle.php) — `->set(RelationGroup::class)->autowire()->autoconfigure()` — rather than a glob, because it is the only `Component` under `Resources/RelationManagers/` (the other two classes there are a live component and a value object).
Without it `RelationGroup::make()` throws a `LogicException` once the kernel has booted, saying the class is not a registered service ([component.md](../support/component.md#newinstance-routes-every-make-through-a-locator)).
That a closure the group evaluates takes a service is pinned.

### The closure manager list is evaluated; Filament's is returned raw

Filament types `$managers` as `array | Closure`, but the early return in `getManagers()` — taken whenever the owner or the page is missing — hands back `$this->managers` unevaluated, so a closure list leaks a `Closure` where the caller expects an array.
(The filtered path never evaluates it either; it passes the raw value to `array_filter()`.)
Ours evaluates once at the top of the method and filters the result, so both paths answer an array.

### The badge is resolved before the color and tooltip closures read it

Filament's `getTabComponent()` assigns `$badge` inside the *false* arm of a ternary — `->badge($isTabBadgeDeferred ? fn () => … : ($badge = $this->getBadge()))` — and then passes `$badge ?? null` to `badgeColor()` and `badgeTooltip()`.
With a lazy-loaded badge the assignment never runs, so a color closure taking `$badge` receives `null`.
Ours resolves the badge into a variable first and passes it to both, which is what the argument is for.
(The lazy-loaded arm is not ported here either — see the [manager's gap](relation-manager.md#lazy-loaded-tab-badges-are-not-ported-yet).)
