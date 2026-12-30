---
description: The color, icon, icon color and tooltip of a state, as a text column decorates each item of its cell.
ports:
  - vendor/filament/infolists/src/Components/Concerns/HasColor.php
  - vendor/filament/infolists/src/Components/Concerns/HasIcon.php
  - vendor/filament/infolists/src/Components/Concerns/HasIconColor.php
  - vendor/filament/infolists/src/Components/Concerns/HasTooltip.php
  - vendor/filament/tables/src/Columns/Concerns/HasColor.php
  - vendor/filament/tables/src/Columns/Concerns/HasIcon.php
  - vendor/filament/tables/src/Columns/Concerns/HasIconColor.php
  - vendor/filament/tables/src/Columns/Concerns/HasTooltip.php
owns:
  - packages/support/src/Components/Concerns/HasStateColor.php
  - packages/support/src/Components/Concerns/HasStateIcon.php
  - packages/support/src/Components/Concerns/HasStateIconColor.php
  - packages/support/src/Components/Concerns/HasStateTooltip.php
---
# State decorations (support)

[`HasStateColor`](../../../packages/support/src/Components/Concerns/HasStateColor.php), [`HasStateIcon`](../../../packages/support/src/Components/Concerns/HasStateIcon.php), [`HasStateIconColor`](../../../packages/support/src/Components/Concerns/HasStateIconColor.php) and [`HasStateTooltip`](../../../packages/support/src/Components/Concerns/HasStateTooltip.php) decorate a state: each getter takes the value it answers for and [the record it was read off](has-related-record.md).
[`TextColumn`](../tables/text-column.md) composes the first three, [`IconColumn`](../tables/icon-column.md) the first two through [`HasIconItems`](has-state-items.md), and every [`Column`](../tables/column.md) the fourth, through its own `HasTooltip`, which adds the header cell's tooltip.
Infolists' [`Entry`](../infolists/entry.md) composes the fourth as it is, and [`TextEntry`](../infolists/text-entry.md) the first three.
Filament writes the four once for columns and again for entries, and these fold both.
A composing class of the color or icon trait answers `describeForFormatting()`, what a failure message calls it.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`color()` / `colors()` / `getColor()`](../../../packages/support/src/Components/Concerns/HasStateColor.php) | [`HasColor`](../../../vendor/filament/tables/src/Columns/Concerns/HasColor.php) | done | — | [semantics](#the-color-and-icon-maps-resolve-last-match-wins-and-false-suppresses-the-state-contract-fallback) · [semantics](../tables/text-column.md#gray-is-a-color-on-the-item-and-the-absence-of-one-on-the-icon) · [diverges](#an-explicit-true-color-or-icon-throws-where-filament-lets-it-through-and-crashes) · [semantics](has-related-record.md#a-getter-asked-about-an-item-injects-it-and-one-asked-about-none-reads-the-whole-state) · [diverges](#the-state-taking-decorations-are-traits-of-their-own-beside-supports) |
| [`icon()` / `icons()` / `iconPosition()` / `getIcon()` / `getIconPosition()` / `hasIcon()`](../../../packages/support/src/Components/Concerns/HasStateIcon.php) | [`HasIcon`](../../../vendor/filament/tables/src/Columns/Concerns/HasIcon.php) | done | — | [semantics](#the-color-and-icon-maps-resolve-last-match-wins-and-false-suppresses-the-state-contract-fallback) · [diverges](#an-explicit-true-color-or-icon-throws-where-filament-lets-it-through-and-crashes) · [semantics](has-related-record.md#a-getter-asked-about-an-item-injects-it-and-one-asked-about-none-reads-the-whole-state) · [diverges](#an-unknown-icon-position-string-throws) · [diverges](../tables/text-column.md#a-badged-icon-goes-through-the-badges-own-props-and-loses-iconcolor-doing-it) |
| [`iconColor()` / `getIconColor()`](../../../packages/support/src/Components/Concerns/HasStateIconColor.php) | [`HasIconColor`](../../../vendor/filament/tables/src/Columns/Concerns/HasIconColor.php) | done | — | [semantics](../tables/text-column.md#gray-is-a-color-on-the-item-and-the-absence-of-one-on-the-icon) · [diverges](../tables/text-column.md#a-badged-icon-goes-through-the-badges-own-props-and-loses-iconcolor-doing-it) |
| [`tooltip()` / `emptyTooltip()`, their getters and `hasTooltip()`](../../../packages/support/src/Components/Concerns/HasStateTooltip.php) | [`HasTooltip`](../../../vendor/filament/tables/src/Columns/Concerns/HasTooltip.php) | done | — | [diverges](../tables/column.md#a-tooltip-renders-as-a-native-title-and-markup-is-flattened-to-text) · [diverges](#the-state-taking-decorations-are-traits-of-their-own-beside-supports) |

## Semantics

### The color and icon maps resolve last match wins, and `false` suppresses the state-contract fallback

`colors()` and `icons()` walk every entry of the given map on every call, with no `break`, so the last entry that matches wins, not the first.
That includes the bare, numeric-keyed default: `['gray', 'success' => 'published']` does not read as *gray unless published*; the default applies unconditionally at its position in the iteration and is only left standing if nothing declared after it also matches the state.
Reordering the array reorders the result.
A closure that answers the map and a closure that is an entry's condition both receive the value and its related record, so a closure and a literal key of one map answer against the same value, which on a collapsed cell is [the joined string](has-state-items.md#getstateitems-is-the-cells-value-list).

`getColor()` and `getIcon()` add a second rule at the state-contract fallback: an evaluated `false`, whether from a literal `->color(false)` / `->icon(false)`, a closure that returns `false`, or a `colors()` / `icons()` map that resolves to `false`, returns `null` immediately and never reaches the `$state instanceof ColorContract` / `IconContract` check below it.
An unset color or icon, the property's `null` default, *does* reach that check.
So `false` does not mean *no color*, it means *no color, and do not ask the state either*, where leaving the setter uncalled defers to the state's own `getColor()` / `getIcon()`.
The other boolean, `true`, takes neither path: it [throws](#an-explicit-true-color-or-icon-throws-where-filament-lets-it-through-and-crashes).

## Divergences

### The state-taking decorations are traits of their own beside support's

Support's [`HasColor`](../../../packages/support/src/Components/Concerns/HasColor.php), [`HasIcon`](../../../packages/support/src/Components/Concerns/HasIcon.php), [`HasIconColor`](../../../packages/support/src/Components/Concerns/HasIconColor.php) and [`HasTooltip`](../../../packages/support/src/Components/Concerns/HasTooltip.php) decorate a component as a whole: their getters take no state.
Filament splits the same way, giving tables' `Columns\Concerns\` traits the short names of the support ones, and these four carry a `State` in theirs because here both sit in one namespace ([renames.md](../renames.md#renames)).
Widening support's own would change `getColor()` and `getIcon()` for every action, section and notification.

### An explicit `true` color or icon throws, where Filament lets it through and crashes

`color()` / `icon()` accept `bool` in their union, mirroring [`Filament\Tables\Columns\Concerns\HasColor`](../../../vendor/filament/tables/src/Columns/Concerns/HasColor.php) and [`HasIcon`](../../../vendor/filament/tables/src/Columns/Concerns/HasIcon.php) exactly, but only `false` carries meaning, as the sentinel the getters test for.
Filament's own getters declare `string | array | null` / `string | BackedEnum | Htmlable | null` and check only `$color === false`, so an evaluated `true`, which the type accepts, falls through to `filled($color)`, which is `true` for a bare `true`, and the getter returns it: a `TypeError` at the return statement, because `true` is not a member of the declared return type.

Sylament's `getColor()` / `getIcon()` test `$color === true` / `$icon === true` ahead of the `false` check and throw a `LogicException` naming the component, `Color of column [%s] must be a palette name, a shade map, or false; true given.` and the icon equivalent, rather than reaching Filament's uncontrolled `TypeError` and rather than swallowing the mistake into `null`.
This fails fast: a caller who sets `true` meant something else, so the toolkit says so at the point the mistake was made, in a message naming the component.
Every `false` call site keeps its meaning; a `true` call site could never return successfully in Filament either.

### An unknown icon position string throws

Filament's [`HasIcon::getIconPosition()`](../../../vendor/filament/tables/src/Columns/Concerns/HasIcon.php) reads a string through `IconPosition::tryFrom($position) ?? IconPosition::Before`, so `iconPosition('sideways')` draws the icon before the label as if nothing were wrong.
[`getIconPosition()`](../../../packages/support/src/Components/Concerns/HasStateIcon.php) reads it through `IconPosition::from()` instead, so the enum's `ValueError` names the value (`"sideways" is not a valid backing value for enum …IconPosition`) the first time the column is drawn.
An ignored setting reads as done, and a value no position answers to can never take effect.
`'before'`, `'after'`, a blank value, `null` and an `IconPosition` case behave as in Filament.
