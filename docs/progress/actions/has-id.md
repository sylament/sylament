---
description: The actions package's HasId concern, which gives an action an id that falls back to its name.
ports:
  - vendor/filament/actions/src/Concerns/HasId.php
owns:
  - packages/actions/src/Concerns/HasId.php
---
# HasId (actions)

[`Sylament\Actions\Concerns\HasId`](../../../packages/actions/src/Concerns/HasId.php) ports Filament's actions-package `HasId`, not the same-named concerns of schemas, notifications and panels.
No Sylament class composes it and no test exercises it, because Filament composes it only on `SelectAction`, which has no port.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`id()` / `getId()`, falling back to `getName()`](../../../packages/actions/src/Concerns/HasId.php) | [`Concerns/HasId.php`](../../../vendor/filament/actions/src/Concerns/HasId.php) | blocked | [`SelectAction`](README.md) | [detail](#the-trait-has-no-composer-until-selectaction-is-ported) |

## Details

### The trait has no composer until `SelectAction` is ported

Filament's `SelectAction` is the only class in `filament/actions` that composes `HasId`, so the trait ships here ahead of its consumer and carries no case of its own.
The row is done once `SelectAction` composes it and its tests exercise `id()` and the fallback to `getName()`.
