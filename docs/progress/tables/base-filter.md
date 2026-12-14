---
description: 'The root object of the filter tier: `BaseFilter` and the concerns carrying a filter''s identity, visibility, state, schema and query application.'
ports:
  - vendor/filament/tables/src/Filters/BaseFilter.php
  - vendor/filament/tables/src/Filters/Concerns/BelongsToTable.php
  - vendor/filament/tables/src/Filters/Concerns/CanBeHidden.php
  - vendor/filament/tables/src/Filters/Concerns/CanResetState.php
  - vendor/filament/tables/src/Filters/Concerns/CanSpanColumns.php
  - vendor/filament/tables/src/Filters/Concerns/HasColumns.php
  - vendor/filament/tables/src/Filters/Concerns/HasDefaultState.php
  - vendor/filament/tables/src/Filters/Concerns/HasForm.php
  - vendor/filament/tables/src/Filters/Concerns/HasIndicators.php
  - vendor/filament/tables/src/Filters/Concerns/HasLabel.php
  - vendor/filament/tables/src/Filters/Concerns/HasName.php
  - vendor/filament/tables/src/Filters/Concerns/InteractsWithTableQuery.php
  - vendor/filament/tables/src/Filters/Concerns/HasSchema.php
owns:
  - packages/tables/src/Filters/BaseFilter.php
  - packages/tables/src/Filters/Concerns/BelongsToTable.php
  - packages/tables/src/Filters/Concerns/CanBeHidden.php
  - packages/tables/src/Filters/Concerns/CanResetState.php
  - packages/tables/src/Filters/Concerns/CanSpanColumns.php
  - packages/tables/src/Filters/Concerns/HasColumns.php
  - packages/tables/src/Filters/Concerns/HasDefaultState.php
  - packages/tables/src/Filters/Concerns/HasForm.php
  - packages/tables/src/Filters/Concerns/HasIndicators.php
  - packages/tables/src/Filters/Concerns/HasLabel.php
  - packages/tables/src/Filters/Concerns/HasName.php
  - packages/tables/src/Filters/Concerns/InteractsWithTableQuery.php
---
# BaseFilter (tables)

