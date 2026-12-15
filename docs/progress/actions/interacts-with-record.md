---
description: The trait that binds an action to a record and resolves its record, class, label and title chains, plus the record key it emits.
ports:
  - vendor/filament/actions/src/Concerns/InteractsWithRecord.php
owns:
  - packages/actions/src/Concerns/InteractsWithRecord.php
---
# InteractsWithRecord (actions)

`Action` overrides the record, record-class, label, plural-label, title and title-attribute getters with Filament's full chains, which [action.md](action.md#the-record-chain-reaches-the-schema-the-component-and-the-host) documents, and `ActionGroup` overrides `getRecord()` and `getRecordClass()` ([action-group.md](action-group.md#actiongroupgetrecord-restates-the-traits-group-fallback-to-satisfy-phpstan)).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`record()` / `hasRecord()` / `getRecord()`](../../../packages/actions/src/Concerns/InteractsWithRecord.php) | [`Concerns/InteractsWithRecord.php`](../../../vendor/filament/actions/src/Concerns/InteractsWithRecord.php) | done | — | [semantics](#a-bound-record-stops-the-walk-even-when-the-record-class-guard-drops-it) · [action.md](action.md#the-record-chain-reaches-the-schema-the-component-and-the-host) |
| [`recordClass()` / `getCustomRecordClass()` / `getRecordClass()`](../../../packages/actions/src/Concerns/InteractsWithRecord.php) | [`Concerns/InteractsWithRecord.php`](../../../vendor/filament/actions/src/Concerns/InteractsWithRecord.php) | done | — | [diverges](#three-guards-read--null-where-filament-reads-filled) · [renames.md](../renames.md#the-model-vocabulary-collapses-onto-record) |
| [`ensureCorrectRecordType()`](../../../packages/actions/src/Concerns/InteractsWithRecord.php) | [`Concerns/InteractsWithRecord.php`](../../../vendor/filament/actions/src/Concerns/InteractsWithRecord.php) | done | — | [semantics](#a-bound-record-stops-the-walk-even-when-the-record-class-guard-drops-it) · [diverges](#three-guards-read--null-where-filament-reads-filled) |
| [`recordLabel()` / `getCustomRecordLabel()` / `getRecordLabel()` / `getTitleCaseRecordLabel()`](../../../packages/actions/src/Concerns/InteractsWithRecord.php) | [`Concerns/InteractsWithRecord.php`](../../../vendor/filament/actions/src/Concerns/InteractsWithRecord.php) | done | — | [renames.md](../renames.md#the-model-vocabulary-collapses-onto-record) · [semantics](#a-record-label-plural-label-or-title-is-a-string-or-a-message-translated-before-it-is-composed) · [diverges](action.md#the-label-and-title-chains-differ-from-filaments-at-the-host-arm-and-for-a-passed-record) · [translations.md](../translations.md#symfonys-kebab-and-title-differ-from-laravels-on-acronyms-a-leading-separator-and-hyphens) |
| [`pluralRecordLabel()` / `getCustomPluralRecordLabel()` / `getPluralRecordLabel()` / `getTitleCasePluralRecordLabel()`](../../../packages/actions/src/Concerns/InteractsWithRecord.php) | [`Concerns/InteractsWithRecord.php`](../../../vendor/filament/actions/src/Concerns/InteractsWithRecord.php) | done | — | [diverges](#the-plural-label-pluralizes-english-unconditionally) · [renames.md](../renames.md#the-model-vocabulary-collapses-onto-record) · [semantics](#a-record-label-plural-label-or-title-is-a-string-or-a-message-translated-before-it-is-composed) · [translations.md](../translations.md#symfonys-kebab-and-title-differ-from-laravels-on-acronyms-a-leading-separator-and-hyphens) |
| [`recordTitle()` / `getCustomRecordTitle()` / `getRecordTitle()` / `hasCustomRecordTitle()`](../../../packages/actions/src/Concerns/InteractsWithRecord.php) | [`Concerns/InteractsWithRecord.php`](../../../vendor/filament/actions/src/Concerns/InteractsWithRecord.php) | done | — | [diverges](#getcustomrecordtitle-returns-null-without-a-record) · [diverges](#three-guards-read--null-where-filament-reads-filled) · [semantics](#a-record-label-plural-label-or-title-is-a-string-or-a-message-translated-before-it-is-composed) · [diverges](action.md#the-label-and-title-chains-differ-from-filaments-at-the-host-arm-and-for-a-passed-record) |
| [`recordTitleAttribute()` / `getCustomRecordTitleAttribute()` / `getRecordTitleAttribute()` / `hasCustomRecordTitleAttribute()`](../../../packages/actions/src/Concerns/InteractsWithRecord.php) | [`Concerns/InteractsWithRecord.php`](../../../vendor/filament/actions/src/Concerns/InteractsWithRecord.php) | done | — | — |
| [`resolveRecordKey()`](../../../packages/actions/src/Concerns/InteractsWithRecord.php) | [`Concerns/InteractsWithRecord.php`](../../../vendor/filament/actions/src/Concerns/InteractsWithRecord.php) | done | — | [diverges](#resolverecordkey-reads-id-and-answers-null-for-a-record-with-no-usable-key) |
| [`translateRecordText()`](../../../packages/actions/src/Concerns/InteractsWithRecord.php) (Sylament-only, protected, `@internal`: turns what a record label or title hook answered into the string every reader interpolates) | — | done | — | [semantics](#a-record-label-plural-label-or-title-is-a-string-or-a-message-translated-before-it-is-composed) |
| [`resolveRecordByType()`](../../../packages/actions/src/Concerns/InteractsWithRecord.php) | [`Action.php`](../../../vendor/filament/actions/src/Action.php) `resolveDefaultClosureDependencyForEvaluationByType()` (`Model::class` and the record's own class) | done | — | [semantics](#a-parameter-typed-with-the-records-class-receives-the-record) |
| `resolveRecordUsing()` and the record-key branch of `getRecord()` | [`Concerns/InteractsWithRecord.php`](../../../vendor/filament/actions/src/Concerns/InteractsWithRecord.php) | skipped | — | [diverges](#record-key-resolution-is-hoisted-to-hasactions) |

## Semantics

### A bound record stops the walk, even when the record-class guard drops it

`getRecord()` returns its own record, run through `ensureCorrectRecordType()`, whenever one is bound, and walks on to the group only when none is.
So `->record($a)->recordClass(B::class)` inside a group holding a real `B` answers `null`, not the group's record: Filament's `if ($record) { return $this->ensureCorrectRecordType($record); }` returns before the group hop, because an explicit binding that does not fit is an error to surface, not a reason to inherit something else.
`ensureCorrectRecordType()` drops a record reached through any hop when the action declares a `recordClass()` the record is not an instance of, which lets `CreateAction::make()->recordClass(Other::class)` sit inside a table or a form bound to something else without inheriting the wrong record.
It passes a non-object through (an array record, a bare key), because a class guard has nothing to say about either.

The own-record gate is `is_object($record) || filled($record)`, because Filament's is bare truthiness, which is true for every object.
A plain `filled()` would count an empty `Countable` or a whitespace-only `Stringable` as blank, so an empty collection bound as a record would fall through to the group instead of stopping.
A filled scalar stops the walk and is returned as the record, where Filament treats it as a record key to resolve ([below](#record-key-resolution-is-hoisted-to-hasactions)).

### A parameter typed with the record's class receives the record

Filament's by-type resolver hands the record to a parameter typed `Model` or the record's own class, behind an `is_a(Model)` precheck.
With no `Model` base to key on, `resolveRecordByType()` hands it to any parameter whose type is a class the record is an instance of, and `Action` and `ActionGroup` consult it ahead of `parent::`.
Three guards stand in for the precheck.
`class_exists()` keeps an interface type, such as `Stringable` or a service interface, from receiving a record that happens to implement it.
A re-entry flag stops the recursion a typed parameter on the `record()` closure itself would cause, since `getRecord()` evaluates that closure and the typed parameter would ask `getRecord()` again.
`instanceof` admits a Doctrine proxy, where an exact match on `$record::class` would not.
Pinned by a row action's `before()` closure typed with the row's class, an action and a group handing the record to a class-typed parameter, a `record()` closure typed with a service, and a service type the record is not left to the container.

### A record label, plural label or title is a string or a message, translated before it is composed

`recordLabel()`, `pluralRecordLabel()` and `recordTitle()` take `string|TranslatableInterface|Closure|null`, and their `getCustom*()` readers translate a message, so every later step receives a string.
`Action` also translates what the host answers through [`getDefaultActionRecordLabel()` and `getDefaultActionRecordTitle()`](interacts-with-actions.md#the-host-record-hooks-may-answer-a-message), then tests the translated answer for `null` with `??` before it falls back on the class label; the `filled()` test applies only to the custom-label and table arms.
`getTitleCaseRecordLabel()` and `getPluralRecordLabel()` then title-case and pluralize the translated text, so both [stay English-shaped](../../internals/i18n.md#plural-and-the-other-english-shapes-stay-english): a developer who needs the right inflection passes `pluralRecordLabel()` and a label already in the case they want.
A record title is record data and is never looked up, so only a message a developer wrote is translated.

## Divergences

### Three guards read `!== null` where Filament reads `filled()`

`getRecordClass()`'s custom-class check, `ensureCorrectRecordType()`'s and `hasCustomRecordTitle()` test `!== null` where Filament tests `filled()`; `hasCustomRecordTitleAttribute()` is `!== null` in both.
The difference is only ever an **empty string**: `->recordClass('')` is answered as the record class, so the guard drops every object record, and `->recordTitle('')` counts as a custom title here and does not upstream.
`Action::getRecordTitle()`'s host arm carries the same delta ([action.md](action.md#the-label-and-title-chains-differ-from-filaments-at-the-host-arm-and-for-a-passed-record)).

### `getCustomRecordTitle()` returns null without a record

Filament guards the title on a record in `getRecordTitle()` (`if ($record)`), and its `getCustomRecordTitle()` evaluates the `recordTitle()` closure with a `null` record when nothing is bound.
The port's [`getCustomRecordTitle()`](../../../packages/actions/src/Concerns/InteractsWithRecord.php) returns `null` before evaluating the closure or reading `recordTitleAttribute()` when there is no record object, because its typed injection keys the record by its own class, which needs an object.
The trait's `getRecordTitle()` is `getCustomRecordTitle() ?? getRecordLabel()`, so this is its record guard too.
Filament also keys the typed injection by `Model::class`, which has no Doctrine counterpart.
The attribute is read through schemas' [`PropertyAccessor::getFromRecord()`](../schemas/property-accessor.md), so a dotted path traverses, and Eloquent's `'->'` JSON-path rewrite is not ported.

### The plural label pluralizes English unconditionally

Filament's `getPluralModelLabel()` pluralizes the singular only when `locale_has_pluralization()` is true, and returns the singular otherwise.
The port's `getPluralRecordLabel()` always pluralizes through [`Sylament\Support\plural()`](../support/helpers.md), whose inflector is English, so a label translated into another language is pluralized as English; the guard is not ported, because a free function reaches no translator ([helpers.md](../support/helpers.md), [i18n.md](../../internals/i18n.md#plural-and-the-other-english-shapes-stay-english)).

### Record-key resolution is hoisted to HasActions

Filament's `getRecord()` detects a scalar "record key" (anything that is not a `Model` or an array) and resolves it through a `resolveRecordUsing` closure stored *on the trait itself*, memoizing the resolved record back onto `$this->record`.
The port drops that branch from `InteractsWithRecord`; a same-named `resolveRecordUsing()` setter and the key resolution live on [`HasActions`](../../../packages/actions/src/Concerns/HasActions.php) (the live-component host trait, Filament's `InteractsWithActions`, per the [Has*/InteractsWith* swap](../renames.md#interface-and-trait-names-are-swapped)), scoped to turning a mounted action's `context.recordKey` into a record before calling `$action->record(...)`.
The two `resolveRecordUsing` methods share a name but not a mechanism: Filament's is a per-action fallback inside `getRecord()`, and the port's is a per-host callback the live-component runtime uses once, at mount time.
Reversible if an action needs to accept a bare record key directly rather than through a live-component mount: `InteractsWithRecord::getRecord()` would then need its own key-detection branch.

### `resolveRecordKey()` reads `id` and answers null for a record with no usable key

The opposite direction, record to key, is not hoisted: [`resolveRecordKey()`](../../../packages/actions/src/Concerns/InteractsWithRecord.php) lives on the trait as Filament has it.
Its object arm has no `Model::getKey()` to call, so it reads `id` through schemas' [`PropertyAccessor::getFromRecord()`](../../../packages/schemas/src/State/PropertyAccessor.php), which is why `Action` and `ActionGroup` compose `CanAccessProperties`, and it treats an `AccessException` (no readable `id`) as no identity, returning null.
That makes it **lenient where the host's twin is strict**: the same unreadable record throws from [`HasTable::getTableRecordKey()`](../tables/has-table.md), because a table building its row index cannot proceed without a key, while an action emitting a mount context can omit one.
They are two implementations of one convention, so a change to one read changes the other.
The array arm keeps Filament's `LogicException` for a missing [`ArrayRecord`](../../../packages/support/src/ArrayRecord.php) key entry, because an array is unambiguously a record and the absent entry is a caller mistake; an entry that is present and blank, or not stringable, returns null where Filament's `strval()` emits `''` or fails.
[`getContext()`](action.md#getcontext-drops-the-record-model-gate) decides when this literal reading answers: a table-bound action over one of its table's records sends the table's key, and an object whose identity is not one scalar field sends none.
That gate sits in the caller rather than here because `ActionGroup` composes this trait without the manager registry the question needs.
