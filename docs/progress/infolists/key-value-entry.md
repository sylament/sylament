---
description: The key-value entry, the pairs of an array, a Traversable or a JSON object drawn as a table of two columns.
ports:
  - vendor/filament/infolists/src/Components/KeyValueEntry.php
  - vendor/filament/infolists/resources/css/components/key-value.css
owns:
  - packages/infolists/assets/src/styles/components/key-value-entry.css
  - packages/infolists/src/Components/KeyValueEntry.php
  - packages/infolists/templates/partials/KeyValueEntry/
---
# KeyValueEntry (infolists)

[`Sylament\Infolists\Components\KeyValueEntry`](../../../packages/infolists/src/Components/KeyValueEntry.php) draws the pairs of its state as a table inside the [entry wrapper](entry.md), a key and its value per row, under a header for each column.
The state is an array, a `Traversable` or the `stdClass` a JSON column read as an object answers; a blank state draws the placeholder in a row across both columns.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| Construction and the table of pairs | [`KeyValueEntry::toEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/KeyValueEntry.php) | done | — | [semantics](#a-traversable-is-read-as-its-pairs) · [semantics](#a-keyvalue-fields-own-path-shows-the-fields-rows) · [diverges](#a-value-that-holds-no-pairs-is-one-pair) · [diverges](#a-value-is-printed-as-what-it-is) · [diverges](#an-object-prints-no-property) |
| [`keyLabel()` / `valueLabel()`](../../../packages/infolists/src/Components/KeyValueEntry.php) | [`KeyValueEntry::keyLabel()` …](../../../vendor/filament/infolists/src/Components/KeyValueEntry.php) | done | — | — |
| The *No entries* placeholder, replaced by `placeholder()` | [`KeyValueEntry::setUp()`](../../../vendor/filament/infolists/src/Components/KeyValueEntry.php) | done | — | — |
| `emptyTooltip()` on the table while there is no pair | [`KeyValueEntry::toEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/KeyValueEntry.php) | done | — | [diverges](#the-empty-tooltip-is-drawn) · [semantics](#a-tooltip-draws-nothing) |
| [`url()` over `$state` or `$relatedRecord`](../../../packages/infolists/src/Components/KeyValueEntry.php) | [`Entry::wrapEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/Entry.php) | done | — | [diverges](#a-url-over-the-state-links-the-whole-table) |
| `emptyMessage()`, deprecated for `placeholder()` | [`KeyValueEntry::emptyMessage()`](../../../vendor/filament/infolists/src/Components/KeyValueEntry.php) | skipped | — | [renames.md](../renames.md#a-deprecated-filament-member-is-not-ported) |
| [`key-value-entry.css`](../../../packages/infolists/assets/src/styles/components/key-value-entry.css) | [`components/key-value.css`](../../../vendor/filament/infolists/resources/css/components/key-value.css) | done | — | — |

## Blocks

An application overrides a block in `templates/bundles/SylamentInfolistsBundle/partials/KeyValueEntry/index.html.twig`, which extends `@!SylamentInfolists/partials/KeyValueEntry/index.html.twig`.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `key_value_entry_header` | [`partials/KeyValueEntry/index.html.twig`](../../../packages/infolists/templates/partials/KeyValueEntry/index.html.twig) | the header of the two columns | `<thead>` | yes |
| `key_value_entry_row` | [`partials/KeyValueEntry/index.html.twig`](../../../packages/infolists/templates/partials/KeyValueEntry/index.html.twig) | one pair, read from `pair.key` and `pair.value` | `<tr>` | yes |
| `key_value_entry_placeholder` | [`partials/KeyValueEntry/index.html.twig`](../../../packages/infolists/templates/partials/KeyValueEntry/index.html.twig) | the placeholder while there is no pair | `<tr>` | yes |

## Semantics

### A Traversable is read as its pairs

A `Traversable` yields a row per pair it yields, two of one key among them.
An `Iterator`, such as a generator, reaches the entry as the array [the state is read as](../schemas/component.md#a-component-reads-its-constant-state-anew-each-time-and-its-items-carry-their-records), a list where a key repeats.

### A tooltip draws nothing

The table has no value a `tooltip()` could belong to, and Filament's draws none either.

### A `KeyValue` field's own path shows the field's rows

In an item of a `Repeater` over a JSON column, an entry at the path of a `KeyValue` field reads what the item holds live, which is the field's rows, so each pair reads `0` beside `{"key":…,"value":…}`.
Give the entry a path of its own with `state()` to show pairs there.

## Divergences

### A value that holds no pairs is one pair

A string, a number, a boolean or an object that holds no pairs is one pair under the key `0`, as PHP's array cast makes it, where Filament's `foreach` fails on it.
The entry throws over no state: a developer who names the wrong field sees its value, and what a browser writes into a repeater item cannot fail the request.
A blank string and `null` draw the placeholder, while `false` and `0` are values.

### A value is printed as what it is

`null` is an empty cell, and `true` and `false` read as those words, where Filament prints `1` and nothing, and an empty cell there would say that there is no value.
A message is translated, an enum reads by its label, else its backing value, else the name of its case, and a date in the schema's default date-time format and the application's time zone, as a [text entry](text-entry.md) prints one.
`NAN` and `INF` print as those words, and a `Markup` in a cell of its own prints unescaped.
An array, a `stdClass` or a `Traversable` is JSON of its entries, each printed by the same rules, under its keys where each names one entry and as a list otherwise.
A structure nested past sixteen levels, one that holds itself among them, shows the type it stops at.

### An object prints no property

A `JsonSerializable` object prints what it answers and a `Stringable` one its text; any other object prints its class name, where Filament encodes its public properties.
An entity's fields therefore reach the page only through what it declares, and printing it loads no relation, since Doctrine has no list of hidden attributes as Eloquent does.

### A `url()` over the state links the whole table

The entry draws no link per value, so a `url()` closure that asks for `$state` or `$relatedRecord` reads the whole state and links the table, and an `action()` answers where it returns `null`.
Filament's wrapper asks its `url()` with no value, which [answers `null` for such a closure](../../../vendor/filament/schemas/src/Components/Concerns/CanOpenUrl.php), so it draws no link there.

### The empty tooltip is drawn

Filament's `KeyValueEntry` reads no `emptyTooltip()`; here the table of a blank state carries it, as every entry's empty content does.
