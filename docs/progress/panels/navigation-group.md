---
description: 'The sidebar navigation group: label, icon, items, the collapsible pair, the active state, the group built from an enum case and its sidebar and topbar attributes.'
ports:
  - vendor/filament/filament/src/Navigation/NavigationGroup.php
  - vendor/filament/filament/src/Navigation/Concerns/HasExtraSidebarAttributes.php
  - vendor/filament/filament/src/Navigation/Concerns/HasExtraTopbarAttributes.php
owns:
  - packages/panels/src/Navigation/Concerns/
  - packages/panels/src/Navigation/NavigationGroup.php
---
# NavigationGroup (panels)

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`make()` / `label()` / `getLabel()`](../../../packages/panels/src/Navigation/NavigationGroup.php) | [`NavigationGroup.php`](../../../vendor/filament/filament/src/Navigation/NavigationGroup.php) | done | — | [semantics](#a-label-may-be-a-message-translated-in-its-getter) |
| `icon()` / `getIcon()`, through support's [`HasIcon`](../support/has-icon.md) | [`NavigationGroup.php`](../../../vendor/filament/filament/src/Navigation/NavigationGroup.php) | done | — | [semantics](#a-group-with-an-icon-refuses-items-with-icons-of-their-own) |
| [`items()` / `getItems()`](../../../packages/panels/src/Navigation/NavigationGroup.php) | [`NavigationGroup.php`](../../../vendor/filament/filament/src/Navigation/NavigationGroup.php) | done | — | [diverges](#getitems-evaluates-a-closure-where-filament-accepts-an-arrayable) |
| [`collapsed()` / `isCollapsed()`](../../../packages/panels/src/Navigation/NavigationGroup.php) | [`NavigationGroup.php`](../../../vendor/filament/filament/src/Navigation/NavigationGroup.php) | done | — | [diverges](#collapsed-does-not-also-make-the-group-collapsible) |
| [`collapsible()` / `isCollapsible()`](../../../packages/panels/src/Navigation/NavigationGroup.php), with `collapsibleFallback()` | [`NavigationGroup.php`](../../../vendor/filament/filament/src/Navigation/NavigationGroup.php) | done | — | [diverges](#the-panel-collapsible-default-is-stamped-on-the-group-not-read-from-a-facade) |
| [`isActive()`](../../../packages/panels/src/Navigation/NavigationGroup.php) | [`NavigationGroup.php`](../../../vendor/filament/filament/src/Navigation/NavigationGroup.php) | done | — | [diverges](#isactive-skips-hidden-items) |
| [`fromEnum()`](../../../packages/panels/src/Navigation/NavigationGroup.php) | [`NavigationGroup.php`](../../../vendor/filament/filament/src/Navigation/NavigationGroup.php) | done | — | [semantics](#fromenum-reads-a-cases-label-icon-and-collapsed-state-off-its-contracts) · [diverges](#an-enum-case-that-is-a-message-labels-its-group-by-its-translation) |
| [`extraSidebarAttributes()` / `getExtraSidebarAttributes()` / `getExtraSidebarAttributeBag()`](../../../packages/panels/src/Navigation/Concerns/HasExtraSidebarAttributes.php) | [`HasExtraSidebarAttributes.php`](../../../vendor/filament/filament/src/Navigation/Concerns/HasExtraSidebarAttributes.php) | done | — | [semantics](#a-groups-sidebar-attributes-print-on-its-entry-under-its-own-group-label) |
| [`extraTopbarAttributes()` / `getExtraTopbarAttributes()` / `getExtraTopbarAttributeBag()`](../../../packages/panels/src/Navigation/Concerns/HasExtraTopbarAttributes.php) | [`HasExtraTopbarAttributes.php`](../../../vendor/filament/filament/src/Navigation/Concerns/HasExtraTopbarAttributes.php) | done | — | [semantics](#a-groups-topbar-attributes-print-on-its-top-navigation-entry) |

## Semantics

### A label may be a message, translated in its getter

`make()` and `label()` take the human-text union (`string|Markup|Template|TranslatableInterface|Closure`, where Filament types `string|Htmlable|Closure`), and `getLabel()` returns a string, a `Markup` or `null`, a message translated through the group's own translator.
The translated label is what the [sidebar persists a group's collapsed state under](layout-templates.md#sidebar-group-ids-are-positional-not-derived-from-the-label) and what the [panel matches a registered group by](panel.md#the-brand-name-and-a-registered-navigation-group-may-be-messages).

### `fromEnum()` reads a case's label, icon and collapsed state off its contracts

`NavigationGroup::fromEnum($case)` labels the group by support's `HasLabel::getLabel()` (a string, a `Markup` or a message), icons it by `HasIcon::getIcon()`, and sets `collapsed()` and `collapsible()` from the `Collapsible` contract, as Filament's does; a case implementing none of them is labeled by its name.
The panel's [`navigationGroups(MyGroup::class)`](panel-navigation.md#getnavigation-merges-every-source-before-it-sorts-and-buckets) registers one such group per case, keyed by the case name; an enum case an item names without that registration gets its label and icon but not its collapsed state, as in Filament.
Both read the label and icon through the group's `@internal` `labelAndIconFromEnum()`, so the two arms cannot drift; only `fromEnum()` adds the `Collapsible` arm.

### A group's sidebar attributes print on its entry, under its own group label

`extraSidebarAttributes()` replaces the set, or adds to it with `merge: true` (an identical array once), and [`SidebarGroup`](../../../packages/panels/templates/components/SidebarGroup/index.html.twig) prints the result on the group's `<li>` beside the attributes its caller passes, a class or a controller appended.
`data-group-label` is written after them, so a set naming it never replaces the label the sidebar keys the group's collapsed state by.

### A group's topbar attributes print on its top-navigation entry

The group composes Filament's `HasExtraTopbarAttributes` beside `HasExtraSidebarAttributes`, so a group carries both sets from one definition.
[`Topbar`](../../../packages/panels/templates/components/Topbar/index.html.twig) prints the topbar set on the `<li>` that holds a labeled group's dropdown under [top navigation](layout-templates.md#top-navigation-draws-labeled-groups-as-dropdowns-and-loose-items-as-links), where Filament hands it to the dropdown's root; a label-less group renders its items as links and prints none, as Filament's does.

### A group with an icon refuses items with icons of their own

Filament's sidebar group template throws when a group has an icon and one of its visible items has an icon or an active icon, since the two columns of icons would misalign.
`SidebarGroup` asks the group through an `@internal` `assertItemsHaveNoIcons()` before it draws, which throws Filament's `LogicException` (*"Navigation group [Library] has an icon but one or more of its items also have icons."*); a group with an icon over iconless items draws its icon in its label.
Where the group opens as a dropdown, on a collapsible rail or under top navigation, its items draw no icons instead, in the sidebar and in the dropdown alike ([diverges](layout-templates.md#a-group-with-an-icon-draws-its-items-without-icons-wherever-it-opens-as-a-dropdown)).

## Divergences

### `collapsed()` does not also make the group collapsible

Filament's `collapsed()` calls `collapsible()` as a side effect, so `collapsed(false)` — the natural way to say *start expanded* — silently turns the group non-collapsible and the user loses the toggle.
Ours only records the state, and the gate lives in the reader instead: `isCollapsed()` returns `false` whenever `isCollapsible()` is false, which is the behavior the coupling was reaching for without the surprise on the `false` arm.

### An enum case that is a message labels its group by its translation

Filament's `fromEnum()` labels a case that implements no `HasLabel` by its name.
Ours first takes a case that implements Symfony's `TranslatableInterface` as its own label, translated in `getLabel()`, as forms' options read such a case, so an enum of messages needs no `HasLabel` to be translated; the panel's assembly labels an unregistered case the same way.

### `isActive()` skips hidden items

Filament's group `isActive()` returns true for any item whose `isActive()` is true, hidden or not, so a hidden-but-active item lights up a group that shows no active child — a group highlighted for a reason the user cannot see.
Ours skips items that report `isHidden()`, matching what the sidebar actually renders (`SidebarGroup` filters on `item.isVisible`).

### `getItems()` evaluates a `Closure` where Filament accepts an `Arrayable`

Filament types `items(array | Arrayable $items)` and returns the value untouched from `getItems(): array | Arrayable`, leaving callers to iterate either shape.
`Arrayable` is a Laravel contract with no Symfony counterpart, so the arm is translated rather than ported: `items()` takes `array<NavigationItem> | Closure` and `getItems()` evaluates it through the `Invoker`, which additionally makes the item list lazy and able to reach container services — the deferred-collection use Filament's `Arrayable` arm serves, plus request-derived items.
An `Arrayable` object passed here is simply an unsupported type.

### The panel collapsible default is stamped on the group, not read from a facade

Filament's `NavigationGroup::isCollapsible()` falls back to `filament()->hasCollapsibleNavigationGroups()` — a facade reaching the current panel from inside the group.
We have no such global, and passing the panel into every group would make a group unusable without one.
So the direction is inverted: `collapsibleFallback(bool)` is a plain setter that [`Panel::getNavigation()`](panel.md) stamps on each group it assembles, and the group reads its own property.
A group built by hand keeps the `true` default, which is the answer Filament's fallback gives for a panel that never changed the setting.

The setter is deliberately not `bool | Closure`: it carries a value the panel has already evaluated, so a closure arm would only add a second place for the same decision to be made.
`collapsibleFallback()` has no Filament counterpart at all — it is a new method rather than a rename, so it is not a [renames.md](../renames.md) row; a migrating user never types it, because `collapsible()` is still the setter they know.
