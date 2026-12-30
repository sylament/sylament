---
description: The item a component's closure is asked about, the value being drawn, and the record that value was read off.
ports:
  - vendor/filament/support/src/Concerns/HasRelatedRecord.php
owns:
  - packages/support/src/Components/Concerns/EvaluatesItemState.php
  - packages/support/src/Components/Concerns/HasRelatedRecord.php
---
# HasRelatedRecord (support)

[`HasRelatedRecord`](../../../packages/support/src/Components/Concerns/HasRelatedRecord.php) pairs each value a component draws with the record the value was read off, so a closure over `tags.name` receives the name as `$state` and its tag as `$relatedRecord`.
Every [`Column`](../tables/column.md) composes it and answers `getRelatedRecords()` from [its cell state](../tables/has-cell-state.md#the-related-records-are-cached-beside-the-state-they-belong-to); infolists' [`Entry`](../infolists/entry.md#a-render-draws-one-read-of-the-state) composes it and answers them from the read its values came from; the [item traits](has-state-items.md) hand each pair to the getters.
[`EvaluatesItemState`](../../../packages/support/src/Components/Concerns/EvaluatesItemState.php) is what those getters inject the pair with.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`getRelatedRecord()` / `getRelatedRecordsForState()`, over the abstract `getRelatedRecords()`](../../../packages/support/src/Components/Concerns/HasRelatedRecord.php) | [`HasRelatedRecord`](../../../vendor/filament/support/src/Concerns/HasRelatedRecord.php) | done | — | [semantics](#an-item-with-no-record-of-its-own-has-null) |
| [`getStateEvaluationParameters()`](../../../packages/support/src/Components/Concerns/EvaluatesItemState.php) | [`HasRelatedRecord::getStateEvaluationParameters()`](../../../vendor/filament/support/src/Concerns/HasRelatedRecord.php) | done | — | [diverges](#the-injection-is-a-trait-of-its-own) · [semantics](#a-getter-asked-about-an-item-injects-it-and-one-asked-about-none-reads-the-whole-state) |

## Semantics

### A getter asked about an item injects it, and one asked about none reads the whole state

A getter of an item takes `(mixed $state = null, ?object $relatedRecord = null)` and passes both to its closure, so a closure over a list receives the value being drawn, never the list.
Called with no argument it injects nothing, and `$state` is then the component's own, which on a column is the whole list; `func_num_args()` tells the two apart, so an item that is `null` is still an item.
That is what lets schemas' [`Text`](../schemas/text.md), which draws no items, share `weight()` and `fontFamily()` with a column.
`getTooltip()` and `getAlt()` are the exception: with no argument they inject a `null` state, as Filament's do.

The settings of a whole cell stay outside this: `badge()`, `bulleted()`, the list limits, `iconPosition()`, `lineClamp()`, `description()` and the dimensions and shape of an image are asked once per cell, and a closure of theirs reads the whole state, as in Filament.

### An item with no record of its own has `null`

`$relatedRecord` is `null` for a value read off the record itself, for one [`state()` or `default()` gives](../tables/has-cell-state.md#the-related-records-are-cached-beside-the-state-they-belong-to), and for the joined text of [a collapsed list](has-state-items.md#getstateitems-is-the-cells-value-list), which several records stand behind; the formatting and `url()` of such a list are asked per value, each with its own record.
It is never resolved on its own: a closure evaluated for no item, such as `hidden()`'s, gets `null` where its parameter accepts that and fails as unresolvable where it does not.
A closure typed `Tag $relatedRecord` therefore throws on such an item, as it does in Filament, and `?Tag $relatedRecord` does not.

One record behind several items, a to-one path ending on an array or on a string `separator()` splits, is the record of each.

## Divergences

### The injection is a trait of its own

Filament declares `getStateEvaluationParameters()` on `HasRelatedRecord`, beside the abstract `getRelatedRecords()`.
Here `HasWeight`, `HasFontFamily` and `CanFormatValue` need the injection on components that have no related records, `Text` and the [summarizer](../tables/summarizer.md), so it is a trait without the abstract method, and each trait with an item getter composes it.
PHP takes one trait reached by several paths as one method, so a column composing several of them has no collision, and a class overrides it once for all of them: the summarizer answers `[]`, which leaves its closures [as they were](../tables/summarizer.md#a-summarizers-closures-are-handed-no-entry).
A subclass that composes one of those traits again takes the trait's method back, so it repeats the override.
