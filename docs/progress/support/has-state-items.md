---
description: The item logic of the column kinds, one state read as a list of values and each drawn with its own settings.
ports:
  - vendor/filament/tables/src/Columns/TextColumn.php
owns:
  - packages/support/src/Components/Concerns/HasStateItems.php
  - packages/support/src/Components/Concerns/HasTextItems.php
---
# State items (support)

[`HasStateItems`](../../../packages/support/src/Components/Concerns/HasStateItems.php) reads a state as the list its items are drawn from, and [`HasTextItems`](../../../packages/support/src/Components/Concerns/HasTextItems.php) holds the settings and the item list of text.
They live in support so that a component of any package can draw the items a column draws; [`TextColumn`](../tables/text-column.md) composes the text ones.
A composing class answers `getState()`, and for text also `formatState()` and `describeForFormatting()`, what a failure message calls it.
The partial that loops the items stays with its column.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`getStateItems()` — the value list of text](../../../packages/support/src/Components/Concerns/HasTextItems.php), over [`getWrappedState()`](../../../packages/support/src/Components/Concerns/HasStateItems.php) | — (Sylament-only) | done | — | [semantics](#getstateitems-is-the-cells-value-list) · [diverges](#the-collapsed-join-flattens-a-markup-item-where-filament-keeps-it-raw) · [diverges](#formatstateforitem-throws-for-a-format-result-the-pipeline-cannot-produce) |
| [`badge()` / `bulleted()` / `listWithLineBreaks()` / `limitList()` / `expandableLimitedList()`, their getters and `getStateOverListLimitCount()`](../../../packages/support/src/Components/Concerns/HasTextItems.php) | [`TextColumn`](../../../vendor/filament/tables/src/Columns/TextColumn.php) | done | — | [semantics](#the-collapsed-join-is-filaments-default-not-a-simplification) · [text-column.md](../tables/text-column.md#the-expand-toggles-render-only-where-there-is-something-to-expand) |
| [`size()` / `getSize()` / `getSizeClass()`](../../../packages/support/src/Components/Concerns/HasTextItems.php) | [`TextColumn::size()`](../../../vendor/filament/tables/src/Columns/TextColumn.php) | done | — | [diverges](#getsizeclass-is-sylament-only-and-the-partial-resolves-the-size-twice) |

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
