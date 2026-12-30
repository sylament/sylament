---
description: The item logic of the column kinds, one state read as a list of values and each drawn with its own settings.
ports:
  - vendor/filament/tables/src/Columns/ColorColumn.php
  - vendor/filament/tables/src/Columns/ImageColumn.php
  - vendor/filament/tables/src/Columns/TextColumn.php
owns:
  - packages/support/src/Components/Concerns/HasColorItems.php
  - packages/support/src/Components/Concerns/HasImageItems.php
  - packages/support/src/Components/Concerns/HasStateItems.php
  - packages/support/src/Components/Concerns/HasTextItems.php
---
# State items (support)

[`HasStateItems`](../../../packages/support/src/Components/Concerns/HasStateItems.php) reads a state as the list its items are drawn from, [`HasTextItems`](../../../packages/support/src/Components/Concerns/HasTextItems.php) holds the settings and the item list of text, [`HasImageItems`](../../../packages/support/src/Components/Concerns/HasImageItems.php) those of images and [`HasColorItems`](../../../packages/support/src/Components/Concerns/HasColorItems.php) the swatch list of colors.
They live in support so that a component of any package can draw the items a column draws; [`TextColumn`](../tables/text-column.md) composes the text ones, [`ImageColumn`](../tables/image-column.md) the image ones and [`ColorColumn`](../tables/color-column.md) the color ones.
A composing class answers `getState()`, and for text also `formatState()` and `describeForFormatting()`, what a failure message calls it; for images it also answers `getName()` and `getDefaultImageHeight()`, and for colors the copy getters, `getUrl()` and `getTooltip()`.
The partial that loops the items stays with its column.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`getStateItems()` — the value list of text](../../../packages/support/src/Components/Concerns/HasTextItems.php), over [`getWrappedState()`](../../../packages/support/src/Components/Concerns/HasStateItems.php) | — (Sylament-only) | done | — | [semantics](#getstateitems-is-the-cells-value-list) · [diverges](#the-collapsed-join-flattens-a-markup-item-where-filament-keeps-it-raw) · [diverges](#formatstateforitem-throws-for-a-format-result-the-pipeline-cannot-produce) |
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
| [`limit()` / `limitedRemainingText()` / `limitedRemainingTextSize()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) | [`ImageColumn`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | done | — | [diverges](#a-zero-or-negative-limit-is-unlimited) |
| [`extraImgAttributes()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) | [`ImageColumn::extraImgAttributes()`](../../../vendor/filament/tables/src/Columns/ImageColumn.php) | in progress | — | [detail](#merging-the-same-img-attribute-array-twice-registers-it-twice) · [semantics](#extra-img-attribute-registrations-merge-defaults-first) |
| [`getStateItems()` / `getStateOverLimitCount()` — the cell's image list](../../../packages/support/src/Components/Concerns/HasImageItems.php) | — (Sylament-only) | done | — | [semantics](#getstateitems-resolves-urls-in-php-not-in-the-template) · [diverges](#a-non-string-state-value-falls-to-the-default-image) |
| [`getLimitedRemainingTextSizeClass()`](../../../packages/support/src/Components/Concerns/HasImageItems.php) | — (Sylament-only) | done | — | [diverges](#the-sy-size-base-css-arm-is-not-ported) |
| [`getStateItems()` — the cell's swatch list](../../../packages/support/src/Components/Concerns/HasColorItems.php) | — (Sylament-only) | done | — | [semantics](#the-copy-values-are-resolved-only-for-a-copyable-swatch) |
| [The sanitized color of a swatch](../../../packages/support/src/Components/Concerns/HasColorItems.php) | [`ColorColumn::toEmbeddedHtml()`](../../../vendor/filament/tables/src/Columns/ColorColumn.php) | done | — | [diverges](#only-a-string-or-a-backed-enums-value-reaches-the-sanitizer) |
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

The collapse is why each entry carries `state` and `content` separately rather than one value doing both jobs.
In the per-item branches, `state` is the **raw** value, what `getColor()` / `getIcon()` / `getSize()` would receive if a caller passed it directly, and `content` is `formatState($value)`'s result.
In the collapsed branch there is no raw per-item value left, because collapsing is itself a formatting step, so `state` and `content` are both the same already-joined, already-formatted string.
The consequence: a `colors()` / `icons()` map keyed on the column's original per-value identifiers (`colors(['success' => 'symfony'])`) matches those identifiers only while the column is badged or single-valued; once a multi-value cell collapses, its one item's `state` is the joined string (`"symfony, forms"`), which cannot match any per-value key in the map.
Badging a multi-value column is what turns per-value coloring back on.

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
`defaultImageUrl()` is applied *before* the emptiness test, in [`getStateItems()`](../../../packages/support/src/Components/Concerns/HasImageItems.php): a blank state with a default image resolves to one item carrying that URL, so the cell renders that image and the placeholder never appears.
Filament's order is the same (`$state = [null]` before the `blank($state)` check), so the two settings are alternatives rather than a fallback chain, and setting both makes the placeholder dead configuration.

### `getStateItems()` resolves URLs in PHP, not in the template

Filament's `toEmbeddedHtml()` wraps, default-substitutes and slices the state inline, then resolves each item's `src` inside a `$formatState` closure the markup calls.
The port puts all of that behind two getters so the partial stays a loop: `getStateItems()` answers one `{url, alt, state}` entry per value, the blank-state-with-default `[null]` substitution, the limit slice, the `getImageUrl() ?? defaultImageUrl` fallback and the per-item `alt` evaluation included, and `getStateOverLimitCount()` answers the `+N` count.
Both are Sylament-only members with rows in [translations.md's no-Filament-source table](../translations.md#names-with-no-filament-source); the rendered-dimension fallback chain (`imageHeight ?? getDefaultImageHeight()`, width defaulting to the height for a circular or square column) lives in `getExtraTemplateData()`, the house home for exactly that kind of chain; `ImageColumn` answers `2rem` stacked and `2.5rem` otherwise.

### Turning the existence check off does not stop the visibility read

`checkFileExistence(false)` skips only the `fileExists()` probe.
With `visibility()` unset, [the registry's minting](filesystem-registry.md#getfileurl-mints-the-browser-facing-url) still reads each file's own visibility from the storage, one metadata call per image, and reads a visibility it cannot retrieve as private, which gets a temporary URL where the storage can sign one and no URL otherwise.
A column over a storage where per-file calls are expensive (S3) wants both knobs: `checkFileExistence(false)` **and** an explicit `visibility('public')`, which together touch the storage never.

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
`ImageColumn` accepts every path, because a column reads the server's records; a component whose state a client can write refuses a path it did not store.

### The copy values are resolved only for a copyable swatch

`getStateItems()` evaluates `copyableState`, `copyMessage` and `copyMessageDuration` behind `isCopyable($value)`, so a non-copyable column never runs those closures and the item's three copy keys are `null` rather than the `Copied` / `2000` defaults `CanBeCopied`'s getters would answer.
The keys exist on every item because the partial reads them unconditionally; `copyable` is the flag that decides whether a swatch has a copy control.

`copyableState` falls back to the raw state stringified, so `->copyable()` alone copies the color as written in the record, not the sanitized form.
A value the sanitizer rejects is therefore still copyable, and copies what the record holds, which is what a user clicking a broken swatch wants to see.

## Divergences

### The collapsed join flattens a `Markup` item, where Filament keeps it raw

`getStateItems()`' collapse branch maps `(string) $this->formatStateForItem($value)` over the values and joins the results, so an item that formatted to [`Markup`](../translations.md#idiom) contributes its raw HTML to a **plain** string, and the template escapes plain content, so that item's markup renders as visible tags.
Filament joins through its `$formatState` closure, whose `e()` call [passes an `Htmlable` through with `toHtml()`](../../../vendor/laravel/framework/src/Illuminate/Support/helpers.php) and escapes everything else, then echoes the joined result raw, so the markup survives the collapse there.

The direction is the safe one, and that is why it is not treated as a bug: the port over-escapes rather than emitting unreviewed HTML, and the per-item branch is unaffected, since a badged or single-valued cell keeps `Markup` as `Markup` in `content` and renders it raw.
What is inconsistent is that the *same* format callback returns raw markup on a badged column and escaped text on the collapsed one beside it.
Closing it means deciding escaping per item inside the join and wrapping the result in `Markup`, precisely what [`affixState()`](can-format-state.md#a-markup-state-skips-truncation-and-affixing-escapes-whichever-side-is-not-already-markup) does for one value.

### `getSizeClass()` is Sylament-only, and the partial resolves the size twice

Filament reads `$size = $this->getSize($stateItem)` into a local at the top of its per-item closure and builds the class from that one value.
The port has no local to read from, so `getSize()` answers the enum-or-string union and `getSizeClass()` turns it into `sy-size-<value>` or passes a custom string through, one of the Sylament-only [`*Class()` getters](../translations.md#names-with-no-filament-source) and the only one among the text items.

The cost is that the partial calls **both**: `getSize(item.state)` for the value the `Badge` prop and the icon-size choice need, and `getSizeClass(item.state)` for the class, which resolves the size a second time.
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
So a `javascript:` default image is `null`, and an absolute URL hiding a percent-encoded control character is refused where Filament would emit it escaped-but-live.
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
