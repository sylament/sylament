---
description: The boolean fields' layout concern, whose `inline()` / `isInline()` pair decides whether the control sits beside its label text or above it.
ports:
  - vendor/filament/forms/src/Components/Concerns/CanBeInline.php
owns:
  - packages/forms/src/Components/Concerns/CanBeInline.php
---
# CanBeInline (forms)

`Sylament\Forms\Components\Concerns\CanBeInline` is composed by [`Checkbox`](checkbox.md) and [`Toggle`](toggle.md).
Schemas' root-tier `Sylament\Schemas\Concerns\CanBeInline` and tables' `Sylament\Tables\Columns\Concerns\CanBeInline` share its name and its `inline()` / `isInline()` pair but default to `false`, as Filament's twins do, so read a `use CanBeInline;` by its import ([the by-import trap](../../internals/php.md#the-by-import-trap)).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`inline()` / `isInline()`](../../../packages/forms/src/Components/Concerns/CanBeInline.php) | [`Concerns/CanBeInline.php`](../../../vendor/filament/forms/src/Components/Concerns/CanBeInline.php) | done | — | [semantics](#an-inline-label-switches-isinline-off) |

## Semantics

### An inline label switches `isInline()` off

`isInline()` answers `false` under [`inlineLabel()`](../schemas/has-inline-label.md), whatever `inline()` said, as Filament's does: the label has its own column there, so the control goes to the content column.
