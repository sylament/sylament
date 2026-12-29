---
description: The two HasEntryWrapper traits, naming the Twig component an entry renders its wrapper through, per component or per schema.
ports:
  - vendor/filament/schemas/src/Components/Concerns/HasEntryWrapper.php
  - vendor/filament/schemas/src/Concerns/HasEntryWrapper.php
owns:
  - packages/schemas/src/Components/Concerns/HasEntryWrapper.php
  - packages/schemas/src/Concerns/HasEntryWrapper.php
---
# HasEntryWrapper (schemas)

The component tier's [`HasEntryWrapper`](../../../packages/schemas/src/Components/Concerns/HasEntryWrapper.php) and the schema tier's [`HasEntryWrapper`](../../../packages/schemas/src/Concerns/HasEntryWrapper.php) are the entry twins of `HasFieldWrapper`, on [`Component`](component.md) and [`Schema`](schema.md).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| `entryWrapperView()`, `getEntryWrapperView()`, `getCustomEntryWrapperView()` on a component | [`Components\Concerns\HasEntryWrapper`](../../../vendor/filament/schemas/src/Components/Concerns/HasEntryWrapper.php) | done | — | [semantics](#an-entry-wrapper-resolves-as-a-field-wrapper-does) |
| `entryWrapperView()`, `getCustomEntryWrapperView()` on a schema | [`Concerns\HasEntryWrapper`](../../../vendor/filament/schemas/src/Concerns/HasEntryWrapper.php) | done | — | [semantics](#an-entry-wrapper-resolves-as-a-field-wrapper-does) |
| `getEntryWrapperAbsoluteView()` | [`HasEntryWrapper::getEntryWrapperAbsoluteView()`](../../../vendor/filament/schemas/src/Components/Concerns/HasEntryWrapper.php) | skipped | — | [diverges](#getentrywrapperabsoluteview-is-a-blade-view-path) |

## Semantics

### An entry wrapper resolves as a field wrapper does

`getEntryWrapperView()` is the component's own `entryWrapperView()`, else its container's `getCustomEntryWrapperView()`, else `SylamentInfolists:EntryWrapper`, which the infolists package is to provide.
A schema that names none answers the view its parent component names on itself, one level up only, as [a schema's field-wrapper view does](schema.md#a-schemas-field-wrapper-view-reaches-one-component-up).

## Divergences

### `getEntryWrapperAbsoluteView()` is a Blade view path

Filament rewrites the wrapper's name into the path of the Blade view under `components/` so that it can ask whether the view exists.
A Twig component is rendered by its name, so there is no second spelling to answer.
