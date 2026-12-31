---
description: The icon column, one colored icon per state value with a screen-reader name, and a boolean mode that renders a check or a cross.
ports:
  - vendor/filament/tables/src/Columns/IconColumn.php
  - vendor/filament/tables/src/View/Components/Columns/IconColumnComponent/IconComponent.php
  - vendor/filament/tables/resources/css/columns/icon.css
owns:
  - packages/tables/assets/src/styles/components/icon-column.css
  - packages/tables/src/Colors/Components/IconColumnComponent/
  - packages/tables/src/Columns/IconColumn.php
  - packages/tables/templates/partials/IconColumn/
---
# IconColumn (tables)

[`Sylament\Tables\Columns\IconColumn`](../../../packages/tables/src/Columns/IconColumn.php) is a [`Column`](column.md) whose cell is icons: one per state value, colored through a policy of its own and named for assistive technology by a screen-reader-only span.
Its icon list, its boolean arms and its size come from support's `HasIconItems`, which has their rows in [has-state-items.md](../support/has-state-items.md); the column answers the icon aliases, the *Yes* / *No* messages and the Doctrine lookup.
Everything [`Column`](column.md) carries, from the name and the state read to the placeholder, the tooltips, the per-item links and the closure injections, is tracked there.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`isBooleanState()` — what an unset `boolean()` answers, off the Doctrine mapping](../../../packages/tables/src/Columns/IconColumn.php) | [`IconColumn::isBoolean()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [diverges](#the-boolean-auto-detect-reads-doctrine-metadata-off-the-tables-record-class) |
| [The boolean defaults — the two icon aliases and `success` / `danger`](../../../packages/tables/src/Twig/TablesIconAlias.php) | [`IconColumn::getTrueIcon()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [semantics](../support/has-state-items.md#the-alias-is-resolved-in-php-and-only-the-icons-have-one) |
| [`icon()` / `icons()` / `iconPosition()` / `color()` / `colors()` — the per-state maps and the state contracts](../../../packages/support/src/Components/Concerns/HasStateIcon.php) | [`Concerns\HasIcon`](../../../vendor/filament/tables/src/Columns/Concerns/HasIcon.php), [`Concerns\HasColor`](../../../vendor/filament/tables/src/Columns/Concerns/HasColor.php) | done | — | [state-decorations.md](../support/state-decorations.md#the-color-and-icon-maps-resolve-last-match-wins-and-false-suppresses-the-state-contract-fallback) · [diverges](../support/state-decorations.md#an-explicit-true-color-or-icon-throws-where-filament-lets-it-through-and-crashes) · [semantics](#iconposition-is-composed-with-hasicon-and-read-only-by-textcolumn) |
| [`wrap()`](../../../packages/support/src/Components/Concerns/CanWrap.php) | [`CanWrap`](../../../vendor/filament/support/src/Concerns/CanWrap.php) | done | — | — |
| [`$template`](../../../packages/tables/src/Columns/IconColumn.php) + [the partial it names](../../../packages/tables/templates/partials/IconColumn/index.html.twig) | [`IconColumn::toEmbeddedHtml()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [diverges](text-column.md#the-cell-renders-a-twig-partial-where-filament-emits-an-embedded-view) |
| [The blank-state placeholder and the empty tooltip](../../../packages/tables/templates/partials/IconColumn/index.html.twig) | [`IconColumn::toEmbeddedHtml()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [column.md](column.md#a-tooltip-renders-as-a-native-title-and-markup-is-flattened-to-text) |
| [The per-item tooltip and the per-item `<a>`](../../../packages/tables/templates/partials/IconColumn/index.html.twig) | [`IconColumn::toEmbeddedHtml()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [can-open-url.md](../schemas/can-open-url.md#geturl-answers-by-argument-count-so-a-closures-parameter-name-changes-the-dom) |
| [`sy-inline`, the alignment class and the wrapper `extraAttributes()`](../../../packages/tables/templates/partials/IconColumn/index.html.twig) | [`IconColumn::toEmbeddedHtml()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | — |
| [`Colors\Components\IconColumnComponent\IconComponent`](../../../packages/tables/src/Colors/Components/IconColumnComponent/IconComponent.php) | [`View/Components/Columns/IconColumnComponent/IconComponent.php`](../../../vendor/filament/tables/src/View/Components/Columns/IconColumnComponent/IconComponent.php) | done | — | [diverges](#the-icon-policy-measures-the-dark-surface-against-gray-900) · [semantics](#the-policy-carries-a-map-and-the-default-gray-contract-at-once) |
| [`icon-column.css`](../../../packages/tables/assets/src/styles/components/icon-column.css) | [`resources/css/columns/icon.css`](../../../vendor/filament/tables/resources/css/columns/icon.css) | done | — | [diverges](color-column.md#the-stacked-on-mobile-rule-has-nothing-to-select) |
| `options()` — the deprecated `icons()` alias | [`IconColumn::options()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | skipped | — | [renames.md](../renames.md#a-deprecated-filament-member-is-not-ported) |

## Blocks

Each block wraps its region inside the region's condition.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `icon_column_placeholder` | [`partials/IconColumn/index.html.twig`](../../../packages/tables/templates/partials/IconColumn/index.html.twig) | The placeholder, while the state is empty and a placeholder is set | `<p class="sy-ta-placeholder">` | no |
| `icon_column_item` | [`partials/IconColumn/index.html.twig`](../../../packages/tables/templates/partials/IconColumn/index.html.twig) | One state item's icon with its text alternative and link | the icon's `<svg>` and its alternative, or the `<a>` around them | no |

## Semantics

### `iconPosition()` is composed with `HasIcon` and read only by `TextColumn`

Filament's `HasIcon` carries `iconPosition()`, and `IconColumn` composes it, but only `TextColumn` reads it: an icon-only cell has nothing to position the icon against.
The setter stands so code written for Filament runs, and the row stays done.

### The policy carries a map and the default-gray contract at once

`IconColumnComponent\IconComponent` implements **both** `HasColor` and `HasDefaultGrayColor` and returns a non-empty map, a shape neither of the text column's policies has.
`HasDefaultGrayColor` means `->color('gray')` emits nothing at all, so `icon-column.css`'s own `text-gray-400 dark:text-gray-500` stands; every other palette emits the two carriers plus the shade classes that set `--sy-text` and `--sy-dark-text`, which the `&.sy-color` branch reads.
Contrast that with the text column, where [`gray` is a visible color on the item and the absence of one on the icon](text-column.md#gray-is-a-color-on-the-item-and-the-absence-of-one-on-the-icon): there the both-contracts policy resolves an *empty* map, because the stylesheet picks the shade off the palette swap.
Here the shade is resolved, because the icons are the cell's only content and owe their surface a measured ratio.

## Divergences

### The boolean auto-detect reads Doctrine metadata off the table's record class

Filament's `isBoolean()` probes the **bound record** (`$record instanceof Model && $record->hasCast($name, ['bool', 'boolean'])`) and assigns the answer back onto `$this->isBoolean`, the same property `boolean()` writes.
Eloquent's `$casts` map has no Doctrine twin at the attribute level, so the port asks the mapping instead: `ClassMetadata::getTypeOfField($name) === 'boolean'` over [`Table::getRecordClass()`](table.md) and `getQueryEntityManager()`, memoized in a private field rather than over the configuration property.

The probe reads `$this->table` rather than [`getTable()`](column.md#gettable-refuses-without-filaments-three-source-chain), because the getter throws for an unmounted column and `isBoolean()` has to *answer* for one: `IconColumn::make('flag')` built outside a table is not boolean, and it is not an error.

Three consequences.
The answer is a property of the **column**, not of the first row that happened to render, so a heterogeneous record set cannot make one row decide for the rest.
An explicit `boolean(false)` still wins, because the detection runs only when `$isBoolean` is blank and `false` is not blank.
And on the `records()` lane there is no mapping to ask, so the detection answers `false` and `boolean()` becomes explicit, which is Filament's own behavior for a record that is not a `Model`.

The probe reads a **field** name, so a dotted path (`author.isActive`) is not auto-detected; call `boolean()` for one.
Filament's `hasCast()` has the same limit for the same reason.

### The icon policy measures the dark surface against `gray-900`

Filament resolves the `dark:text` slot against `$gray[800]`; this one resolves it against `$gray[900]`, because the shipped table chrome paints `bg-white dark:bg-gray-900`.
It is the identical correction [`TextColumnComponent\ItemComponent`](text-column.md#the-item-policy-measures-the-dark-surface-against-gray-900) makes, with the same reasoning: measuring against a surface the toolkit never paints understates the contrast of every dark cell.

Both slots resolve at `Color::WCAG_AA_NON_TEXT` (3.0), which is Filament's choice and the right one: an icon is a non-text element, and it is the only content the cell has.
