---
description: The $set state writer handed to closures, the write-side twin of Get.
ports:
  - vendor/filament/schemas/src/Components/Utilities/Set.php
owns:
  - packages/schemas/src/State/Set.php
---
# Set (schemas)

[`Sylament\Schemas\State\Set`](../../../packages/schemas/src/State/Set.php) is the `$set` writer handed to closures during evaluation, the write-side twin of [`Get`](get.md).
An invokable bound to one [`Component`](component.md), its `__invoke($path, $state, $isAbsolute, $shouldCallUpdatedHooks)` resolves the relative or absolute state path to a component and closure-evaluates `$state`.
It then writes through the owning component's `state()`, optionally firing its after-update hooks, or, when no component owns the path or the one that does [only displays](#a-write-at-the-path-of-a-component-that-only-displays-reaches-the-fields-beneath-it), writes the path on the live component through the component's property accessor.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`__invoke` component-branch write: resolve path → `state()` with target cast](../../../packages/schemas/src/State/Set.php) | [`Set::__invoke()`](../../../vendor/filament/schemas/src/Components/Utilities/Set.php) | done | — | — |
| [Closure-valued state evaluated before writing; evaluated value returned](../../../packages/schemas/src/State/Set.php) | [`Set::__invoke()`](../../../vendor/filament/schemas/src/Components/Utilities/Set.php) | done | — | — |
| [`shouldCallUpdatedHooks` gating of after-update hooks](../../../packages/schemas/src/State/Set.php) | [`Set::__invoke()`](../../../vendor/filament/schemas/src/Components/Utilities/Set.php) | done | — | [diverges](#shouldcallupdatedhooks-fires-the-non-bubbling-hook-set-dropping-filaments-parent-bubbling) |
| [Raw-bag else-branch](../../../packages/schemas/src/State/Set.php) | [`Set::__invoke()`](../../../vendor/filament/schemas/src/Components/Utilities/Set.php) | in progress | — | [detail](#the-raw-bag-write-skips-the-roots-child-schema-cache-clear) · [diverges](#a-write-at-the-path-of-a-component-that-only-displays-reaches-the-fields-beneath-it) |
| [`skipComponentsChildSchemasWhileSearching(bool)` toggle](../../../packages/schemas/src/State/Set.php) | [`Set::skipComponentsChildSchemasWhileSearching()`](../../../vendor/filament/schemas/src/Components/Utilities/Set.php) | done | — | — |

## Details

### The raw-bag write skips the root's child-schema cache clear

The else-branch writes a path no component owns with `$this->component->getPropertyAccessor()->set($liveComponent, $path, $state)`.
Filament follows the bag write with `getRootContainer()->clearCachedChildSchemas()`, so child schemas that depend on the written value rebuild.
The port omits that call, because the Schema-level `clearCachedChildSchemas()` it needs is not ported ([schema.md](schema.md#the-schema-level-clearcachedchildschemas-has-every-prerequisite)); the component-level one and its cache exist ([component.md](component.md#haschildcomponents-only-the-materialization-core-is-ported)).
The row is done once the call follows the bag write.

## Divergences

### A write at the path of a component that only displays reaches the fields beneath it

A component that [only displays](component.md#a-component-that-only-displays-is-not-state-bound) takes no value, so `$set('meta', [])` on a display at `meta`, or on a `Group::statePath('meta')` of displays or of a text, would write nothing.
Where a field has a path beneath, such as `meta.code`, that write is meant for it, so `Set` then writes the state as if no component named the path, and the field gets what it gets in a form without the display, whether that stands before, after or around it.
The fields are looked for among the components that are built, because a closure may be building others from what the display shows.
A display with no field beneath its path still takes nothing, and its own `state()` and `formatStateUsing()` never write over a field.

### `shouldCallUpdatedHooks` fires the non-bubbling hook set, dropping Filament's parent bubbling

Filament's `Set` calls `$component->callAfterStateUpdated()`, which runs the component's hooks, applies its partial-render and skip-render settings, and bubbles the notification to the parent component.
Sylament's `Set` calls [`callAfterStateUpdatedHooks()`](../../../packages/schemas/src/Components/Concerns/HasState.php), Filament's protected hook runner made public, which runs only this component's own hooks.
The port has no `callAfterStateUpdated()` orchestrator to call, because firing belongs to the LiveComponent host and de-duplication to `callAfterStateUpdatedHooks()` itself ([component.md](component.md#afterstateupdated-firing-and-bubbling-move-out-of-the-trait-to-the-livecomponent-host)).
Porting parent bubbling into `HasState` and repointing `Set` at it would reverse this.
