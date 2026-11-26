---
description: The global name of the entry that identifies an array record, `__key` unless an application overrides it.
ports:
  - vendor/filament/support/src/ArrayRecord.php
owns:
  - packages/support/src/ArrayRecord.php
---
# ArrayRecord (support)

Actions' [`InteractsWithRecord`](../actions/interacts-with-record.md) and tables' [`HasTable`](../../../packages/tables/src/Concerns/HasTable.php) read an array record's key from the entry this class names.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`keyName()`](../../../packages/support/src/ArrayRecord.php) | [`ArrayRecord::keyName()`](../../../vendor/filament/support/src/ArrayRecord.php) | done | — | [semantics](#keyname-is-a-process-global-static-set-at-boot) |
| [`getKeyName()`](../../../packages/support/src/ArrayRecord.php), defaulting to `__key` | [`ArrayRecord::getKeyName()`](../../../vendor/filament/support/src/ArrayRecord.php) | done | — | — |

## Semantics

### `keyName()` is a process-global static, set at boot

`keyName()` writes the static `$keyName` that every reader shares, as Filament's does, so one call renames the key entry for every array record for the rest of the process.
Call it once per kernel boot, from a [`ConfiguresDefaults`](../../../packages/support/src/Contracts/ConfiguresDefaults.php) service or a bundle's `boot()`, never from the request path, because a worker keeps the value for every later request ([where a default lives](../../internals/php.md#where-a-default-lives)).
