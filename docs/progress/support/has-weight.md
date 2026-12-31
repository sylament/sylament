---
description: The concern that gives a component a font weight and the class a template emits for it.
ports:
  - vendor/filament/support/src/Concerns/HasWeight.php
owns:
  - packages/support/src/Components/Concerns/HasWeight.php
---
# HasWeight (support)

`Sylament\Support\Components\Concerns\HasWeight` ports Filament's trait of the same name; `getWeight()` normalizes a known string to its [`FontWeight`](../../../packages/support/src/Enums/FontWeight.php) case and passes any other string through.
Schemas' [`Text`](../schemas/text.md), tables' [`TextColumn`](../tables/text-column.md) and infolists' [`TextEntry`](../infolists/text-entry.md) compose it.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`weight()` setter + property](../../../packages/support/src/Components/Concerns/HasWeight.php) | [`HasWeight::weight()`](../../../vendor/filament/support/src/Concerns/HasWeight.php) | done | — | — |
| [`getWeight()` normalization](../../../packages/support/src/Components/Concerns/HasWeight.php) | [`HasWeight::getWeight()`](../../../vendor/filament/support/src/Concerns/HasWeight.php) | done | — | [diverges](#getweight-with-no-argument-reads-the-components-state) |
| [`hasWeight()`](../../../packages/support/src/Components/Concerns/HasWeight.php) | [`HasWeight::hasWeight()`](../../../vendor/filament/support/src/Concerns/HasWeight.php) | done | — | — |
| [`getWeightClass()`](../../../packages/support/src/Components/Concerns/HasWeight.php) | — (no Filament equivalent) | done | — | [diverges](#getweightclass-centralizes-the-weight-to-class-mapping) |

## Divergences

### `getWeightClass()` centralizes the weight-to-class mapping

Filament's `HasWeight` stops at `getWeight()`; each consumer maps the `FontWeight` case to a CSS class inline.
Sylament folds that mapping into the trait: `getWeightClass()` returns `sy-font-<value>` for an enum case, a custom string as-is, and `null` when unset, so a Twig template emits `component.getWeightClass` without type-sniffing the enum-or-string union `getWeight()` returns.
It is additive, and it is one member of the [`get*Class()` family](../translations.md#the-getclass-family-is-one-pattern-and-filaments-getclass-means-a-class-string).

### `getWeight()` with no argument reads the component's state

Filament's `getWeight(mixed $state = null, ?Model $relatedRecord = null)` injects both whether they were passed or not, so a bare `getWeight()` hands a `weight(fn ($state) => …)` closure `null`.
Here a bare call [injects nothing](has-related-record.md#a-getter-asked-about-an-item-injects-it-and-one-asked-about-none-reads-the-whole-state), so the closure of a `Text` receives the component's own state, and a case pins it.
Passed a state, both answer for that item, which is how [`TextColumn`](../tables/text-column.md) weighs each value of a list on its own.
