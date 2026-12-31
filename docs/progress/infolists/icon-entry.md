---
description: The icon entry, a value or a list of values drawn as colored icons with a screen-reader name, and a boolean mode that draws a check or a cross.
ports:
  - vendor/filament/infolists/src/Components/IconEntry.php
  - vendor/filament/infolists/src/View/InfolistsIconAlias.php
  - vendor/filament/infolists/src/View/Components/IconEntryComponent/
  - vendor/filament/infolists/resources/css/components/icon.css
owns:
  - packages/infolists/assets/src/styles/components/icon-entry.css
  - packages/infolists/src/Colors/Components/IconEntryComponent/
  - packages/infolists/src/Components/IconEntry.php
  - packages/infolists/src/Twig/InfolistsIconAlias.php
  - packages/infolists/templates/partials/IconEntry/
---
# IconEntry (infolists)

[`Sylament\Infolists\Components\IconEntry`](../../../packages/infolists/src/Components/IconEntry.php) is an [`Entry`](entry.md) that shows its state as icons, one per value.
Its icon list, its boolean arms and its size come from support's `HasIconItems`, which has their rows in [has-state-items.md](../support/has-state-items.md), as [`IconColumn`](../tables/icon-column.md)'s do; the entry answers the icon aliases, the *Yes* / *No* messages and the Doctrine lookup.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`$template`](../../../packages/infolists/src/Components/IconEntry.php) + [the partial it names](../../../packages/infolists/templates/partials/IconEntry/index.html.twig) | [`IconEntry::toEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/IconEntry.php) | done | — | [diverges](text-entry.md#the-partial-draws-the-columns-shape) |
| `boolean()`, `true()`, `false()`, `trueIcon()`, `trueColor()`, `falseIcon()`, `falseColor()`, `size()`, `listWithLineBreaks()` and their getters | [`IconEntry`](../../../vendor/filament/infolists/src/Components/IconEntry.php) | done | — | [has-state-items.md](../support/has-state-items.md) |
| `icon()`, `icons()`, `color()`, `colors()`, `tooltip()` and `url()` per value | [`Concerns\HasIcon`](../../../vendor/filament/infolists/src/Components/Concerns/HasIcon.php), [`Concerns\HasColor`](../../../vendor/filament/infolists/src/Components/Concerns/HasColor.php) | done | — | [state-decorations.md](../support/state-decorations.md) |
| [`isBooleanState()`: what an unset `boolean()` answers](../../../packages/infolists/src/Components/IconEntry.php) | [`IconEntry::isBoolean()`](../../../vendor/filament/infolists/src/Components/IconEntry.php) | done | — | [diverges](#the-boolean-auto-detect-reads-doctrine-metadata-off-the-record-the-value-is-read-off) |
| [The screen-reader text beside each icon](../../../packages/infolists/src/Components/IconEntry.php) | [`IconEntry::toEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/IconEntry.php) | done | — | [has-state-items.md](../support/has-state-items.md#the-icon-is-hidden-and-the-span-beside-it-is-the-only-name) · [semantics](#an-enum-with-a-null-label-is-named-by-its-value) |
| `tooltip()` shown on hover | [`IconEntry::toEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/IconEntry.php) | done | — | [diverges](#an-elements-title-carries-an-icons-tooltip) |
| [`canWrapByDefault()`](../../../packages/infolists/src/Components/IconEntry.php) and `wrap()` | [`IconEntry::canWrapByDefault()`](../../../vendor/filament/infolists/src/Components/IconEntry.php) | done | — | — |
| [`InfolistsIconAlias`](../../../packages/infolists/src/Twig/InfolistsIconAlias.php): the two boolean icons | [`View/InfolistsIconAlias.php`](../../../vendor/filament/infolists/src/View/InfolistsIconAlias.php) | done | — | — |
| [`IconComponent`](../../../packages/infolists/src/Colors/Components/IconEntryComponent/IconComponent.php): the color policy of an icon | [`View/Components/IconEntryComponent`](../../../vendor/filament/infolists/src/View/Components/IconEntryComponent) | done | — | [diverges](#the-icon-policy-measures-the-dark-surface-against-gray-900) |
| [`icon-entry.css`](../../../packages/infolists/assets/src/styles/components/icon-entry.css) | [`components/icon.css`](../../../vendor/filament/infolists/resources/css/components/icon.css) | done | — | — |

## Blocks

Each block wraps its region inside the region's condition.
An application overrides one in `templates/bundles/SylamentInfolistsBundle/partials/IconEntry/index.html.twig`.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `icon_entry_placeholder` | [`partials/IconEntry/index.html.twig`](../../../packages/infolists/templates/partials/IconEntry/index.html.twig) | The placeholder, while the state is blank and a placeholder is set | `<p class="sy-in-placeholder">` | yes |
| `icon_entry_item` | [`partials/IconEntry/index.html.twig`](../../../packages/infolists/templates/partials/IconEntry/index.html.twig) | One value's icon with its screen-reader text, tooltip and link | the icon's `<svg>` and its text, or the `<a>` or `<span>` around them | yes |

## Semantics

### An enum with a null label is named by its value

A backed enum that implements `HasLabel` and answers `null` names its icon by the backing value, as in Filament's entry.
Filament's column leaves such an icon without a name, and so does [`IconColumn`](../tables/icon-column.md).

## Divergences

### The boolean auto-detect reads Doctrine metadata off the record the value is read off

Filament asks `$record->hasCast($this->getName(), ['bool', 'boolean'])` of the record the entry stands on, by the entry's name, and keeps the first answer on the entry.
The port asks the mapping of the class of the record the value is read off for the type of the field of that name, through the manager that maps the class.
So an item of a list that is an array, a layout over an array and a `state()` of the entry's own answer `false` until `boolean()`, where Filament asks the record further out, whose field of that name says nothing about the value shown.
An array, an object no manager maps and an application without Doctrine answer `false`, so a DTO's `bool` draws nothing until `boolean()`.
The answer is kept by record class, so an entry drawn for records of two classes answers each by its own mapping.

### An element's `title` carries an icon's tooltip

Filament binds a tooltip script to the `<svg>`; here a tooltip is a `title` attribute, which a browser shows on no SVG element.
So the item's `<a>` carries it, or a `<span>` drawn around the icon for the tooltip alone, and the stylesheet paints an icon inside either.
The screen-reader text beside the icon stays the item's one name.
[`IconColumn`](../tables/icon-column.md) puts its `title` on the `<svg>`, so the markup of the two differs here.

### The icon policy measures the dark surface against `gray-900`

Filament's [`IconComponent`](../../../vendor/filament/infolists/src/View/Components/IconEntryComponent/IconComponent.php) measures the dark shade against `gray-800`.
The port measures against `gray-900`, the surface an entry stands on, as [the column's icon policy](../tables/icon-column.md#the-icon-policy-measures-the-dark-surface-against-gray-900) does.
