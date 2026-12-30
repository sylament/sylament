---
description: The concern behind hint(), hintColor(), hintIcon() and hintActions(), which a component prints after its label.
ports:
  - vendor/filament/forms/src/Components/Concerns/HasHint.php
  - vendor/filament/infolists/src/Components/Concerns/HasHint.php
owns:
  - packages/schemas/src/Components/Concerns/HasHint.php
---
# HasHint (schemas)

[`Sylament\Schemas\Components\Concerns\HasHint`](../../../packages/schemas/src/Components/Concerns/HasHint.php) holds a component's hint, which `setUpHint()` registers in the [after-label slot](has-slot-schemas.md).
Forms' [`Field`](../forms/field.md) and infolists' [`Entry`](../infolists/entry.md) compose it.
`setUpHint()` fills the slot under `AFTER_LABEL_SCHEMA_KEY`, so a class composes the trait beside [`HasSlotSchemas`](has-slot-schemas.md) or declares that constant itself; it does so through `fixedChildComponents()`, because a hint [chooses no field](belongs-to-record.md#a-record-fill-shows-its-closures-the-record-before-they-choose).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| `setUpHint()` | [`HasHint::setUpHint()`](../../../vendor/filament/forms/src/Components/Concerns/HasHint.php) | done | — | [diverges](#one-trait-in-schemas-serves-what-filament-writes-twice) |
| `hint()`, `hintColor()`, `hintIcon()`, `hintIconTooltip()` and their getters | [`HasHint::hint()` …](../../../vendor/filament/forms/src/Components/Concerns/HasHint.php) | done | — | [diverges](../forms/field.md#hint-and-helper-text-are-judged-by-their-translated-text) |
| `hintAction()`, `hintActions()`, `getHintActions()` | [`HasHint::hintActions()` …](../../../vendor/filament/forms/src/Components/Concerns/HasHint.php) | done | — | [diverges](#gethintactions-returns-a-list-not-a-gapped-array) |

## Divergences

### One trait in schemas serves what Filament writes twice

Filament has a forms [`HasHint`](../../../vendor/filament/forms/src/Components/Concerns/HasHint.php) and an infolists [`HasHint`](../../../vendor/filament/infolists/src/Components/Concerns/HasHint.php), which differ in the class their closures are typed with.
The port keeps one, in schemas, and types the closure `setUpHint()` stores `self`, so it takes whichever component composes the trait.
The closure is static, so a clone's hint reads the clone.

### `getHintActions()` returns a list, not a gapped array

Filament's `getHintActions()` is `array_filter(array_map(…))`, which preserves the original keys: a hint action whose closure resolves to null leaves the survivors gapped, so two actions minus the first return `[1 => Action]`.
The port wraps that in `array_values()` and types the return `list<Action>`.
Only the keys differ: the one shipped consumer spreads the result into the after-label slot, which renumbers regardless, while a positional read is the shape a caller writes and the gap makes it silently miss.
