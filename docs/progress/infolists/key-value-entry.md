---
description: The key-value entry, the pairs of an array, a Traversable or a JSON object drawn as a table of two columns.
ports:
  - vendor/filament/infolists/src/Components/KeyValueEntry.php
  - vendor/filament/infolists/resources/css/components/key-value.css
owns:
  - packages/infolists/assets/src/styles/components/key-value.css
  - packages/infolists/src/Components/KeyValueEntry.php
  - packages/infolists/templates/partials/KeyValueEntry/
---
# KeyValueEntry (infolists)

[`Sylament\Infolists\Components\KeyValueEntry`](../../../packages/infolists/src/Components/KeyValueEntry.php) draws the pairs of its state as a table inside the [entry wrapper](entry.md), a key and its value per row, under a header for each column.
The state is an array, a `Traversable` or the `stdClass` a JSON column read as an object answers; a blank state draws the placeholder in a row across both columns.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| Construction and the table of pairs | [`KeyValueEntry::toEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/KeyValueEntry.php) | done | — | [semantics](#a-traversable-is-read-as-its-pairs) · [diverges](#a-state-without-pairs-is-refused) · [diverges](#a-value-is-printed-as-what-it-is) |
| [`keyLabel()` / `valueLabel()`](../../../packages/infolists/src/Components/KeyValueEntry.php) | [`KeyValueEntry::keyLabel()` …](../../../vendor/filament/infolists/src/Components/KeyValueEntry.php) | done | — | — |
| The *No entries* placeholder, replaced by `placeholder()` | [`KeyValueEntry::setUp()`](../../../vendor/filament/infolists/src/Components/KeyValueEntry.php) | done | — | — |
| `emptyTooltip()` on the table while there is no pair | [`KeyValueEntry::toEmbeddedHtml()`](../../../vendor/filament/infolists/src/Components/KeyValueEntry.php) | done | — | [diverges](#the-empty-tooltip-is-drawn) · [semantics](#a-tooltip-draws-nothing) |
| `emptyMessage()`, deprecated for `placeholder()` | [`KeyValueEntry::emptyMessage()`](../../../vendor/filament/infolists/src/Components/KeyValueEntry.php) | skipped | — | [renames.md](../renames.md#a-deprecated-filament-member-is-not-ported) |
| [`key-value.css`](../../../packages/infolists/assets/src/styles/components/key-value.css) | [`components/key-value.css`](../../../vendor/filament/infolists/resources/css/components/key-value.css) | done | — | — |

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

## Divergences

### A state without pairs is refused

A string, a number or any other object that holds no pairs throws a `LogicException` naming the entry, the type and the fix, where Filament's `foreach` fails on it with a warning.
A blank one draws the placeholder.

### A value is printed as what it is

`null` is an empty cell, and a string, a number, a `Stringable` and a `Markup` print as they are, a `Markup` unescaped.
`true` and `false` read as those words, where Filament prints `1` and nothing, and an empty cell there would say that there is no value.
A message is translated, an enum reads by its label, else its backing value, else the name of its case, and a date in the schema's default date-time format and the application's time zone, as a [text entry](text-entry.md) prints one.
Anything else is JSON with slashes and non-ASCII characters as they are and invalid UTF-8 replaced, a `Traversable` as its pairs, and a value JSON cannot hold, such as `NAN`, shows as its type, so no record breaks the page.

### The empty tooltip is drawn

Filament's `KeyValueEntry` reads no `emptyTooltip()`; here the table of a blank state carries it, as every entry's empty content does.
