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
Everything [`Column`](column.md) carries, from the name and the state read to the placeholder, the tooltips, the per-item links and the closure injections, is tracked there.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`boolean()` / `isBoolean()`](../../../packages/tables/src/Columns/IconColumn.php) | [`IconColumn::boolean()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [diverges](#the-boolean-auto-detect-reads-doctrine-metadata-off-the-tables-record-class) · [semantics](#boolean-reads-the-state-by-php-truthiness) |
| [`true()` / `trueIcon()` / `trueColor()` and their getters](../../../packages/tables/src/Columns/IconColumn.php) | [`IconColumn::true()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [semantics](#every-true-and-false-setter-turns-the-column-boolean) |
| [`false()` / `falseIcon()` / `falseColor()` and their getters](../../../packages/tables/src/Columns/IconColumn.php) | [`IconColumn::false()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [semantics](#every-true-and-false-setter-turns-the-column-boolean) |
| [The boolean defaults — the two icon aliases and `success` / `danger`](../../../packages/tables/src/Twig/TablesIconAlias.php) | [`IconColumn::getTrueIcon()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [semantics](#the-alias-is-resolved-in-php-and-only-the-icons-have-one) |
| [`getIcon()` / `getColor()` — the base getters with the boolean arm under them](../../../packages/tables/src/Columns/IconColumn.php) | [`IconColumn::getIcon()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [semantics](#a-null-state-is-not-false) |
| [`icon()` / `icons()` / `iconPosition()` / `color()` / `colors()` — the per-state maps and the state contracts](../../../packages/support/src/Components/Concerns/HasStateIcon.php) | [`Concerns\HasIcon`](../../../vendor/filament/tables/src/Columns/Concerns/HasIcon.php), [`Concerns\HasColor`](../../../vendor/filament/tables/src/Columns/Concerns/HasColor.php) | done | — | [state-decorations.md](../support/state-decorations.md#the-color-and-icon-maps-resolve-last-match-wins-and-false-suppresses-the-state-contract-fallback) · [diverges](../support/state-decorations.md#an-explicit-true-color-or-icon-throws-where-filament-lets-it-through-and-crashes) · [semantics](#iconposition-is-composed-with-hasicon-and-read-only-by-textcolumn) |
| [`size()` / `getSize()`](../../../packages/tables/src/Columns/IconColumn.php) | [`IconColumn::size()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [semantics](#base-is-a-size-that-means-no-size-and-the-default-is-large) · [diverges](#a-size-string-that-names-no-iconsize-case-draws-a-medium-icon) |
| [`listWithLineBreaks()` / `isListWithLineBreaks()`](../../../packages/tables/src/Columns/IconColumn.php) | [`IconColumn::listWithLineBreaks()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | — |
| [`wrap()`](../../../packages/support/src/Components/Concerns/CanWrap.php) | [`CanWrap`](../../../vendor/filament/support/src/Concerns/CanWrap.php) | done | — | — |
| [`getStateItems()` — the cell's icon list](../../../packages/tables/src/Columns/IconColumn.php) | — (Sylament-only) | done | — | [semantics](#an-item-whose-icon-resolves-blank-contributes-nothing-its-name-included) |
| [The screen-reader text alternative beside each icon](../../../packages/tables/src/Columns/IconColumn.php) | [`IconColumn::toEmbeddedHtml()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [semantics](#the-icon-is-hidden-and-the-span-beside-it-is-the-only-name) |
| [`$template`](../../../packages/tables/src/Columns/IconColumn.php) + [the partial it names](../../../packages/tables/templates/partials/IconColumn/index.html.twig) | [`IconColumn::toEmbeddedHtml()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [diverges](text-column.md#the-cell-renders-a-twig-partial-where-filament-emits-an-embedded-view) |
| [The blank-state placeholder and the empty tooltip](../../../packages/tables/templates/partials/IconColumn/index.html.twig) | [`IconColumn::toEmbeddedHtml()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [column.md](column.md#a-tooltip-renders-as-a-native-title-and-markup-is-flattened-to-text) |
| [The per-item tooltip and the per-item `<a>`](../../../packages/tables/templates/partials/IconColumn/index.html.twig) | [`IconColumn::toEmbeddedHtml()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [column.md](../schemas/can-open-url.md#geturl-answers-by-argument-count-so-a-closures-parameter-name-changes-the-dom) |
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

### Every `true` and `false` setter turns the column boolean

`trueIcon()`, `trueColor()`, `falseIcon()` and `falseColor()` each open with `$this->boolean()`, so `->trueIcon('heroicons:star')` alone is enough to put the column in boolean mode — and `true()` / `false()`, which are pairs of those two setters, turn it boolean even when both arguments are `null`.
That is Filament's own shape; without it a column that configures a boolean icon renders nothing at all, because `getIcon()` falls through to `null` whenever `isBoolean()` is false.

`boolean()` itself writes `$isBoolean`, a different property from `icon()`'s, so `->boolean(true)` and `->icon(true)` look alike and mean opposite things: the second [throws](../support/state-decorations.md#an-explicit-true-color-or-icon-throws-where-filament-lets-it-through-and-crashes).

### A `null` state is not `false`

`getIcon()` and `getColor()` return `null` for a `null` state item *before* the true/false branch, so a boolean column with a null cell renders no icon rather than the cross.
That is separate from a **blank** state, which never reaches the item loop at all: it takes the placeholder path in the partial.
A nullable boolean field therefore has three renderings, not two: the check, the cross, and nothing.

### `boolean()` reads the state by PHP truthiness

Any value PHP reads as true draws the true icon, so the string `'no'` does, and an item `'0'`, `''` or `0` draws the false one; a `null` item draws nothing, and a blank cell state takes the placeholder path ([a null state is not false](#a-null-state-is-not-false)).
That is Filament's own reading, and it is sound for a boolean state: a Doctrine boolean hydrates to a PHP `bool`, and a driver's `'0'` and `'1'` read correctly.

### `'base'` is a size that means no size, and the default is Large

`getSize()` maps the literal string `'base'` to `null` alongside a blank value, the same dead-string arm [`ImageColumn`](../support/has-state-items.md#the-sy-size-base-css-arm-is-not-ported) carries for its remaining-text size.
The **default** is not applied there: the getter answers `null` for an unconfigured column and the partial resolves `item.size ?? 'lg'`, so an `IconColumn`'s icons are a step larger than a `TextColumn`'s, which fall back to `sm`.

### `iconPosition()` is composed with `HasIcon` and read only by `TextColumn`

Filament's `HasIcon` carries `iconPosition()`, and `IconColumn` composes it, but only `TextColumn` reads it: an icon-only cell has nothing to position the icon against.
The setter stands so code written for Filament runs, and the row stays done.

### The alias is resolved in PHP, and only the icons have one

`getTrueIcon()` and `getFalseIcon()` ask [`IconManager`](../support/icon-manager.md) for `TablesIconAlias::COLUMNS_ICON_COLUMN_TRUE` / `_FALSE` before falling back to `heroicons:check-circle` / `heroicons:x-circle`, as Filament's getters ask `FilamentIcon::resolve()`, so a consumer's `sylament.icons` override is visible to a closure and to a test reading the getter, not only to the rendered markup that resolving the alias through `sy_generate_icon_html()`'s `alias` argument would reach.
The **colors** have no alias arm at all: `getTrueColor()` and `getFalseColor()` are a literal `'success'` and `'danger'`, exactly as upstream.

The manager arrives through support's [`HasIconManager`](../support/icon-manager.md#a-component-resolves-its-icons-through-one-trait-and-fails-loudly-without-the-manager) trait, the shape [`Repeater`](../forms/repeater.md) and [`Select`](../forms/select.md) use, so the current panel's `icons()` reach the getters too, and a column built with `new` outside the container throws a `LogicException` naming the setter rather than answering the shipped glyph.

### An item whose icon resolves blank contributes nothing, its name included

`getStateItems()` returns one entry per state value, and an entry whose icon resolves blank carries nothing but its `state`; the partial filters those out before rendering.
So a list column whose `icons()` map covers three of five values renders three icons and, deliberately, three text alternatives: the name is built only for an item that has a glyph to name.
A five-value cell can therefore announce fewer values than it holds, which is Filament's behavior and worth knowing before reading the markup as a bug.

Keeping the dropped entries in the list rather than filtering them in PHP is what makes `items is empty` in the partial mean exactly *the state was blank*, so the placeholder branch and the empty-icon case stay distinguishable.

### The icon is hidden, and the span beside it is the only name

Every icon renders `aria-hidden="true"`, so the `<span class="sy-ta-sr-only">` that follows it is the cell's whole accessible content, and the accessible name of any `<a>` the per-item link arm wraps around it.
The name is chosen by the first arm that answers: the item's tooltip, then the `table.columns.icon.boolean.true` / `false` messages (*Yes* / *No*) on a boolean column, then the state's [`HasLabel`](../../../packages/support/src/Contracts/HasLabel.php) label, then a state that is itself a `TranslatableInterface` (an enum with both keeps its `HasLabel` label), then a backed enum's value, then a `Markup`'s stripped text, then the scalar itself.
The boolean, `HasLabel` and `TranslatableInterface` arms translate through the column's translator, so the alternative is text, never an id ([contracts](../support/contracts.md#text-a-contract-answers-may-be-a-message-which-its-reader-translates)).
The result is stripped of tags and trimmed, so a `Markup` tooltip names the icon with its text rather than its markup, the same flattening the `title` attribute gets.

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

### A size string that names no `IconSize` case draws a medium icon

`getSize()` answers a string `IconSize::tryFrom()` cannot read, such as `'huge'`, as the string itself, as Filament's does, and the partial hands it to support's `sy_generate_icon_html()`, which reads a size string it has no case for as `IconSize::Medium`.
Filament's `generate_icon_html()` takes `?IconSize`, so the same string there is a `TypeError` that fails the cell.
Support's renderer has no custom size class to emit, so it draws the icon at a size its stylesheet has a step for.