[`Sylament\Tables\Filters\BaseFilter`](../../../packages/tables/src/Filters/BaseFilter.php) is the root object of the filter tier: a support [`Component`](../support/component.md) composing the `Filters\Concerns\` traits that carry a filter's identity, visibility, state, schema and query application.
It ports Filament's [`Filters\BaseFilter`](../../../vendor/filament/tables/src/Filters/BaseFilter.php) and the concerns it composes.
[`Indicator`](indicator.md) is tracked separately, because it is a component of its own rather than a concern, and so is each subclass — [`Filter`](filter.md), [`SelectFilter`](select-filter.md) and [`TernaryFilter`](ternary-filter.md).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`make()` / `getDefaultName()`](../../../packages/tables/src/Filters/BaseFilter.php) | [`BaseFilter::make()`](../../../vendor/filament/tables/src/Filters/BaseFilter.php) | done | — | [diverges](#the-name-moves-from-the-constructor-to-a-setter) |
| [`getActiveCount()`](../../../packages/tables/src/Filters/BaseFilter.php) | [`BaseFilter::getActiveCount()`](../../../vendor/filament/tables/src/Filters/BaseFilter.php) | done | — | — |
| [`$filter` / `$liveComponent` / `$table` closure injections](../../../packages/tables/src/Filters/BaseFilter.php) | [`resolveDefaultClosureDependencyForEvaluationByName()`](../../../vendor/filament/tables/src/Filters/BaseFilter.php) | done | — | — |
| [`table()` / `getTable()` / `getLiveComponent()` / `getState()` / `getFormState()`](../../../packages/tables/src/Filters/Concerns/BelongsToTable.php) | [`Concerns\BelongsToTable`](../../../vendor/filament/tables/src/Filters/Concerns/BelongsToTable.php) | done | — | [diverges](#the-state-readers-are-guarded-because-the-contract-does-not-declare-them) |
| [`hidden()` / `visible()` / `hiddenOn()` / `visibleOn()` / `isHidden()` / `isVisible()`](../../../packages/tables/src/Filters/Concerns/CanBeHidden.php) | [`Concerns\CanBeHidden`](../../../vendor/filament/tables/src/Filters/Concerns/CanBeHidden.php) | done | — | — |
| [`resetState()` / `getResetState()`](../../../packages/tables/src/Filters/Concerns/CanResetState.php) | [`Concerns\CanResetState`](../../../vendor/filament/tables/src/Filters/Concerns/CanResetState.php) | done | — | — |
| [`columnSpan()` / `columnSpanFull()` / `columnStart()` and their getters](../../../packages/tables/src/Filters/Concerns/CanSpanColumns.php) | [`Concerns\CanSpanColumns`](../../../vendor/filament/tables/src/Filters/Concerns/CanSpanColumns.php) | done | — | [semantics](#the-span-getters-return-raw-closures) |
| [`columns()` / `getColumns()`](../../../packages/tables/src/Filters/Concerns/HasColumns.php) | [`Concerns\HasColumns`](../../../vendor/filament/tables/src/Filters/Concerns/HasColumns.php) | done | — | — |
| [`default()` / `getDefaultState()`](../../../packages/tables/src/Filters/Concerns/HasDefaultState.php) | [`Concerns\HasDefaultState`](../../../vendor/filament/tables/src/Filters/Concerns/HasDefaultState.php) | done | — | — |
| [`indicator()` / `indicateUsing()` / `getIndicators()` / `getIndicator()`](../../../packages/tables/src/Filters/Concerns/HasIndicators.php) | [`Concerns\HasIndicators`](../../../vendor/filament/tables/src/Filters/Concerns/HasIndicators.php) | done | — | [semantics](#a-string-array-key-becomes-the-chips-remove-field) · [diverges](#the-default-chip-is-one-indicator-state-message) |
| [`label()` / `getLabel()`](../../../packages/tables/src/Filters/Concerns/HasLabel.php) | [`Concerns\HasLabel`](../../../vendor/filament/tables/src/Filters/Concerns/HasLabel.php) | done | — | [semantics](#a-label-is-a-string-a-markup-or-a-message-translated-in-the-getter) · [translations.md](../translations.md#symfonys-kebab-and-title-differ-from-laravels-on-acronyms-a-leading-separator-and-hyphens) |
| [`translateLabel()` / `shouldTranslateLabel`](../../../packages/tables/src/Filters/Concerns/HasLabel.php) | [`Concerns\HasLabel`](../../../vendor/filament/tables/src/Filters/Concerns/HasLabel.php) | done | — | [semantics](#a-label-is-a-string-a-markup-or-a-message-translated-in-the-getter) |
| [`name()` / `getName()`](../../../packages/tables/src/Filters/Concerns/HasName.php) | [`Concerns\HasName`](../../../vendor/filament/tables/src/Filters/Concerns/HasName.php) | done | — | — |
| [`form()` / `modifyFormFieldUsing()` / `getFormSchema()` / `hasForm()` / `getFormField()`](../../../packages/tables/src/Filters/Concerns/HasForm.php) | [`Concerns\HasForm`](../../../vendor/filament/tables/src/Filters/Concerns/HasForm.php) | done | — | [diverges](#default-is-refused-on-a-filter-with-a-form) |
| `schema()` / `getSchemaComponents()` / `hasSchema()` / `getSchema()` (deprecated; `form()` / `getFormSchema()` / `hasForm()` / `getForm()` replace them) | [`Concerns\HasSchema`](../../../vendor/filament/tables/src/Filters/Concerns/HasSchema.php) · [`Concerns\HasForm`](../../../vendor/filament/tables/src/Filters/Concerns/HasForm.php) | skipped | — | [diverges](#the-schema-aliases-are-not-ported) |
| [`getForm()` — the filter's live child schema](../../../packages/tables/src/Filters/Concerns/HasForm.php) | [`Concerns\HasForm::getForm()`](../../../vendor/filament/tables/src/Filters/Concerns/HasForm.php) | done | — | [semantics](#getform-is-unguarded-where-the-state-readers-beside-it-are-not) |
| [`apply()` / `applyToBaseQuery()` / `query()` / `baseQuery()` / `modifyQueryUsing()` / `modifyBaseQueryUsing()` / `excludeWhenResolvingRecord()`](../../../packages/tables/src/Filters/Concerns/InteractsWithTableQuery.php) | [`Concerns\InteractsWithTableQuery`](../../../vendor/filament/tables/src/Filters/Concerns/InteractsWithTableQuery.php) | done | — | [diverges](#there-is-no-closure-where-group-around-apply) · [semantics](#isactive-is-an-opt-out-not-an-opt-in) |
| [`makeStateIndicator()`](../../../packages/tables/src/Filters/Concerns/HasIndicators.php) | — (Filament joins the chip text inline in each filter) | done | — | [diverges](#the-default-chip-is-one-indicator-state-message) |

## Semantics

### `getForm()` is unguarded where the state readers beside it are not

`getForm()` reads the filter's live child schema off `$this->getLiveComponent()->getTableFiltersForm()` with no `method_exists()` check, two files away from `BelongsToTable`'s `getState()` / `getFormState()`, which [carry one and throw when it fails](#the-state-readers-are-guarded-because-the-contract-does-not-declare-them).
The asymmetry is not an oversight and not a style drift: `getTableFiltersForm()` is [on the contract](interacts-with-table.md#a-member-is-on-the-contract-when-something-outside-the-host-trait-calls-it) and the two state readers are not, so `getLiveComponent()` — typed `InteractsWithTable` — answers the first call at level max and cannot answer the other two.
A guard here would be unreachable code guarding a declared method; a guard there is the only thing standing between a contract-satisfying host and a fatal.
Both disappear the same way, by the contract growing, and the rule for adding a guard is the same either way: check what the interface declares, not what the trait happens to supply.

### The span getters return raw closures

`getColumnSpan()` and `getColumnStart()` do not evaluate.
The values are forwarded verbatim to the schema `Group` the table builds per filter, and the `Group` evaluates them itself with its own injections; evaluating here would resolve them against the filter instead.

### A string array key becomes the chip's remove field

`indicateUsing()` may return a keyed map, and a **string** key is taken as the field name the chip removes — `['value' => 'Published']` produces an indicator whose `getRemoveField()` is `value`, which the indicators row turns into `removeTableFilter(filterName, field)`.
An integer key (a plain list) leaves the field null, so removing the chip clears the whole filter.

### `isActive` is an opt-out, not an opt-in

`apply()` and `applyToBaseQuery()` each consult `$data['isActive']` only when the key is present: `!(bool) ($data['isActive'] ?? true)`.
Both passes carry the same pair of guards, the hidden check included.
A filter whose schema has no `isActive` field — every `SelectFilter`, every custom `form()` — therefore applies unconditionally once it has a query callback, while a checkbox `Filter` skips when unticked.
The indicator default runs the opposite polarity (`$state['isActive'] ?? false`), so an unticked filter shows no chip; that asymmetry is Filament's and is preserved.

The three guards run in a different **order** than Filament's, which checks `isHidden()` first and the callback second.
Ours probes for the callback first, so a filter that declares none never evaluates its visibility closure.
The outcome is identical either way — all three arms return the untouched builder — so the order is a cheapness choice, not a behavioural one.

### A label is a string, a Markup or a message, translated in the getter

`label()` takes `string|Markup|Template|TranslatableInterface|Closure|null`, `placeholder()` and `indicator()` take a message too, and each getter translates through the filter's translator, so the label that doubles as the form field's label and the default chip text is always a string or a `Markup`.
A plain string stays a literal unless `translateLabel()` is on: then a string label, the name-derived one included, is handed to the translator as a key in the default `messages` domain, as Filament does.
The name-derived default label is `u($name)->before('.')->kebab()->replace('-', ' ')->title()`, the same output as Filament's `str()->before('.')->kebab()->replace(['-', '_'], ' ')->ucfirst()` (`is_featured` → `Is featured`), because `kebab()` already turns the underscore into a hyphen.

## Divergences

### The name moves from the constructor to a setter

Filament's `final __construct(string $name)` is dropped, as everywhere else in the port — the resolver path takes no constructor arguments.
`make()` resolves the name (argument, then `static::getDefaultName()`), refuses a blank one with Filament's message shape, then `newInstance()` → `name()` → `configure()`, matching [`Column::make()`](column.md) exactly.

### `default()` is refused on a filter with a `form()`

Filament's `getFormSchema()` returns an explicit schema as it is, so a `default()` on such a filter seeds nothing: it only fills the filter's own field, which the schema replaces.
`getFormSchema()` throws a `LogicException` when a filter holding a `form()` also holds a default the developer's own chain set after `make()` returned, because a default that silently does nothing reads as a filter that starts applied.
A default that `setUp()` or a `configureUsing()` closure sets (inside `configure()`) is never refused and stays unread on such a filter, so `Filter::configureUsing(fn (Filter $filter) => $filter->default())` still starts every checkbox filter applied.
The defaults of that filter belong on the `default()` of the fields of its form.

### The state readers are guarded because the contract does not declare them

`getState()` and `getFormState()` reach `getTableFilterState()` / `getTableFilterFormState()` on the host, and [`InteractsWithTable`](has-table.md) does not declare either: the contract grows only with what a shipped template reads off the host, and these are read from PHP.
So both are `method_exists()`-guarded and throw a `LogicException` naming [`HasTable`](has-table.md) when absent.
That is not defensive padding — `InteractsWithTable` is implementable by hand, and the alternative failure is a table that silently filters nothing.
PHPStan narrows the guarded call to `mixed`, which a private normalizer turns back into `array<string, mixed>`, so shipped source carries no inline ignore.
That last part is a **static** claim rather than a runtime guarantee: the normalizer casts each key with `(string)`, and PHP canonicalises a numeric string key straight back to an integer, so a bag that arrives keyed `0` stays keyed `0`.
The shipped host never produces that case — [`getTableFilterState()`](host-has-filters.md#one-filter-slice-is-a-plain-array-read-not-a-propertyaccessor-walk) reads a slice that is not field-keyed as `null`, so the normalizer sees `[]` — leaving the cast live only for a host that answers these methods by hand.
Nothing downstream reads a filter slice positionally — every key is a field name a schema wrote — so the declared shape is the one every consumer needs and the residue is unreachable in practice.

### There is no closure-where group around `apply()`

Filament wraps the whole apply pass in one `$query->where(function (Builder $q) …)` so a filter's internal `orWhere` cannot leak into the search or another filter.
DQL has no closure-where.
Both passes run sequentially on the one builder via `andWhere()` composition instead — correct for the AND-shaped mainstream, and a filter needing internal OR writes the idiomatic `$query->andWhere($query->expr()->orX(…))`.
The consumer footgun this leaves: a bare `->orWhere()` inside a filter callback widens the **whole** query, search included.
The base/apply split survives as ordering only.

### The `schema()` aliases are not ported

Filament's `HasForm` declares `form()`, `getFormSchema()`, `hasForm()` and `getForm()`, and keeps `schema()`, `getSchemaComponents()`, `hasSchema()` and `getSchema()` beside them as one-line delegates marked `@deprecated`, with `Concerns\HasSchema` itself a deprecated trait that only composes `HasForm` (v5.12.0 marks the trait "Use `HasForm` instead" and `schema()` "Use `form()` instead").
Its [custom-filter guide](../../../vendor/filament/tables/docs/03-filters/05-custom.md) writes `->form([...])`.
A deprecated Filament member [is not ported](../renames.md#a-deprecated-filament-member-is-not-ported), so the port ships Filament's names and the [renames table](../renames.md#renames) carries the row for the deprecated four.
The property that holds the declaration is `$formSchema`, as Filament's.

### The default chip is one `<indicator>: <state>` message

`makeStateIndicator()` is the protected seam a filter's `getIndicators()` builds its default chip through: it wraps the indicator and the state in the port-added `table.filters.state_indicator` message, `{indicator}: {state}`, so a locale words the pair, where Filament joins the two in code.
An indicator that is already an `Indicator` passes through untouched, and a `Markup` one is [reduced to its text](table.md#a-markup-that-goes-into-a-message-reads-as-its-text) before it enters the message.
`getIndicators()` wraps a message an `indicateUsing()` closure answers in a chip, and `getIndicator()` translates a message given to `indicator()`.
