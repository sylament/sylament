---
description: The HasInlineLabel and HasInlineLabels traits, which place the labels of a component, or of a schema's components, beside them.
ports:
  - vendor/filament/schemas/src/Components/Concerns/HasInlineLabel.php
  - vendor/filament/schemas/src/Concerns/HasInlineLabels.php
owns:
  - packages/schemas/src/Components/Concerns/HasInlineLabel.php
  - packages/schemas/src/Concerns/HasInlineLabels.php
---
# HasInlineLabel (schemas)

The component tier's [`HasInlineLabel`](../../../packages/schemas/src/Components/Concerns/HasInlineLabel.php) and the schema tier's [`HasInlineLabels`](../../../packages/schemas/src/Concerns/HasInlineLabels.php) carry `inlineLabel()` on [`Component`](component.md) and [`Schema`](schema.md).
Forms' [`FieldWrapper`](../forms/field.md#an-inline-label-keeps-its-column-and-aligns-it) draws the layout.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| `inlineLabel()` / `hasInlineLabel()` on a component | [`HasInlineLabel`](../../../vendor/filament/schemas/src/Components/Concerns/HasInlineLabel.php) | done | — | [semantics](#the-nearest-answer-wins-from-the-component-outwards) · [diverges](#a-component-in-no-container-answers-instead-of-throwing) |
| `inlineLabel()` / `hasInlineLabel()` on a schema | [`HasInlineLabels`](../../../vendor/filament/schemas/src/Concerns/HasInlineLabels.php) | done | — | [semantics](#the-nearest-answer-wins-from-the-component-outwards) |

## Semantics

### The nearest answer wins, from the component outwards

A component answers for itself, else asks its container; a schema answers for itself, else asks the component it is in.
So the answer set on a schema or a layout reaches every depth below it, a `false` further in wins, `inlineLabel(null)` goes back to inheriting, and `null` comes back when nothing says.
A schema a slot holds, such as `belowContent()`, is in its component, so it inherits from it too.
An inherited closure is evaluated by whichever schema or component it was given to.

## Divergences

### A component in no container answers instead of throwing

Filament's component getter asks its container unconditionally.
The port's answers its own setting, or `null`, for a component that is in no container, because [`isInline()`](../forms/can-be-inline.md#an-inline-label-switches-isinline-off) asks it of one.
