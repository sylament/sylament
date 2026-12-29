---
description: The `$get` callable a component hands its evaluated closures so they can read sibling and cross-container state by path.
ports:
  - vendor/filament/schemas/src/Components/Utilities/Get.php
owns:
  - packages/schemas/src/State/Get.php
---
# Get (schemas)

[`Sylament\Schemas\State\Get`](../../../packages/schemas/src/State/Get.php) — the `$get` callable a component hands its evaluated closures so they can read sibling and cross-container state by path.
`__invoke($path, $isAbsolute)` resolves the path against the component's own state, a sibling, or another container, falling back to a raw read off the live component through its [`PropertyAccessor`](property-accessor.md).
The path resolution itself (`resolveRelativeStatePath()`, `getComponentByStatePath()`) lives on the [`Component`](component.md) it wraps.
A schema component's template receives it as `get` ([component.md](component.md#a-components-template-receives-get-operation-and-record-and-every-override-merges-them)).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`__invoke()` — own-state / sibling / cross-container resolution + raw-bag fallback](../../../packages/schemas/src/State/Get.php) | [`__invoke()`](../../../vendor/filament/schemas/src/Components/Utilities/Get.php) | done | — | [diverges](#a-path-nothing-holds-is-an-error-to-a-field-and-null-to-any-other-component) |
| [Typed accessors `string()` / `integer()` / `float()` / `boolean()` / `array()` / `date()` / `enum()`](../../../packages/schemas/src/State/Get.php) | [`string()` …](../../../vendor/filament/schemas/src/Components/Utilities/Get.php) | done | — | [diverges](#date-answers-a-datetimeimmutable-where-filament-answers-carbon) · [diverges](#a-cast-of-a-state-no-scalar-carries-throws-where-filament-casts-it) |
| [`filled()` / `blank()` convenience predicates](../../../packages/schemas/src/State/Get.php) | [`filled()` / `blank()`](../../../vendor/filament/schemas/src/Components/Utilities/Get.php) | done | — | — |
| [`value()`, the Twig spelling of `__invoke()`](../../../packages/schemas/src/State/Get.php) | — | done | — | [diverges](#value-is-a-sylament-only-reader-because-a-template-cannot-call-the-object) |
| [`skipComponentsChildSchemasWhileSearching(bool)` toggle](../../../packages/schemas/src/State/Get.php) | [`skipComponentsChildSchemasWhileSearching()`](../../../vendor/filament/schemas/src/Components/Utilities/Get.php) | done | — | [diverges](#the-skip-child-schemas-search-state-is-per-call-with-no-static-re-entrancy-stack) |

## Divergences

### A path nothing holds is an error to a field, and null to any other component

A path no component names is read off the host, whose accessor throws when the host has no property for the path's first segment.
Filament's `data_get()` answers null there for every component.
A field keeps the error, because its schema is bound to the host's properties and the path can only be misspelled.
A component that implements no `HasValidationConstraints`, a layout or one that [only displays](component.md#a-component-that-only-displays-is-not-state-bound), reads null instead, because it may sit on a page that has no such property, or in a schema with no host at all.
Only the missing property reads null: one the host has but never initialized, a malformed path and a failing getter surface for every component, save a getter that itself raises Symfony's `NoSuchPropertyException`, which reads as a missing one.
The host is asked for only then, so `$get()` of another component works in a schema rendered without one.

### The skip-child-schemas search state is per-call, with no static re-entrancy stack

Filament keeps a static `array<Component> $skipComponentsChildSchemasWhileSearching`, pushes the current component onto it and pops it in a `finally` around the `getRootContainer()->getComponentByStatePath()` call, and passes `withHidden: true`, `withAbsoluteStatePath: true` and that stack (or `[]` when the `shouldSkipComponentsChildSchemasWhileSearching` flag is off) as named arguments.
The port keeps the mutable flag and its mutator, [`skipComponentsChildSchemasWhileSearching(bool $condition = true): static`](../../../packages/schemas/src/State/Get.php), parameter name included: it mutates `$this` and returns it.
`__invoke` passes `[$this->component]` or `[]` to the two-argument [`HasComponents::getComponentByStatePath(string, array)`](../../../packages/schemas/src/Concerns/HasComponents.php), so each `Get` skips only its own bound component rather than the chain of components whose nested `$get` calls are in flight.
The port's search takes absolute paths and includes hidden components by default, so it needs neither `withHidden` nor `withAbsoluteStatePath`.
The static stack returns if nested-repeater search, where re-entrancy makes it matter, is ported.

### `date()` answers a `DateTimeImmutable` where Filament answers Carbon

Filament's `date()` returns `Carbon::parse($state)`, and no Sylament package requires Carbon, so the port takes [the PHP date type Carbon extends](../translations.md#carbon-types-become-the-php-date-interfaces): a `DateTimeInterface` state is copied with `DateTimeImmutable::createFromInterface()`, a string is parsed by `new DateTimeImmutable()`, and `null` reads as now, as `Carbon::parse(null)` does.
Any other state throws a `LogicException` naming the path, where Carbon's parse raises a `TypeError`.
The return type keeps Filament's PHPDoc conditional on `$isNullable`, with `DateTimeImmutable` in Carbon's place.

### A cast of a state no scalar carries throws where Filament casts it

`string()`, `integer()` and `float()` cast a scalar, `null` or a `Stringable`, as Filament's `(string)`, `(int)` and `(float)` do; an array or another object throws a `LogicException` naming the path, where PHP's cast would warn and answer `'Array'` or fail on the object.
`enum()` answers `null` for a `null` state whatever `$isNullable` says, as a select still empty on a create form holds, where Filament's non-strict `tryFrom(null)` emits a deprecation and answers `null` for a string-backed enum and the `0` case, if any, for an int-backed one.
It passes an `int` or `string` state to `tryFrom()` and throws a `LogicException` naming the path on any other, where Filament's non-strict call coerces a `bool` or a `float` and raises a `TypeError` on an array or an object.
For a string-backed enum it first turns an `int` state into its digits, as Filament's call coerces it.
For an int-backed enum it first turns a string into an `int` by `FILTER_VALIDATE_INT`'s grammar, an optional sign and decimal digits with no leading zero, surrounding whitespace allowed, since a form posts every number as a string.
It throws a `LogicException` naming the path on any other string, including PHP numeric strings outside that grammar (`'05'`, `'10.0'`, `'1e1'`), which Filament's call reads as a case, while it raises a `TypeError` on a non-numeric one such as `'ten'`.
PHPStan at level max refuses a cast of `mixed`, so the readers narrow the state before casting it.

### `value()` is a Sylament-only reader, because a template cannot call the object

Twig resolves a function name at compile time, so a template holding `get` cannot write `get('email')`, and `get.__invoke('email')` leaks PHP's magic name into every template.
`value(string|Component $path = '', bool $isAbsolute = false)` delegates to `__invoke()` with its arguments, so `get.value('email')` reads exactly what `$get('email')` reads in a closure; it is listed with the [names that have no Filament source](../translations.md#names-with-no-filament-source).
