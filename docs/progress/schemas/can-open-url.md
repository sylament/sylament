---
description: The URL a component links to, sanitized, per state item or for the whole of it, optionally in a new tab.
ports:
  - vendor/filament/schemas/src/Components/Concerns/CanOpenUrl.php
  - vendor/filament/tables/src/Columns/Concerns/CanOpenUrl.php
owns:
  - packages/schemas/src/Components/Concerns/CanOpenUrl.php
---
# CanOpenUrl (schemas)

[`CanOpenUrl`](../../../packages/schemas/src/Components/Concerns/CanOpenUrl.php) is what [`Column`](../tables/column.md) and infolists' [`Entry`](../infolists/entry.md) link with.
Filament ships one trait for its schema components and a second for its columns, which differs only in remembering the answer of `hasStateBasedUrls()`; the port ships one, in schemas, which both compose, and asks the closure each time.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`url()` / `openUrlInNewTab()` / `getUrl()` / `hasStateBasedUrls()` / `shouldOpenUrlInNewTab()`](../../../packages/schemas/src/Components/Concerns/CanOpenUrl.php) | [`Components\Concerns\CanOpenUrl`](../../../vendor/filament/schemas/src/Components/Concerns/CanOpenUrl.php), [`Columns\Concerns\CanOpenUrl`](../../../vendor/filament/tables/src/Columns/Concerns/CanOpenUrl.php) | done | — | [diverges](#a-column-url-is-sanitized-where-filament-only-warns) · [semantics](#geturl-answers-by-argument-count-so-a-closures-parameter-name-changes-the-dom) |

## Semantics

### `getUrl()` answers by argument count, so a closure's parameter name changes the DOM

`getUrl()` switches on `func_num_args()`: called with no argument it answers only a URL that reads neither the state nor its related record, and called with one, even `null`, only a URL that does.
The two callers are different places in the markup.
The cell wrapper and [the entry wrapper](../infolists/entry.md#the-content-is-a-button-only-for-an-action-a-click-can-run) call it bare, so a state-based URL leaves the wrapper a plain `div`; the [`getStateItems()`](../support/has-state-items.md) of text, icons and colors and the `ImageColumn` partial call it with one value and its [related record](../support/has-related-record.md), so the links are drawn per value inside the cell instead.
A text cell links per value in every layout: each value of [a joined list](../support/has-state-items.md#getstateitems-is-the-cells-value-list), each line of a broken one, and the text inside each badge.

Which arm a column is on is decided by **reflection**, not by configuration: `hasStateBasedUrls()` asks whether the closure declares a parameter named `$state` or `$relatedRecord`.
So renaming that parameter, `fn ($state) => …` to `fn ($value) => …`, which any refactoring tool will offer, moves the whole cell from per-value anchors to one wrapping anchor, with no error anywhere.
Filament behaves identically; the trap is inherited, not introduced.

## Divergences

### A column url is sanitized where Filament only warns

Filament's [`CanOpenUrl::url()`](../../../vendor/filament/schemas/src/Components/Concerns/CanOpenUrl.php) carries a comment telling the caller to validate a URL derived from user input against `javascript:` and validates nothing.
[`getUrl()`](../../../packages/schemas/src/Components/Concerns/CanOpenUrl.php) runs both of its arities through [`sanitize_url()`](../../../packages/support/src/helpers.php) instead, with the allow-list `http`, `https`, `mailto` and `tel`, which is what the record arm on the same anchor does ([`HasRecordUrl::getRecordUrl()`](../../../packages/tables/src/Table/Concerns/HasRecordUrl.php)) with `http` and `https` alone.
`mailto:` and `tel:` pass as well, because Filament's own `->url(fn ($record) => 'mailto:' . $record->email)` is a common cell; `javascript:`, `data:` and every other scheme answer `null`.
A refused URL answers `null`, so the cell falls back exactly as an unset one does, to a `div` wrapper or an unlinked value, rather than emitting a live `javascript:` href.
Both arms refuse every scheme that runs script; the column arm also admits `mailto:` and `tel:`, which a cell links to and a row URL does not.
