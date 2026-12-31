---
description: The item logic of the column kinds, one state read as a list of values and each drawn with its own settings.
ports:
  - vendor/filament/tables/src/Columns/ColorColumn.php
  - vendor/filament/tables/src/Columns/IconColumn.php
  - vendor/filament/tables/src/Columns/ImageColumn.php
  - vendor/filament/tables/src/Columns/TextColumn.php
owns:
  - packages/support/src/Components/Concerns/HasColorItems.php
  - packages/support/src/Components/Concerns/HasIconItems.php
  - packages/support/src/Components/Concerns/HasImageItems.php
  - packages/support/src/Components/Concerns/HasStateItems.php
  - packages/support/src/Components/Concerns/HasTextItems.php
---
# State items (support)

[`HasStateItems`](../../../packages/support/src/Components/Concerns/HasStateItems.php) reads a state as the list its items are drawn from, [`HasTextItems`](../../../packages/support/src/Components/Concerns/HasTextItems.php) holds the settings and the item list of text, [`HasIconItems`](../../../packages/support/src/Components/Concerns/HasIconItems.php) those of icons, with the color and icon maps of [state-decorations.md](state-decorations.md) under them, [`HasImageItems`](../../../packages/support/src/Components/Concerns/HasImageItems.php) those of images and [`HasColorItems`](../../../packages/support/src/Components/Concerns/HasColorItems.php) the swatch list of colors.
They live in support so that a component of any package can draw the items a column draws; [`TextColumn`](../tables/text-column.md) and infolists' [`TextEntry`](../infolists/text-entry.md) compose the text ones, [`IconColumn`](../tables/icon-column.md) and [`IconEntry`](../infolists/icon-entry.md) the icon ones, [`ImageColumn`](../tables/image-column.md) and [`ImageEntry`](../infolists/image-entry.md) the image ones, and [`ColorColumn`](../tables/color-column.md) and [`ColorEntry`](../infolists/color-entry.md) the color ones.
A composing class answers `getState()` and `getRelatedRecordsForState()`, which [`HasRelatedRecord`](has-related-record.md) answers for it, and for text also `formatState()`, `getUrl()` and `describeForFormatting()`, what a failure message calls it; for icons `describeForFormatting()`, `getDefaultBooleanIcon()`, `getBooleanIconText()`, `isBooleanState()`, `getUrl()` and `getTooltip()`; for images it also answers `getRelatedRecord()`, `getName()` and `getDefaultImageHeight()`, and for colors the copy getters, `getUrl()` and `getTooltip()`.
The partial that loops the items stays with its column or entry.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`getStateItems()` — the value list of text](../../../packages/support/src/Components/Concerns/HasTextItems.php), over [`getWrappedState()`](../../../packages/support/src/Components/Concerns/HasStateItems.php) | — (Sylament-only) | done | — | [semantics](#getstateitems-is-the-cells-value-list) · [semantics](#a-joined-item-keeps-the-markup-of-each-value-that-has-it) · [diverges](#formatstateforitem-throws-for-a-format-result-the-pipeline-cannot-produce) |
| [`badge()` / `bulleted()` / `listWithLineBreaks()` / `limitList()` / `expandableLimitedList()`, their getters and `getStateOverListLimitCount()`](../../../packages/support/src/Components/Concerns/HasTextItems.php) | [`TextColumn`](../../../vendor/filament/tables/src/Columns/TextColumn.php) | done | — | [semantics](#the-collapsed-join-is-filaments-default-not-a-simplification) · [text-column.md](../tables/text-column.md#the-expand-toggles-render-only-where-there-is-something-to-expand) |
| [`size()` / `getSize()` / `getSizeClass()`](../../../packages/support/src/Components/Concerns/HasTextItems.php) | [`TextColumn::size()`](../../../vendor/filament/tables/src/Columns/TextColumn.php) | done | — | [diverges](#getsizeclass-is-sylament-only-and-the-partial-resolves-the-size-twice) |
| [`disk()` / `getDiskName()` / `getDisk()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) | [`ImageColumn::disk()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | done | — | [diverges](#the-disk-comes-from-the-registry-and-a-new-built-column-throws-for-one) |
| [`visibility()` / `getVisibility()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) | [`ImageColumn::visibility()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | done | — | [diverges](#url-minting-is-the-registrys-and-visibility-defers-to-the-storage) |
| `getCustomVisibility()` | [`ImageColumn::getCustomVisibility()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | skipped | — | [diverges](#url-minting-is-the-registrys-and-visibility-defers-to-the-storage) |
| [`getImageUrl()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) | [`ImageColumn::getImageUrl()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | done | — | [diverges](#url-minting-is-the-registrys-and-visibility-defers-to-the-storage) · [diverges](#every-emitted-url-passes-sanitize_url-the-passthrough-included) |
| [`canResolveStoredFile()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) | — (Sylament-only) | done | — | [semantics](#a-path-can-be-refused-before-the-disk-is-read) |
| [`checkFileExistence()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) | [`ImageColumn::checkFileExistence()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | done | — | [semantics](#turning-the-existence-check-off-does-not-stop-the-visibility-read) |
| [`imageSize()` / `imageHeight()` / `imageWidth()` / `getImageHeight()` / `getImageWidth()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) | [`ImageColumn`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | done | — | — |
| [`getDefaultImageHeight()` — the height a component sets none for](../../../packages/support/src/Components/Concerns/HasImageItems.php), which [the column](../tables/image-column.md) answers | [`ImageColumn`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | done | — | — |
| [`circular()` / `square()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) | [`ImageColumn`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | done | — | [semantics](#square-emits-no-class) |
| [`alt()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) | [`ImageColumn::alt()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | done | — | [semantics](#the-alt-text-may-be-a-message) |
| [`defaultImageUrl()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) | [`ImageColumn::defaultImageUrl()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | done | — | [diverges](#every-emitted-url-passes-sanitize_url-the-passthrough-included) |
| [`stacked()` / `overlap()` / `ring()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) | [`ImageColumn`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | done | — | — |
| [`limitedRemainingTextTooltip()` / `getLimitedRemainingTextTooltip()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) | [`ImageColumn::limitedRemainingTextTooltip()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | done | — | — |
| [`limit()` / `limitedRemainingTextSize()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) + [`limitedRemainingText()` on the column](../../../packages/tables/src/Columns/ImageColumn.php) | [`ImageColumn`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | done | — | [diverges](#a-zero-or-negative-limit-is-unlimited) |
| [`extraImgAttributes()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) | [`ImageColumn::extraImgAttributes()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | in progress | — | [detail](#merging-the-same-img-attribute-array-twice-registers-it-twice) · [semantics](#extra-img-attribute-registrations-merge-defaults-first) |
| [`getStateItems()` / `getStateOverLimitCount()` — the cell's image list](../../../packages/support/src/Components/Concerns/HasImageItems.php) | — (Sylament-only) | done | — | [semantics](#getstateitems-resolves-urls-in-php-not-in-the-template) · [diverges](#a-non-string-state-value-falls-to-the-default-image) |
| [`getLimitedRemainingTextSizeClass()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) | — (Sylament-only) | done | — | [diverges](#the-sy-size-base-css-arm-is-not-ported) |
| [`getStateItems()` — the cell's swatch list](../../../packages/support/src/Components/Concerns/HasColorItems.php) | — (Sylament-only) | done | — | [semantics](#the-copy-values-are-resolved-only-for-a-copyable-swatch) |
| [The sanitized color of a swatch](../../../packages/support/src/Components/Concerns/HasColorItems.php) | [`ColorColumn::toEmbeddedHtml()`](../../../vendor/filament/tables/src/Columns/ColorColumn.php) | done | — | [diverges](#only-a-string-or-a-backed-enums-value-reaches-the-sanitizer) |
| [`boolean()` / `isBoolean()`](../../../packages/support/src/Components/Concerns/HasIconItems.php) | [`IconColumn::boolean()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [semantics](#boolean-reads-the-state-by-php-truthiness) |
| [`true()` / `trueIcon()` / `trueColor()` and their getters](../../../packages/support/src/Components/Concerns/HasIconItems.php) | [`IconColumn::true()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [semantics](#every-true-and-false-setter-turns-the-column-boolean) |
| [`false()` / `falseIcon()` / `falseColor()` and their getters](../../../packages/support/src/Components/Concerns/HasIconItems.php) | [`IconColumn::false()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [semantics](#every-true-and-false-setter-turns-the-column-boolean) |
| [`getIcon()` / `getColor()` — the base getters with the boolean arm under them](../../../packages/support/src/Components/Concerns/HasIconItems.php) | [`IconColumn::getIcon()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [semantics](#a-null-state-is-not-false) |
| [`size()` / `getSize()`](../../../packages/support/src/Components/Concerns/HasIconItems.php) | [`IconColumn::size()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [semantics](#base-is-a-size-that-means-no-size-and-the-default-is-large) · [diverges](#a-size-string-that-names-no-iconsize-case-draws-a-medium-icon) |
| [`listWithLineBreaks()` / `isListWithLineBreaks()`](../../../packages/support/src/Components/Concerns/HasIconItems.php) | [`IconColumn::listWithLineBreaks()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | — |
| [`getStateItems()` — the cell's icon list](../../../packages/support/src/Components/Concerns/HasIconItems.php) | — (Sylament-only) | done | — | [semantics](#an-item-whose-icon-resolves-blank-contributes-nothing-its-name-included) |
| [The screen-reader text alternative beside each icon](../../../packages/support/src/Components/Concerns/HasIconItems.php) | [`IconColumn::toEmbeddedHtml()`](../../../vendor/filament/tables/src/Columns/IconColumn.php) | done | — | [semantics](#the-icon-is-hidden-and-the-span-beside-it-is-the-only-name) |
| [`getDefaultBooleanIcon()` / `getBooleanIconText()` / `isBooleanState()` — what a component says about its boolean arms](../../../packages/support/src/Components/Concerns/HasIconItems.php) | — (Sylament-only) | done | — | [semantics](#the-alias-is-resolved-in-php-and-only-the-icons-have-one) |
| _rest not audited yet_ | — | — | — | — |

## Details

### Merging the same img-attribute array twice registers it twice

Filament's `extraImgAttributes($attributes, merge: true)` returns early when `$attributes` is an array strictly equal to one already in the list ([`ImageColumn.php`](../../../vendor/filament/tables/src/Columns/ImageColumn.php), in `extraImgAttributes()`), and appends every closure registration.
The port appends unconditionally, as support's `extraAttributes()` does ([has-extra-attributes.md](has-extra-attributes.md#merging-the-same-array-twice-registers-it-twice)): replacing, merging and evaluating entries all work, and only the array check is missing.

## Semantics

### `getStateItems()` is the cell's value list

`getStateItems()` is `getFormattedState()`'s per-item successor.
A non-array `Traversable` state, a Doctrine `Collection` or an `ArrayIterator`, is materialized with `iterator_to_array()` first, the same unwrap Filament's own `toEmbeddedHtml()` runs before its `Arr::wrap()` (`$state instanceof Collection`, [`TextColumn.php`](../../../vendor/filament/tables/src/Columns/TextColumn.php)).
[`wrap()`](helpers.md) itself only spreads arrays and leaves anything else, a `Traversable` included, as one item, so this unwrap has to run first; only then does `wrap($state)` turn a scalar into one item and leave an array, native or just materialized, as many.

Three steps then run, in Filament's order.
The **slice** drops everything past `limitList()`'s limit, unless the column both breaks its list onto lines and is `expandableLimitedList()`, the one shape whose extra values have to reach the DOM for the client to reveal ([divergence](../tables/text-column.md#the-expand-toggles-render-only-where-there-is-something-to-expand)).
`getStateOverListLimitCount()` counts what the limit excludes, off the *unsliced* list, and is what the partial's message reads; it is the image items' `getStateOverLimitCount()` under a name that says which limit it means.
The **collapse** then joins what survives ([why that is the default](#the-collapsed-join-is-filaments-default-not-a-simplification)), every value formatted individually and joined with `', '` into a *single* item, unless the column is badged, breaks onto lines (`bulleted()` forces that, `listWithLineBreaks()` asks for it), or is already single-valued.
Each surviving value is finally paired with its formatted content.

One subtlety in that gate: it counts the values **after** the slice, where Filament counts before it.
The two differ only when a limit cuts a multi-value list down to one, and there the port emits that value formatted on its own while Filament emits it through an identity join: the same text either way, but the port's `state` stays the raw value, so a `colors()` map still matches it.

Each entry also carries `relatedRecord`, [the record its value was read off](has-related-record.md), which the partials hand to every getter beside `state`; a template that passes `item.state` alone keeps working, its closures receiving `null`.
The other way round, a column whose own `getStateItems()` answers entries without `relatedRecord`, `url` or `parts` still draws: the text and image partials read a missing record as `null`, and the text partial reads missing `parts` as none and asks `getUrl()` itself about an entry without `url`.

The collapse is why each entry carries `state` and `content` separately rather than one value doing both jobs.
In the per-item branches, `state` is the **raw** value, what `getColor()` / `getIcon()` / `getSize()` would receive if a caller passed it directly, and `content` is `formatState($value)`'s result.
In the collapsed branch there is no raw per-item value left, because collapsing is itself a formatting step, so `state` and `content` are both the same already-joined, already-formatted string and `relatedRecord` is `null`; each value was formatted with its own record before the join.
Links are the exception, as in Filament, whose collapse wraps each value in its own `<a>` before it joins them: `getStateItems()` asks [`getUrl()`](../schemas/can-open-url.md#geturl-answers-by-argument-count-so-a-closures-parameter-name-changes-the-dom) about each value and its record, never about the joined text.
Every entry carries the answer as `url`, save the collapsed one, whose `url` is `null` and whose `parts` list a `{content, url}` pair per value; `parts` is empty on every other entry.
The partial draws the pairs, so each value stays inside its own link and is [escaped unless it is `Markup`](#a-joined-item-keeps-the-markup-of-each-value-that-has-it), and a value whose URL is refused stays in the text unlinked.
Color, icon, icon color, size, weight, font family, tooltip and the copy control belong to the collapsed item and are asked once.
The consequence: a `colors()` / `icons()` map keyed on the column's original per-value identifiers (`colors(['success' => 'symfony'])`) matches those identifiers only while the column is badged or single-valued; once a multi-value cell collapses, its one item's `state` is the joined string (`"symfony, forms"`), which cannot match any per-value key in the map.
Badging a multi-value column is what turns per-value coloring back on.

### A joined item keeps the markup of each value that has it

A value that formatted to [`Markup`](../translations.md#idiom), from `html()`, `markdown()` or a formatter's own answer, stays `Markup` in its pair of `parts`, so the partial prints it as markup, and Twig escapes every other value of the same list.
Filament joins through `e()`, which [passes an `Htmlable` through](../../../vendor/laravel/framework/src/Illuminate/Support/helpers.php) and escapes the rest.
The joined `state` and `content` are plain strings that hold the markup as text: they are what a `color()` closure reads and a copy control copies, and nothing prints them raw.

### The collapsed join is Filament's default, not a simplification

A multi-value state collapses to a single comma-joined item by default ([`TextColumn.php`](../../../vendor/filament/tables/src/Columns/TextColumn.php)); `listWithLineBreaks()` keeps the items as separate lines, `bulleted()` renders them as a `<ul>` with markers, and `limitList()` / `expandableLimitedList()` truncate the set with an expand trigger.
The default is the one a reader mistakes for a missing feature.

A `TextColumn` over `['symfony', 'forms']` renders `symfony, forms` in Filament because `toEmbeddedHtml()` reduces the column's state to one item per list entry *before* any item reaches `formatState()`, so the array `formatState()` itself coerces to JSON is always a single item's own value (a JSON column, say), never the column's whole list.
[`getStateItems()`](#getstateitems-is-the-cells-value-list) makes that same split, so the two coercions never compete: it formats each value on its own and joins the results, and the JSON arm only ever sees a value that is itself an array.
The partial loops the item list, which is why the badged case keeps one element per value while the plain case gets one.

A consumer wanting a *different* join reaches for [`state()`](../tables/has-cell-state.md#state-is-getstateusing-under-another-name), and **not** `formatStateUsing()`.
The two read as interchangeable escape hatches and are not: the item list calls `formatState()` **per value**, so `formatStateUsing(fn (array $state) => implode(' · ', $state))` is handed `'symfony'` and then `'forms'`, never the list, and its `array` hint fails on the first one.
`state(fn ($record) => implode(' · ', $record['tags']))` displaces the column's state *ahead of* the split instead, so `getStateItems()` sees one scalar and emits one item carrying the join the consumer wrote.

### A default image beats the placeholder

The blank branch renders `<p class="sy-ta-placeholder">` and nothing else, but only when there is genuinely nothing to draw.
`defaultImageUrl()` is applied *before* the emptiness test, in [`getStateItems()`](../../../packages/support/src/Components/Concerns/HasImageItems.php), asked once about the blank state and [the record it was read off](has-related-record.md): a blank state with a default image resolves to one item carrying that URL, so the cell renders that image and the placeholder never appears.
Filament's order is the same (`$state = [null]` before the `blank($state)` check), so the two settings are alternatives rather than a fallback chain, and setting both makes the placeholder dead configuration.

### `getStateItems()` resolves URLs in PHP, not in the template

Filament's `toEmbeddedHtml()` wraps, default-substitutes and slices the state inline, then resolves each item's `src` inside a `$formatState` closure the markup calls.
The port puts all of that behind two getters so the partial stays a loop: `getStateItems()` answers one `{url, alt, state, relatedRecord}` entry per value, the one entry a blank state with a default image gets, the limit slice, the `getImageUrl() ?? getDefaultImageUrl()` fallback and the per-item `alt` evaluation included, and `getStateOverLimitCount()` answers the `+N` count.
Both are Sylament-only members with rows in [translations.md's no-Filament-source table](../translations.md#names-with-no-filament-source); the rendered-dimension fallback chain (`imageHeight ?? getDefaultImageHeight()`, width defaulting to the height for a circular or square column) lives in `getExtraTemplateData()`, the house home for exactly that kind of chain; `ImageColumn` answers `2rem` stacked and `2.5rem` otherwise.

### Turning the existence check off does not stop the visibility read

`checkFileExistence(false)` skips only the `fileExists()` probe.
With `visibility()` unset, [the registry's minting](filesystem-registry.md#getfileurl-mints-the-browser-facing-url) still reads each file's own visibility from the storage, one metadata call per image, and reads a visibility it cannot retrieve as private, which gets a temporary URL where the storage can sign one and no URL otherwise.
A column over a storage where per-file calls are expensive (S3) wants both knobs: `checkFileExistence(false)` **and** an explicit `visibility('public')`, which together touch the storage never.

A `FilesystemException` from the probe or from the minting draws the default image, as Filament catches it: a stored path such as `../../up.png`, or one with a control character, is one Flysystem refuses to read, and no value may fail a whole page.
[`hydrateFiles()`](../forms/file-upload.md#hydratefiles-is-not-a-security-boundary) drops such a path likewise.

### `square()` emits no class

Filament's `fi-circular` has a stylesheet rule (`rounded-full`); `fi-square` does not exist, and `isSquare()`'s only effect is width defaulting to the height.
The port mirrors that: `sy-circular` is a class, squareness is geometry.

### Extra img attribute registrations merge defaults-first

`extraImgAttributes(['decoding' => 'async'], merge: true)` after `extraImgAttributes(['loading' => 'lazy'])` yields `['decoding' => 'async', 'loading' => 'lazy']`: the later registration lands *first* and an earlier key wins a collision, because each loop step merges the accumulated bag *into* the new array as Laravel-style defaults.
Filament's own loop ([`getExtraImgAttributes()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php)) produces the identical order, as does support's [`HasExtraAttributes`](has-extra-attributes.md#an-earlier-entry-wins-a-colliding-attribute-and-a-later-entrys-class-tokens-come-first).

### The alt text may be a message

`alt()` takes a message, and `getAlt()` translates it, so the `alt` attribute receives a string.

### A path can be refused before the disk is read

`getImageUrl()` asks `canResolveStoredFile()` after the URL and `data:` arms and before it touches the storage, so a refused path is neither probed nor minted.
[`ImageEntry`](../infolists/image-entry.md#an-image-entry-shows-only-what-the-database-stores-unless-told-otherwise) and [`ImageColumn`](../tables/image-column.md#a-column-signs-what-the-database-stores) each say which paths they refuse.
`getStateItems()` marks a refused item, and both partials draw no `url()` link around it; `defaultImageUrl()`, `alt()` and `tooltip()` still get its value, which may be what a client typed.

### The copy values are resolved only for a copyable swatch

`getStateItems()` evaluates `copyableState`, `copyMessage` and `copyMessageDuration` behind `isCopyable($value)`, so a non-copyable column never runs those closures and the item's three copy keys are `null` rather than the `Copied` / `2000` defaults `CanBeCopied`'s getters would answer.
The keys exist on every item because the partial reads them unconditionally; `copyable` is the flag that decides whether a swatch has a copy control.

`copyableState` falls back to the raw state stringified, so `->copyable()` alone copies the color as written in the record, not the sanitized form.
A value the sanitizer rejects is therefore still copyable, and copies what the record holds, which is what a user clicking a broken swatch wants to see.

### Every `true` and `false` setter turns the column boolean

`trueIcon()`, `trueColor()`, `falseIcon()` and `falseColor()` each open with `$this->boolean()`, so `->trueIcon('heroicons:star')` alone is enough to put the column in boolean mode — and `true()` / `false()`, which are pairs of those two setters, turn it boolean even when both arguments are `null`.
That is Filament's own shape; without it a column that configures a boolean icon renders nothing at all, because `getIcon()` falls through to `null` whenever `isBoolean()` is false.

`boolean()` itself writes `$isBoolean`, a different property from `icon()`'s, so `->boolean(true)` and `->icon(true)` look alike and mean opposite things: the second [throws](state-decorations.md#an-explicit-true-color-or-icon-throws-where-filament-lets-it-through-and-crashes).

### A `null` state is not `false`

`getIcon()` and `getColor()` return `null` for a `null` state item *before* the true/false branch, so a boolean column with a null cell renders no icon rather than the cross.
That is separate from a **blank** state, which never reaches the item loop at all: it takes the placeholder path in the partial.
A nullable boolean field therefore has three renderings, not two: the check, the cross, and nothing.

### `boolean()` reads the state by PHP truthiness

Any value PHP reads as true draws the true icon, so the string `'no'` does, and an item `'0'`, `''` or `0` draws the false one; a `null` item draws nothing, and a blank cell state takes the placeholder path ([a null state is not false](#a-null-state-is-not-false)).
That is Filament's own reading, and it is sound for a boolean state: a Doctrine boolean hydrates to a PHP `bool`, and a driver's `'0'` and `'1'` read correctly.

### `'base'` is a size that means no size, and the default is Large

`getSize()` maps the literal string `'base'` to `null` alongside a blank value, the same dead-string arm [`ImageColumn`](has-state-items.md#the-sy-size-base-css-arm-is-not-ported) carries for its remaining-text size.
The **default** is not applied there: the getter answers `null` for an unconfigured column and the partial resolves `item.size ?? 'lg'`, so an `IconColumn`'s icons are a step larger than a `TextColumn`'s, which fall back to `sm`.

### The alias is resolved in PHP, and only the icons have one

`getTrueIcon()` and `getFalseIcon()` ask [`IconManager`](icon-manager.md) for the alias `getDefaultBooleanIcon()` names, `TablesIconAlias::COLUMNS_ICON_COLUMN_TRUE` / `_FALSE` on `IconColumn`, before falling back to `heroicons:check-circle` / `heroicons:x-circle`, as Filament's getters ask `FilamentIcon::resolve()`, so a consumer's `sylament.icons` override is visible to a closure and to a test reading the getter, not only to the rendered markup that resolving the alias through `sy_generate_icon_html()`'s `alias` argument would reach.
The **colors** have no alias arm at all: `getTrueColor()` and `getFalseColor()` are a literal `'success'` and `'danger'`, exactly as upstream.

The hook names the alias, never the icon, so an override that is an enum case or `Markup` comes back as the manager holds it.
The manager arrives through support's [`HasIconManager`](icon-manager.md#a-component-resolves-its-icons-through-one-trait-and-fails-loudly-without-the-manager) trait, which `HasIconItems` composes, the shape [`Repeater`](../forms/repeater.md) and [`Select`](../forms/select.md) use, so the current panel's `icons()` reach the getters too, and a column built with `new` outside the container throws a `LogicException` naming the setter rather than answering the shipped glyph.

### An item whose icon resolves blank contributes nothing, its name included

`getStateItems()` returns one entry per state value, and an entry whose icon resolves blank carries nothing but its `state`; the partial filters those out before rendering.
So a list column whose `icons()` map covers three of five values renders three icons and, deliberately, three text alternatives: the name is built only for an item that has a glyph to name.
A five-value cell can therefore announce fewer values than it holds, which is Filament's behavior and worth knowing before reading the markup as a bug.

Keeping the dropped entries in the list rather than filtering them in PHP is what makes `items is empty` in the partial mean exactly *the state was blank*, so the placeholder branch and the empty-icon case stay distinguishable.

### The icon is hidden, and the span beside it is the only name

Every icon renders `aria-hidden="true"`, so the `<span class="sy-ta-sr-only">` that follows it is the cell's whole accessible content, and the accessible name of any `<a>` the per-item link arm wraps around it.
The name is chosen by the first arm that answers: the item's tooltip, then on a boolean column the message `getBooleanIconText()` answers, `table.columns.icon.boolean.true` / `false` (*Yes* / *No*) on `IconColumn`, then the state's [`HasLabel`](../../../packages/support/src/Contracts/HasLabel.php) label, then a state that is itself a `TranslatableInterface` (an enum with both keeps its `HasLabel` label), then a backed enum's value, then a `Markup`'s stripped text, then the scalar itself.
The boolean, `HasLabel` and `TranslatableInterface` arms translate through the column's translator, so the alternative is text, never an id ([contracts](contracts.md#text-a-contract-answers-may-be-a-message-which-its-reader-translates)).
The result is stripped of tags and trimmed, so a `Markup` tooltip names the icon with its text rather than its markup, the same flattening the `title` attribute gets.

## Divergences

### `getSizeClass()` is Sylament-only, and the partial resolves the size twice

Filament reads `$size = $this->getSize($stateItem)` into a local at the top of its per-item closure and builds the class from that one value.
The port has no local to read from, so `getSize()` answers the enum-or-string union and `getSizeClass()` turns it into `sy-size-<value>` or passes a custom string through, one of the Sylament-only [`*Class()` getters](../translations.md#names-with-no-filament-source) and the only one among the text items.

The cost is that the partial calls **both**: `getSize()` for the value the `Badge` prop and the icon-size choice need, and `getSizeClass()` for the class, which resolves the size a second time.
So `size(fn ($state) => …)` runs twice per non-badge item where Filament's runs once, invisible for a pure closure and observable for one that counts calls or reads something that moves.

That second call is also what makes `getSizeClass()`'s docblock read as though the template contradicts it.
It says templates never have to type-sniff the enum-vs-string union, and the line above the call does exactly that (`itemSize.value ?? itemSize`), for a different consumer, the raw *value*, which no getter hands over.
Both go away together: a `getExtraTemplateData()` entry resolving the size once per item and passing value and class down would close the double evaluation and leave the docblock true of every line near it, but the hook is per **component**, not per item, and the item loop is the template's.

### `formatStateForItem()` throws for a format result the pipeline cannot produce

`formatStateForItem()` is the private helper every value in `getStateItems()` goes through: it re-tests what `formatState()` returned and throws a `LogicException` naming the component when that is not `string`, `Markup` or `null`.
The throwing arm is **unreachable** against `TextColumn` as it stands, because the pipeline casts before it returns, so those three are the only shapes it produces.

It exists because `formatState()`'s declared return is Filament's `mixed` and PHPStan cannot narrow through it, since `formatStateUsing` is itself `mixed` and `evaluate()`'s generic binds to nothing useful, while `getStateItems()` promises `content: string|Markup|null` in its own array shape.
The choice at that point is a silent cast, an [inline suppression the codebase does not allow](../../../CLAUDE.md), or a runtime check; the check fails fast like the [stringify guard](can-format-state.md#formatstate-throws-for-a-state-it-cannot-stringify) and the [`true` color arm](state-decorations.md#an-explicit-true-color-or-icon-throws-where-filament-lets-it-through-and-crashes), and unlike those two it is proof rather than a policy about user input.
It becomes reachable when a subclass overrides `formatState()`, which is public API, and then it names the component instead of failing inside Twig.

### The disk comes from the registry, and a `new`-built column throws for one

Filament's `getDiskName()` falls back to `config('filament.default_filesystem_disk')` and carries a `'public'`-default-with-`'private'`-visibility → `'local'` swap that only means something against Laravel's disk conventions.
The port asks [`FilesystemRegistry`](filesystem-registry.md) for the default and ships no name swap, the same choice forms' [`BaseFileUpload`](../forms/file-upload.md#disk-names-a-flysystem-storage-and-there-is-no-publiclocal-swap) makes.
The registry arrives by `#[Required]` setter, so a column built with `new` rather than through the container has none: the URL-state arms still work, because nothing touches a disk, and the first *path* state throws a `LogicException` naming the column and the fix.
`getDisk()` memoizes per resolved name, not per instance, because `disk()` may name a closure.

### URL minting is the registry's, and visibility defers to the storage

The path arm of `getImageUrl()` is the existence check (unless turned off), then [`FilesystemRegistry::getFileUrl()`](filesystem-registry.md#getfileurl-mints-the-browser-facing-url), where an unset visibility is read from the storage per file, an unreadable one is read as private, and a private file whose storage cannot mint a temporary URL gets `null` rather than a public link.
Those semantics are [forms' divergence](../forms/file-upload.md#visibility-defers-to-the-storage-and-a-private-file-never-falls-through-to-a-public-url) hoisted to the seam both packages share, replacing Filament's disk-name inference (`getVisibility()`: a `'public'` disk means public, anything else private) with a per-file truth.
`getVisibility()` therefore answers only the configured value, which is what Filament's `getCustomVisibility()` answers, so that getter has nothing left to distinguish and is not ported.
What this column does *not* inherit from Filament: the `now()->endOfHour()` rounding on the expiry, since the registry mints a plain `+N minutes`, and the `Storage::disk()` reach.

### Every emitted URL passes `sanitize_url()`, the passthrough included

Filament returns a URL-shaped state as-is.
Here the passthrough arm, a state `filter_var()` validates or a `data:` prefix, and `getDefaultImageUrl()` both run through [`sanitize_url()`](helpers.md) with `data` added to the allowed schemes (an `<img src>` sink renders a data URI inert, and Filament explicitly supports them), and the registry sanitizes what the storage mints.
So a `javascript:` default image is `null`, and an absolute URL hiding a percent-encoded control character before its query or fragment is refused where Filament would emit it escaped-but-live.
A `javascript:` state takes the passthrough arm only in a form `filter_var()` accepts, such as `javascript://host/…`, which the sanitizer refuses; a bare `javascript:alert(1)` fails `filter_var()` and falls to the disk arm as a path, exactly as in Filament.

### A zero or negative limit is unlimited

Filament computes `$limit && ($stateCount > $limit)`, so `limit(0)` is falsy and slices nothing, and the port's `$limit < 1` gives the same answer.
A negative limit is truthy there, though: Filament counts `$stateCount - $limit` images over the limit and `array_slice($state, 0, $limit)` drops images off the end, so `limit(-1)` over three images draws two and a `+4` chip.
The port treats every limit below one as no limit, so every image renders, because a chip counting more images than the cell holds reads as an accident of PHP truthiness rather than a behavior to keep.

### A non-string state value falls to the default image

`getStateItems()` hands `getImageUrl(?string)` only a filled string; any other value, such as an integer, an entity or an array entry, resolves to the default image, the same picture the blank state gets, because the port's strict types refuse the coercion Filament relies on.
Filament's `$formatState` closure passes any filled value straight to `getImageUrl(?string)` in a file without strict types, so a scalar or a `Stringable` is coerced into a storage path, and any other object or an array throws a `TypeError` inside the render.

### The `sy-size-base` CSS arm is not ported

Filament's stylesheet answers `fi-size-base` beside `fi-size-md`, but its own class emitter turns a `TextSize` case into `fi-size-<value>` and passes any custom string through *bare*, and `TextSize` has no `base` case, so `'base'` renders as the class `base`, which `.fi-size-base` never matches.
The port's `getLimitedRemainingTextSizeClass()` behaves identically (`sy-size-` prefix for enum cases, custom strings as-is), so the dead arm is dropped from [`image-column.css`](../../../packages/tables/assets/src/styles/components/image-column.css): `xs`, `md` and `lg` have rules, and `sm` is the element's base `text-sm`.

### Only a string or a backed enum's value reaches the sanitizer

Filament hands the raw state item to `Str::sanitizeCssColor`, whose closure takes `string|BackedEnum|null`, unwraps a backed enum itself, and is called without strict types, so an `int` or a `Stringable` item is coerced to a string first.
[`sanitize_css_color()`](helpers.md#sanitize_css_color-is-the-second-macro-that-lands-as-a-helper) is typed `?string`, so `getSanitizedColor()` reads `->value` off a `BackedEnum` and hands the sanitizer `null` for every other non-string.
A color held as a backed enum case paints exactly as it does upstream: `Brand = '#4f46e5'` paints, `Brand = 'brand-blue'` is refused and paints nothing, and `Brand = 'brand'` passes as a bare keyword that the swatch is styled and named by and the browser then ignores.
A `Stringable` value object holding `#4f46e5` paints upstream and renders an unpainted, unnamed swatch here; casting a `Stringable` before the sanitizer would close that.

### A size string that names no `IconSize` case draws a medium icon

`getSize()` answers a string `IconSize::tryFrom()` cannot read, such as `'huge'`, as the string itself, as Filament's does, and the partial hands it to support's `sy_generate_icon_html()`, which reads a size string it has no case for as `IconSize::Medium`.
Filament's `generate_icon_html()` takes `?IconSize`, so the same string there is a `TypeError` that fails the cell.
Support's renderer has no custom size class to emit, so it draws the icon at a size its stylesheet has a step for.
