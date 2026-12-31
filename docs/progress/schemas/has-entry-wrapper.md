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
| `entryWrapperView()`, `getCustomEntryWrapperView()` on a schema | [`Concerns\HasEntryWrapper`](../../../vendor/filament/schemas/src/Concerns/HasEntryWrapper.php) | done | — | [semantics](#an-entry-wrapper-resolves-as-a-field-wrapper-does) · [semantics](#a-schemas-entry-wrapper-does-not-reach-inside-a-layout-that-sets-none) |
| `getEntryWrapperAbsoluteView()` | [`HasEntryWrapper::getEntryWrapperAbsoluteView()`](../../../vendor/filament/schemas/src/Components/Concerns/HasEntryWrapper.php) | skipped | — | [diverges](#getentrywrapperabsoluteview-is-a-blade-view-path) |

## Semantics

### An entry wrapper resolves as a field wrapper does

`getEntryWrapperView()` is the component's own `entryWrapperView()`, else its container's `getCustomEntryWrapperView()`, else infolists' [`SylamentInfolists:EntryWrapper`](../infolists/entry.md#the-label-column-is-drawn-only-when-it-holds-something), named by a string because schemas may not require infolists.
An entry's template opens it as `<twig:component :is="component.getEntryWrapperView" :entry="component">`, so a wrapper an application names is any registered Twig component that takes an `entry` prop and three slots, `content`, `contentPrefix` and `contentSuffix`, the last two [beside the content element](../infolists/entry.md#the-wrapper-takes-what-stands-beside-its-link-or-button-apart).
A schema that names none answers the view its parent component names on itself, one level up only, as [a schema's field-wrapper view does](schema.md#a-schemas-field-wrapper-view-reaches-one-component-up).

### A schema's entry wrapper does not reach inside a layout that sets none

A schema's `entryWrapperView()` reaches the components directly in it.
A component in the child schema of a layout inside it, such as a `Section` or a `Group` that sets no `entryWrapperView()` of its own, renders through the default, as a field does [under `fieldWrapperView()`](schema.md#a-schemas-field-wrapper-view-reaches-one-component-up).
A layout that sets one hands it to the components directly in it.

## Divergences

### `getEntryWrapperAbsoluteView()` is a Blade view path

Filament rewrites the wrapper's name into the path of the Blade view under `components/` so that it can ask whether the view exists.
A Twig component is rendered by its name, so there is no second spelling to answer.
