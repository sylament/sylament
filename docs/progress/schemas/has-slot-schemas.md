---
description: The concern holding the eight label and content slots a component prints child schemas in, with their keys and setup.
ports:
  - vendor/filament/forms/src/Components/Field.php
  - vendor/filament/infolists/src/Components/Entry.php
owns:
  - packages/schemas/src/Components/Concerns/HasSlotSchemas.php
---
# HasSlotSchemas (schemas)

[`Sylament\Schemas\Components\Concerns\HasSlotSchemas`](../../../packages/schemas/src/Components/Concerns/HasSlotSchemas.php) holds the label and content slots of a component that draws itself in a labelled wrapper.
Infolists' [`Entry`](../infolists/entry.md) composes it, and forms' [`Field`](../forms/field.md) composes it and adds its two error-message slots.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| The eight `*_LABEL_SCHEMA_KEY` / `*_CONTENT_SCHEMA_KEY` constants and `aboveLabel()` … `afterContent()` | [`Field::aboveLabel()` …](../../../vendor/filament/forms/src/Components/Field.php) | done | — | [diverges](#the-slots-are-one-trait-where-filament-copies-them-into-each-component) |
| `makeChildSchema()`: the after-label and after-content slots are aligned to the end | [`Field::makeChildSchema()`](../../../vendor/filament/forms/src/Components/Field.php) | done | — | — |
| `configureChildSchema()`: a slot is inline, embedded in its component, and draws small actions | [`Field::configureChildSchema()`](../../../vendor/filament/forms/src/Components/Field.php) | done | — | [diverges](#a-component-with-slots-of-its-own-adds-them-to-getslotschemakeys) |

## Divergences

### The slots are one trait, where Filament copies them into each component

Filament writes the constants, setters and both child-schema hooks into forms' [`Field`](../../../vendor/filament/forms/src/Components/Field.php) and again into infolists' [`Entry`](../../../vendor/filament/infolists/src/Components/Entry.php).
The port keeps one copy, under a name Filament has no trait for.
It sits in schemas, because forms' `Field` and infolists' `Entry` both compose it, and infolists may not require forms.
`Field::ABOVE_LABEL_SCHEMA_KEY` and its siblings stay readable on the composing class.
The [`Section`](section.md) component keeps slots of its own, because its set of slots and its action sizes differ.
Forms' [`FusedGroup`](../forms/fused-group.md) keeps its own too: it has the same ten slots at the same small size, but configures six of them, aligns only the after-label slot to the end and gives every child schema the plain field wrapper.

### A component with slots of its own adds them to `getSlotSchemaKeys()`

Filament's `configureChildSchema()` lists the keys it configures inline.
The port reads them from the protected `getSlotSchemaKeys()`, which `Field` overrides to add `above_error_message` and `below_error_message`.
