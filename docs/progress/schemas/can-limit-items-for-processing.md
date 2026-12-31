---
description: The opt-in `maxItemsForProcessing()` limit on how many items a repeater or a repeatable entry builds schemas for.
ports:
  - vendor/filament/schemas/src/Components/Concerns/CanLimitItemsForProcessing.php
owns:
  - packages/schemas/src/Components/Concerns/CanLimitItemsForProcessing.php
---
# CanLimitItemsForProcessing

`Sylament\Schemas\Components\Concerns\CanLimitItemsForProcessing` refuses a list of more items than `maxItemsForProcessing()` allows, with an `HttpException` of status 413, before the schema of one item is built.
No limit is set by default.
[`Repeater`](../forms/repeater.md) and [`RepeatableEntry`](../infolists/repeatable-entry.md) compose it; Filament composes it on `Builder` too, which has no port.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`maxItemsForProcessing()` / `getMaxItemsForProcessing()` / `ensureItemsCanBeProcessed()`](../../../packages/schemas/src/Components/Concerns/CanLimitItemsForProcessing.php) | [`CanLimitItemsForProcessing.php`](../../../vendor/filament/schemas/src/Components/Concerns/CanLimitItemsForProcessing.php) | done | — | [semantics](#the-limit-bounds-each-list-as-it-is-built) · [diverges](#the-refusal-says-what-it-refused) · [diverges](#a-stored-list-over-the-limit-can-answer-500) |

## Semantics

### The limit bounds each list as it is built

The count is of one list's items as they stand, those of a list inside an item apart: a nested repeater's limit is its own, and the limit around it counts only its own items.
It bounds neither the request nor what reads a list before the schemas are built: a relationship repeater loads every related record, and a fill runs `itemsAs()` and `default()` over every item.
It is a safeguard for how long a page takes and not a boundary of security, and the limits of nested lists multiply.
It applies to a stored list too, so a record with a longer one cannot be opened until the limit is raised or the list is shortened elsewhere.

## Divergences

### The refusal says what it refused

Filament calls `abort(413)`, with no message.
The exception here names the component, the count and the limit, for the developer who reads the log.

### A stored list over the limit can answer 500

A list first built while Twig draws it, as a repeatable entry's is and a repeater's in a template of your own, is refused inside a render, and Twig wraps every exception that is not its own in a `RuntimeError`, where Laravel's view engine lets an `HttpException` through.
A panel page load still answers 413, because [`PageController` unwraps it](../panels/routing.md#a-mount-time-http-exception-is-unwrapped-from-twigs-render-error).
A live request that draws such a list first, and a component in a template of your own, answer 500, with the `HttpException` and its message as the previous exception.
