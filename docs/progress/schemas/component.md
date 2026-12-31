---
description: The base class every schema component extends — container membership, child schemas, identity, headings, closure injection and state.
ports:
  - vendor/filament/schemas/src/Components/Component.php
  - vendor/filament/schemas/src/Components/Concerns/BelongsToContainer.php
  - vendor/filament/schemas/src/Components/Concerns/CanBeGridContainer.php
  - vendor/filament/schemas/src/Components/Concerns/CanBeRepeated.php
  - vendor/filament/schemas/src/Components/Concerns/Cloneable.php
  - vendor/filament/schemas/src/Components/Concerns/HasChildComponents.php
  - vendor/filament/schemas/src/Components/Concerns/HasFieldWrapper.php
  - vendor/filament/schemas/src/Components/Concerns/HasHeadings.php
  - vendor/filament/schemas/src/Components/Concerns/HasId.php
  - vendor/filament/schemas/src/Components/Concerns/HasKey.php
  - vendor/filament/schemas/src/Components/Concerns/HasState.php
owns:
  - packages/schemas/src/Components/Component.php
  - packages/schemas/src/Components/Concerns/BelongsToContainer.php
  - packages/schemas/src/Components/Concerns/CanBeGridContainer.php
  - packages/schemas/src/Components/Concerns/CanBeRepeated.php
  - packages/schemas/src/Components/Concerns/Cloneable.php
  - packages/schemas/src/Components/Concerns/HasChildComponents.php
  - packages/schemas/src/Components/Concerns/HasConstantState.php
  - packages/schemas/src/Components/Concerns/HasFieldWrapper.php
  - packages/schemas/src/Components/Concerns/HasHeadings.php
  - packages/schemas/src/Components/Concerns/HasId.php
  - packages/schemas/src/Components/Concerns/HasKey.php
  - packages/schemas/src/Components/Concerns/HasState.php
---
# Component (schemas)

[`Sylament\Schemas\Components\Component`](../../../packages/schemas/src/Components/Component.php) is the base class every schema component extends.
It subclasses the support [`ViewComponent`](../support/view-component.md) and layers on the schema component model: container membership, child schemas, identity (`id`/`key`), visibility, headings, and the `$get`/`$set`/state machinery.

Only what this class adds over `ViewComponent` is tracked here.
The base `evaluate()` / `Configurable` machinery is audited in [`support/component.md`](../support/component.md), and the support-level traits it also composes are tracked in [`can-order-columns.md`](../support/can-order-columns.md), [`can-span-columns.md`](../support/can-span-columns.md), [`has-extra-attributes.md`](../support/has-extra-attributes.md) and, for `CanGrow`, [`tables/column.md`](../tables/column.md).
The cross-component schema concerns it composes have their own files: the record binding [`BelongsToRecord`](component-belongs-to-record.md), [`CanAccessProperties`](property-accessor.md), [`CanBeDisabled`](can-be-disabled.md), [`CanBeHidden`](can-be-hidden.md), [`HasActions`](has-actions.md), [`HasColumns`](has-columns.md), [`HasGap`](has-gap.md), [`HasNullableBranch`](has-nullable-branch.md) and [`HasStateBindingModifiers`](has-state-binding-modifiers.md).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [Trait composition](../../../packages/schemas/src/Components/Component.php) | [`Component.php`](../../../vendor/filament/schemas/src/Components/Component.php) | in progress | — | [detail](#trait-composition-ports-a-subset-of-filaments) |
| [`$evaluationIdentifier = 'component'`](../../../packages/schemas/src/Components/Component.php) | [`Component.php`](../../../vendor/filament/schemas/src/Components/Component.php) | done | — | — |
| [`resolveDefaultClosureDependencyForEvaluationByName()`](../../../packages/schemas/src/Components/Component.php) (get/set/state/rawState/liveComponent/parentRepeaterItemIndex/record/operation/context) | [`Component.php`](../../../vendor/filament/schemas/src/Components/Component.php) | done | — | [diverges](#the-model-key-is-absent-from-the-by-name-closure-dependency-map) |
| [`resolveDefaultClosureDependencyForEvaluationByType()`](../../../packages/schemas/src/Components/Component.php) (Get/Set/record) | [`Component.php`](../../../vendor/filament/schemas/src/Components/Component.php) | done | — | [diverges](#type-based-closure-resolution-probes-the-record-instead-of-gating-on-model) |
| [`getExtraTemplateData()`: `get`, `operation`, `record`](../../../packages/schemas/src/Components/Component.php) | [`getExtraViewData()`](../../../vendor/filament/schemas/src/Components/Component.php) | done | — | [semantics](#a-components-template-receives-get-operation-and-record-and-every-override-merges-them) |
| `toSchemaHtml()` render wrapper | [`toSchemaHtml()`](../../../vendor/filament/schemas/src/Components/Component.php) | blocked | live-component-state | [detail](#the-render-wrappers-client-half-waits-on-the-live-component-state-runtime) |
| `renderWrapperBladeComponent()` | [`renderWrapperBladeComponent()`](../../../vendor/filament/schemas/src/Components/Component.php) | skipped | — | [diverges](#renderwrapperbladecomponent-is-a-blade-shim-with-no-twig-counterpart) |
| `$viewIdentifier = 'schemaComponent'` | [`Component.php`](../../../vendor/filament/schemas/src/Components/Component.php) | skipped | — | [diverges](../support/view-component.md#the-instance-is-always-exposed-as-component) |
| [`BelongsToContainer`](../../../packages/schemas/src/Components/Concerns/BelongsToContainer.php) | [`Concerns/BelongsToContainer.php`](../../../vendor/filament/schemas/src/Components/Concerns/BelongsToContainer.php) | in progress | — | [detail](#belongstocontainer-lacks-getmodelrootcontainer-and-the-re-parenting-flush) · [diverges](#belongstocontainer-gains-a-sylament-only-getlivecomponentornull-peek) |
| [`HasChildComponents`](../../../packages/schemas/src/Components/Concerns/HasChildComponents.php) | [`Concerns/HasChildComponents.php`](../../../vendor/filament/schemas/src/Components/Concerns/HasChildComponents.php) | in progress | — | [detail](#haschildcomponents-only-the-materialization-core-is-ported) · [schema.md](schema.md#a-message-child-is-an-escaped-text) · [schema.md](schema.md#a-clone-copies-each-action-and-action-group-through-its-own-getclone) · [semantics](#childcomponents-replaces-a-keys-contents-instead-of-appending) · [diverges](#only-the-default-child-schema-cache-is-ported) · [diverges](#componentschildcomponents-accept-a-single-component-not-just-an-array) · [diverges](#getchildschemas-drops-the-withhidden-parameter) · [diverges](#a-component-that-only-displays-is-not-state-bound) · [diverges](#whether-a-layout-holds-state-is-answered-without-running-a-closure) · [diverges](#a-walk-over-live-state-passes-by-the-items-a-component-only-shows) |
| `schema()` alias of `components()` | [`Concerns/HasChildComponents.php`](../../../vendor/filament/schemas/src/Components/Concerns/HasChildComponents.php) | skipped | — | [diverges](#the-schema-alias-is-not-ported) |
| `getChildComponentContainer()` / `getChildComponentContainers()` / `clearCachedDefaultChildSchemas()`, deprecated for `getChildSchema()` / `getChildSchemas()` / `clearCachedChildSchemas()` | [`Concerns/HasChildComponents.php`](../../../vendor/filament/schemas/src/Components/Concerns/HasChildComponents.php) | skipped | — | [renames.md](../renames.md#a-deprecated-filament-member-is-not-ported) |
| [`HasFieldWrapper`](../../../packages/schemas/src/Components/Concerns/HasFieldWrapper.php) (`fieldWrapperView()`, `getFieldWrapperView()`, `getCustomFieldWrapperView()`) | [`Concerns/HasFieldWrapper.php`](../../../vendor/filament/schemas/src/Components/Concerns/HasFieldWrapper.php) | done | — | [semantics](#a-components-field-wrapper-resolves-its-own-view-then-its-containers-then-forms-default) · [schema.md](schema.md#a-schemas-field-wrapper-view-reaches-one-component-up) |
| [`HasEntryWrapper`](../../../packages/schemas/src/Components/Concerns/HasEntryWrapper.php) | [`Concerns/HasEntryWrapper.php`](../../../vendor/filament/schemas/src/Components/Concerns/HasEntryWrapper.php) | done | — | [has-entry-wrapper.md](has-entry-wrapper.md) |
| [`HasInlineLabel`](../../../packages/schemas/src/Components/Concerns/HasInlineLabel.php) | [`Concerns/HasInlineLabel.php`](../../../vendor/filament/schemas/src/Components/Concerns/HasInlineLabel.php) | done | — | [has-inline-label.md](has-inline-label.md) |
| [`HasId`](../../../packages/schemas/src/Components/Concerns/HasId.php) | [`Concerns/HasId.php`](../../../vendor/filament/schemas/src/Components/Concerns/HasId.php) | done | — | — |
| [`HasState`](../../../packages/schemas/src/Components/Concerns/HasState.php) | [`Concerns/HasState.php`](../../../vendor/filament/schemas/src/Components/Concerns/HasState.php) | in progress | — | [detail](#hasstate-lacks-hydratestatepartially) · [detail](#afterstateupdated-runs-are-keyed-by-the-hook-object-not-by-its-registration) · [semantics](#a-defaults-fill-nulls-a-defaultless-component-and-the-shared-record-is-what-protects-a-containers-default) · [semantics](#dehydration-prunes-around-shared-state-paths-and-pathless-components) · [semantics](#the-mutatestateforvalidation-members-mutate-the-runners-copy-of-one-path) · [diverges](#afterstateupdated-firing-and-bubbling-move-out-of-the-trait-to-the-livecomponent-host) · [diverges](#child-schema-recursion-moves-from-the-component-trait-up-to-the-schema-trait) · [diverges](#getrawstate-returns-null-not--for-a-pathless-component-and-skips-blank-to-null-coercion) · [diverges](#cachedabsolutestatepath-uses-an-explicit-has-flag-instead-of-an-unset-typed-property) · [diverges](#a-component-that-only-displays-is-not-state-bound) · [diverges](#whether-a-layout-holds-state-is-answered-without-running-a-closure) |
| [Constant state: `getConstantStateUsing()` / `constantState()` / `separator()` / `getSeparator()` / `distinctList()` / `isDistinctList()` / `getConstantState()` / `getConstantStatePath()` / `isConstantStateFromRawState()`](../../../packages/schemas/src/Components/Concerns/HasConstantState.php) | [`Concerns/HasState.php`](../../../vendor/filament/schemas/src/Components/Concerns/HasState.php) | done | — | [semantics](#a-component-reads-its-constant-state-anew-each-time-and-its-items-carry-their-records) · [diverges](#constant-state-is-read-by-the-record-walk-and-state-derived-from-relationships-is-not-ported) · [diverges](#a-component-at-its-containers-own-path-shows-all-of-its-constant-state) · [diverges](#a-closure-that-asks-for-the-constant-state-it-computes-throws) |
| `getGetCallback()` / `getSetCallback()`, deprecated for `makeGetUtility()` / `makeSetUtility()` | [`Concerns/HasState.php`](../../../vendor/filament/schemas/src/Components/Concerns/HasState.php) | skipped | — | [renames.md](../renames.md#a-deprecated-filament-member-is-not-ported) |
| `isConcealed()`, deprecated for the document `invalid` listener | [`Component.php`](../../../vendor/filament/schemas/src/Components/Component.php) | skipped | — | [schemas-bundle.md](schemas-bundle.md#a-hidden-invalid-control-reveals-its-containers-before-the-browser-reports-it) |
| [`HasKey`](../../../packages/schemas/src/Components/Concerns/HasKey.php) | [`Concerns/HasKey.php`](../../../vendor/filament/schemas/src/Components/Concerns/HasKey.php) | done | — | [live-component.md](live-component.md#the-host-id-is-minted-by-the-host-because-ux-has-no-stable-component-id) |
| [`HasHeadings`](../../../packages/schemas/src/Components/Concerns/HasHeadings.php) | [`Concerns/HasHeadings.php`](../../../vendor/filament/schemas/src/Components/Concerns/HasHeadings.php) | done | — | — |
| [`CanBeGridContainer`](../../../packages/schemas/src/Components/Concerns/CanBeGridContainer.php) | [`Concerns/CanBeGridContainer.php`](../../../vendor/filament/schemas/src/Components/Concerns/CanBeGridContainer.php) | done | — | — |
| [`CanBeRepeated`](../../../packages/schemas/src/Components/Concerns/CanBeRepeated.php) | [`Concerns/CanBeRepeated.php`](../../../vendor/filament/schemas/src/Components/Concerns/CanBeRepeated.php) | done | — | [diverges](#canberepeated-discriminates-on-haskeyeditems-not-on-a-forms-type) |
| [`Cloneable`](../../../packages/schemas/src/Components/Concerns/Cloneable.php) (`afterCloned()` / `getClone()`) | [`Concerns/Cloneable.php`](../../../vendor/filament/schemas/src/Components/Concerns/Cloneable.php) | done | — | [diverges](#canberepeated-discriminates-on-haskeyeditems-not-on-a-forms-type) · [has-actions.md](has-actions.md#each-component-holds-actions-of-its-own) |

## Details

### Trait composition ports a subset of Filament's

The base composes container membership, child schemas, identity, visibility, headings, the field wrapper and state, plus the record binding, actions, the shared column and gap concerns, `CanBeGridContainer`, `CanBeRepeated` and `Cloneable` — enough to drive Section and the forms `Field` slots.
Filament's traits not on it are `CanBeLiberatedFromContainerGrid`, `CanPartiallyRender`, `CanPoll`, `HasMaxWidth` and `HasMeta`; each is an Unported row in the [schemas README](README.md#unported), and nothing in the composed set waits on them.

### The render wrapper's client half waits on the live-component-state runtime

Filament's `toSchemaHtml()` wraps each component in an outer element carrying grid-column attributes, `wire:key`, `wire:poll`, `wire:partial`, an `x-data="filamentSchemaComponent"` binding with `x-bind:class` visibility toggling, a `<fieldset disabled>` swap for a client-side visibility condition and max-width and growable classes, around an inner `fi-sc-component` div.
The port renders the server half from the parent schema's template instead: [`Schema/index.html.twig`](../../../packages/schemas/templates/partials/Schema/index.html.twig) wraps every visible child in a `div` around an inner `sy-sc-component` div, carrying `sy_grid_column()` in a grid schema, the `sy-growable` class on a growable child of an inline schema and `sy-grid-ctn` on the inner div of a child that is a `gridContainer()`, and [renders no hidden placeholders](schema.md#the-schema-renders-visible-children-only-without-hidden-placeholders).
Missing is everything the client reads: the polling and partial-render attributes (`CanPoll` and `CanPartiallyRender` are unported), the visibility expressions ([`visibleJs()` / `hiddenJs()`](can-be-hidden.md#the-js-visibility-variants-wait-on-the-live-component-state-runtime), blocked on the same runtime), the fieldset swap that keeps a client-hidden control out of native validation, and the `fi-width-*` class (`HasMaxWidth`).
The client scope Filament builds there, `getAlpineScopeConfiguration()`, is the one reader of a schema's `isEmbeddedInParentComponent()`: it points an embedded schema's components at their parent component's state path, so the flag `Field`, `FusedGroup` and `Section` set on their inline slots waits with it.

### BelongsToContainer lacks getModelRootContainer() and the re-parenting flush

`container()`, `getContainer()`, `getRootContainer()` and `getLiveComponent()` (Filament's `getLivewire()`) are ported.
Filament's `container()` flushes the component's cached hierarchy when it is re-parented to a different schema: `flushCachedHierarchy()` clears the cached absolute key, inheritance key and state path, the parent-repeater memo and `$rootContainer`, and flushes the hierarchy of the cached child schemas.
The port's `container()` is a plain assignment and it has neither `flushCachedHierarchy()` nor `hasContainer()`, so a component moved to a second schema after a cached read keeps the answers it computed under the first.
Missing too is `getModelRootContainer()`, `@internal` upstream, which walks the parent chain to the outermost container bound to the same record.
Filament's only callers are the relationship-entangling components, where it roots the walk that collects every component naming one relationship so the first of them fills and saves for all; the port [refuses that merge outright](entangles-state-with-singular-relationship.md#two-components-entangling-one-relationship-throw-rather-than-merge), and the record-relative machinery reads `getRecordClass()`'s container fallback through `getRootContainer()`.
It is wanted when that refusal is reversed — teaching the record path map to fold several subtree owners at one path — renamed off the `model` vocabulary with the rest.

### HasChildComponents: only the materialization core is ported

`components()`, `childComponents()`, `getChildSchema()`, `getChildSchemas()`, `getDefaultChildSchemas()`, `makeChildSchema()`, `configureChildSchema()`, `clearCachedChildSchemas()` and `cloneChildComponents()` are ported and drive real consumers (Section, the forms `Field` schema slots).
`getChildSchemas()` never materializes the implicit `default` schema during a state walk — only an explicit `getChildSchema()` call does — so a component with no child components yields no phantom schema.
The default-child-schema cache is ported too — `getCachedDefaultChildSchemas()`, the `areCachedDefaultChildSchemasFresh()` seam, the unknown-key fallback in `getChildSchema()`, the cached-map spread in `getChildSchemas()`, and invalidation from `childComponents()` and `cloneChildComponents()` — the seam the Repeater's per-item schemas ride ([repeater.md](../forms/repeater.md)); Filament's per-key cache is not ([diverges](#only-the-default-child-schema-cache-is-ported)).
Left: the `getChildComponents()` and `getDefaultChildComponents()` helpers, and Filament's cache bookkeeping around them — `getCachedChildSchemas()`, `isChildSchemaCached()`, `clearCachedComponentsByStatePath()`, `flushCachedChildSchemaHierarchies()`, the per-key `isCachedDefaultChildSchemaFresh()` hooks and the recursion guards `$isEvaluatingDefaultChildSchemas` and `$evaluatingChildSchemaKeys`.
The Sylament-only `hasPathBearingDescendants()`, `ownsRecordSubtree()` and `routesNestedRelationshipHookAt()` sit on this trait and are documented with the record walks that call them ([component-belongs-to-record.md](component-belongs-to-record.md), [has-nullable-branch.md](has-nullable-branch.md)).

### HasState lacks hydrateStatePartially()

The state engine is ported: state-path composition, raw and cast read-write through the [PropertyAccessor seam](property-accessor.md), state casts, defaults, hydration, the dehydration prune and mutate walk, the `afterStateUpdated` registry, the validation-mutation trio and the validation flag trio (`validatedWhenNotDehydrated()`, `isValidatedWhenNotDehydrated()`, `isNeitherDehydratedNorValidated()`, the guard [`Schema::getValidationConstraints()`](can-be-validated.md) skips on).
`formatStateUsing()` registers an `afterStateHydrated()` closure that writes the evaluated callback back through `state()`.
`hydrateStatePartially()`, Filament's re-hydration of a subset of state paths for partial rendering, waits on the unported `CanPartiallyRender` concern.
The public `shouldUpdateValidatedStateAfterBeforeStateDehydratedRuns()` getter is not ported; `callBeforeStateDehydrated()` reads the flag it reports directly.
Every other absent member is a divergence below: state derived from relationships, the `afterStateUpdated` orchestrator and its JS hooks, and `resolveRelativeKey()` with it.

### `afterStateUpdated()` runs are keyed by the hook object, not by its registration

Filament numbers each `afterStateUpdated()` registration with `$afterStateUpdatedHookIndex` and keys a run by that number and a hash of the state ([`afterStateUpdated()`, `callAfterStateUpdatedHooks()`](../../../vendor/filament/schemas/src/Components/Concerns/HasState.php)), and `clearAfterStateUpdatedHooks()` leaves the counter where it is.
So one closure registered twice runs twice per state, and a hook registered again after a clear or an `afterStateUpdated(null)` runs even when the state is unchanged.
The port keys a run by the closure's `spl_object_id()` ([`callAfterStateUpdatedHooks()`](../../../packages/schemas/src/Components/Concerns/HasState.php)), so the second registration of one closure is skipped, a re-registration after a clear is skipped until the state changes, and a new closure that reuses a collected closure's object id inherits its record.
**Next step:** number each registration in `afterStateUpdated()` with a counter a clear does not reset, store the hook under that number, and key `$executedAfterStateUpdatedCallbacks` by it.

## Semantics

### A defaults fill nulls a defaultless component, and the shared record is what protects a container's default

`Schema::fill()` with no argument runs `hydrateState(applyDefaults: true)`, and that pass is a **replacement**, not a gap-filler: a component declaring a default gets it written over whatever the bag held, and a component declaring **none** gets `rawState(null)`.
Both arms are Filament's ([`hydrateDefaultState`](../../../vendor/filament/schemas/src/Components/Concerns/HasState.php)), and the second is the one that reads like a bug — a defaults fill wiping state where no default was ever declared — so it is the one that gets "fixed" back into a skip.

A skip breaks a reset: a `SelectFilter` builds a `Select` that takes a `default()` only when the *filter* declares one, so under a skip `resetTableFiltersForm()` leaves an applied `status` value standing in both bags while the sibling `Filter` — a `Checkbox`, which declares `default(false)` in its own `setUp()` — clears.
The asymmetry is only reachable when the bag already holds state at fill time, which is why every mount-time fill looks right either way ([the table side](../tables/host-has-filters.md#filter-mutations-reset-the-page-and-flush-the-record-cache)).

The null-write cannot stand alone, and that is what `$hydratedDefaultState` is for.
It is a by-ref record, threaded through the whole walk by the [`Schema`](schema.md)-level `hydrateState()`, of every default already written, keyed by absolute state path; a component whose path the record already covers returns untouched.
Without it, a container's default is destroyed by its own children: `Group::make([...])->statePath('author')->default(['name' => 'Ada'])` writes the whole map, and then the defaultless `author.name` inside it — visited next, because the walk hydrates a component before it descends into its child schemas — nulls the very key the parent just filled.
With the record, `author.name` is already covered and skips; its sibling `author.surname`, which the parent default never mentioned, is not covered and still nulls.
Both halves are pinned.

A container whose child schemas derive from its state — a repeater, whose item schemas are keyed by the items it holds — is protected by the order instead: the walk reads its child schemas only after its own default has been written, so it descends into the items that default produced, never the ones it replaced ([the repeater semantics](../forms/repeater.md#a-defaults-fill-gives-each-item-its-fields-own-defaults-under-the-declared-one)).

### Dehydration prunes around shared state paths and pathless components

The dehydration walk looks like "a non-dehydrated component removes its key", and that reading is wrong twice over.

Two components can be bound to the **same** state path, so removing the key outright would destroy the sibling's data.
A non-dehydrated component therefore leaves the key untouched when `getRootContainer()->hasDehydratedComponent()` reports a dehydrated owner for the path, which a component that [only displays](#a-component-that-only-displays-is-not-state-bound) never is, so it cannot keep the value of an unsaved field alive; otherwise, when a sibling shares the path, it forgets only the paths its own descendants own (`getDescendantStatePathsToForget()`), and drops the shared parent only once nothing meaningful is left under it.

A **pathless** (layout) component has no key of its own to forget.
It prunes by recursing into its child schemas with `isDehydrated: false` — that recursion is the whole mechanism carrying the prune down to its descendants, so a layout component reads as a no-op here while doing all the work.

### `childComponents()` replaces a key's contents instead of appending

[`childComponents($components, $key)`](../../../packages/schemas/src/Components/Concerns/HasChildComponents.php) is a plain `$this->childComponents[$key] = $components` — a second call for the same key discards whatever the first put there, with no merge and no error.
Every named-slot setter on [`Section`](../../../packages/schemas/src/Components/Section.php) and [`Field`](../../../packages/forms/src/Components/Field.php) funnels through it, so "add this to the slot as well" is never what calling one twice does.

The cost lands on concerns that seed a slot from `setUp()`, because each is written as a slot call and a component can compose several.
The [`HasHint`](has-hint.md) concern registers exactly one `afterLabel()` closure and returns the hint text, the hint icon **and** the hint actions from inside it; splitting the actions into a second `afterLabel()` call would leave the slot holding the actions alone.
Filament folds the same three into one closure for the same reason.
A concern that has to add to a slot another concern owns cannot do it through the setter at all.

### The mutateStateForValidation members mutate the runner's copy of one path

`mutateStateForValidationUsing()`, `mutateStateForValidation()` and `mutatesStateForValidation()` are ported verbatim, while Filament's surrounding plumbing is not.
Upstream, the host's `prepareForValidation()` rewrites a whole nested attributes array before Laravel's validator sees it, and `getState()` then has to prune that array back down to the keys the schema owns.
A per-path runner removes the need for `prepareForValidation()` and for a validated array: [`validateSchema()`](interacts-with-schemas.md) reads each constrained path's value, the [schema-tier walk](schema.md#getstate-validates-without-a-prepareforvalidation-mutation-layer) hands it to the owning component's `mutateStateForValidation()`, and the runner validates the result and discards the copy, so `getState()` never consumes a validated array and `prepareForValidation()` has no job; `getState()` still prunes, against a template of the declared paths instead of the validated array ([schema.md](schema.md#getstate-validates-without-a-prepareforvalidation-mutation-layer)).

Two consequences follow, both deliberate.
The mutation reaches **the validated value only** — the live bag the browser wrote is untouched, so a field the user typed whitespace into keeps it on screen.
And the mutated value is what [`PresenceGate`](presence-gate.md) sees, so trimming an input to nothing gates it as blank and strips its non-implicit constraints.

The walk skips a component whose `isNeitherDehydratedNorValidated()` is true, the same guard the [validation collection walk](can-be-validated.md) skips on.
Why `Field` does not force `mutatesStateForValidation()` to `true` is recorded [with the forms trait](../forms/can-be-validated.md#field-does-not-force-mutatesstateforvalidation-true).

### A component reads its constant state anew each time, and its items carry their records

`getConstantState()` answers what a component [that only displays](#a-component-that-only-displays-is-not-state-bound) shows: the state it was given itself, else the value at its path in its container's [constant state](schema.md#a-schemas-constant-state-is-what-its-components-show-not-what-its-form-holds).
`constantState()` and `getConstantStateUsing()` are the names that give it one, because `state()` on a component writes its live state.
A string is then split by `separator()`, and a blank result gives way to `default()`, in [the order a column has](../tables/has-cell-state.md#the-default-and-the-split-run-inside-the-per-record-cache-in-that-order).
`distinctList()` drops the repeats of a path that crosses a collection and of nothing else, so a list the record itself holds, a JSON column for one, keeps them.
The value is never cached, so a property an action changed shows its new value in the same response, and a closure of its own runs once per read, that of a schema or a layout around it more often [where the path depends on its answer](schema.md#a-schemas-constant-state-its-path-and-its-origin-come-from-one-source).
The record of a schema is [memoized](belongs-to-record.md#the-root-tier-memoizes-a-closure-record-the-component-tier-re-evaluates-it), though: once anything has read the record inside a `relationship()` layout, the layout goes on showing it in that request after the association changed to another record, while `supplier.name` read off the outer record shows the new one.

`getConstantStateRelatedRecords()`, Sylament-only, answers the related record of each item, computed from the record in hand rather than left behind by the last read, as Filament's `$relatedRecords` property is.
An array or a `Traversable` has its elements as items, whatever their keys, and any other value is one item.
Items read across a collection each have [the record they were read off](property-accessor.md#a-record-walk-answers-a-flat-list-and-a-related-record-for-each-value); the parts of a separated string and the elements of an array on a related record all have that one record, as Filament's `getRelatedRecordsForState()` fills it.
An item of a state the component was given, or of a default, has none.
A blank `author.name` keeps its author, as Filament does, though the state is null and has no item.
Both come from one read, `getConstantStateWithRelatedRecords()`, which a component that pairs them asks instead: a getter that builds its objects anew answers others to a second read, and one that queries runs its statement again.

An `Iterator`, such as the generator a closure answers, becomes an array in that read, because many can be walked once and the items are counted before they are drawn.
The array keeps the iterator's keys where each names one item, and is a list where they repeat, as `yield from` repeats them, or are no array keys.
An iterator that yields nothing is a blank, so it gives way to `default()`.
Any other `Traversable`, a Doctrine collection above all, stays the object a closure may be typed for.
A `Generator` object given as state itself, rather than by a closure, is still used up by the first read.

A path runs through every component around it, a field and its slots included: a display `createdBy` in the `belowContent()` of a field `name` reads `name.createdBy`, as in Filament, and shows nothing off a record whose name is a string.

### Each template ports a PHP `toEmbeddedHtml()`, not a Blade view

Filament's schemas components emit their HTML from a PHP `toEmbeddedHtml()` method, and each Twig template under [`packages/schemas/templates/partials/`](../../../packages/schemas/templates/partials) translates that method, rendered through support's [`ViewComponent`](../support/view-component.md).
Filament's `resources/views/components/` holds only `fieldset.blade.php` and `grid.blade.php`, which back the `publishedViewOverrideCheckPath` of `Fieldset`, `Grid` and `Group` and `MorphToSelect`'s view; those three render from `toEmbeddedHtml()` too, and their templates port that method, not the Blade beside it.

### A component's template receives `get`, `operation` and `record`, and every override merges them

`getExtraTemplateData()` hands every schema component's template Filament's three `getExtraViewData()` keys: `get`, the component's [`Get`](get.md), `operation`, its container's [operation](has-operation.md), and `record`, its [record](component-belongs-to-record.md), the container's when it binds none.
A template reads them as Filament's views do, `get.value('email')` where a closure writes `$get('email')`, since Twig cannot call an object it holds.
Every component that adds keys of its own spreads `parent::getExtraTemplateData()` first, so `Select`'s or `Tabs`' template keeps all three, and its own keys win a collision; `ExtraTemplateDataTest` fails a shipped override that does not.
The context stops at Filament's keys, because each is a promised context name computed on every render; anything else a template needs is a getter on `component`.
`operation` is what the container's `getOperation()` chain resolves, read through the `@internal` `getOperationOrNull()`: the container's own operation, else its parent component's container's, else the host's class.
It is `null` only where that chain ends at no host, where Filament's `getOperation()` would fall through to the host's class and fail, so a component outside a schema, or in a hostless schema that names no operation, still renders; this is the guard [the injection arm](has-operation.md#the-injection-arm-is-guarded-so-a-detached-component-still-evaluates) carries, widened to the hostless schema, because the context is computed on every render while a closure asks for `$operation` only when it needs it.
`get` reads the host's state, so a template calling it in a hostless schema fails as a `$get` closure there does.

### A component's field wrapper resolves its own view, then its container's, then forms' default

`getFieldWrapperView()` returns the Twig component every field template renders its wrapper through, `<twig:component :is="component.getFieldWrapperView" :field="component">`: the component's own `fieldWrapperView()`, else its container's [`getCustomFieldWrapperView()`](schema.md#a-schemas-field-wrapper-view-reaches-one-component-up), else `SylamentForms:FieldWrapper`, Filament's order with its `filament-forms::field-wrapper` default swapped for the forms component's name.
The value is a Twig component name, not a template path, because the templates dispatch through UX's dynamic tag, so a name no component carries fails with UX's "Unknown component" rather than rendering nothing.
A wrapper takes the [wrapper contract](../forms/field.md#a-field-wrapper-takes-field-labelasheading-and-three-slots) forms' two wrappers take.
Schemas names the forms default by string, as Filament's schemas does.

## Divergences

### The schema() alias is not ported

Filament ships `schema()` beside `components()` on this trait, undeprecated — pure back-compat surface for its own pre-v4 call sites.
Sylament ships `components()` alone: a second name for the same call adds grep surface and a second spelling every example must choose between, for call sites this port has none of.
A migrating user's `->schema([...])` breaks loudly — missing method, and the fix is mechanical — which the [rename criterion](../renames.md) prefers to a silently kept synonym.
The same decision covers the root tier ([schema.md](schema.md#the-schema-alias-is-not-ported)) and is recorded in the [rename table](../renames.md#renames).
It reverses only if migration friction proves it wrong in practice.

### BelongsToContainer gains a Sylament-only getLiveComponentOrNull() peek

`getLiveComponent()` (like its schema-level counterpart) throws when the chain is unbound, where Filament's `getLivewire()` is nullable — so the actions package's live-component fallback chain, which probes a bound schema component for its host, needs a non-throwing read.
`getLiveComponentOrNull()` is that peek: `null` while the `$container` back-reference is uninitialized, otherwise the container's own [`getLiveComponentOrNull()`](belongs-to-live-component.md) (the raw nullable property).
Filament has no counterpart method because its primary getters already return `null`.
An action bound to a schema component reaches its host through it, which a case pins.

### renderWrapperBladeComponent() is a Blade shim with no Twig counterpart

Filament's protected `renderWrapperBladeComponent()` renders a field or entry wrapper named as any Blade component through `<x-dynamic-component>`, kept for wrappers written before wrapper views existed.
The port has no Blade and no such wrapper names to honor — its field wrapper is a Twig component the field templates dispatch on by name ([semantics](#a-components-field-wrapper-resolves-its-own-view-then-its-containers-then-forms-default)) — so the method has nothing to render.

### The `model` key is absent from the by-name closure-dependency map

`resolveDefaultClosureDependencyForEvaluationByName()` resolves `$get`, `$set`, `$state`, `$rawState`, `$liveComponent` (Filament's `livewire` key), `$parentRepeaterItemIndex` (the position [`CanBeRepeated`](#canberepeated-discriminates-on-haskeyeditems-not-on-a-forms-type) answers, `0` outside a repeater), `$record` ([`BelongsToRecord`](component-belongs-to-record.md)), and `$operation`/`$context` ([`HasOperation`](has-operation.md), resolved through the container and [guarded](has-operation.md#the-injection-arm-is-guarded-so-a-detached-component-still-evaluates)).
Filament's `model` key is deliberately absent, because [the model vocabulary collapses onto record](../renames.md#the-model-vocabulary-collapses-onto-record).

Pinned by a field in each item of a repeater and a field outside one.

### Type-based closure resolution probes the record instead of gating on `Model`

`resolveDefaultClosureDependencyForEvaluationByType()` is wired, alongside [`Schema`](schema.md)'s, so `fn (Get $reader) => …`, `fn (Set $writer) => …` and `fn (Article $record) => …` all resolve by type-hint, not only by the `$get`/`$set`/`$record` *names*.
It diverges in the record arm: Filament resolves `Model::class` and `$record::class` behind an `is_a($type, Model::class)` gate, and there is no `Model` base class here, so the exact `Get::class`/`Set::class` arms are matched first and the record is then probed with `$record instanceof $parameterType` — which additionally covers parent classes, interfaces, and Doctrine proxies.

### Only the default child-schema cache is ported

Filament caches materialized schemas twice: `cachedDefaultChildSchemas` (the default map, behind the `areCachedDefaultChildSchemasFresh()` seam) and `cachedChildSchemas` (one entry per non-default key, filled by `getChildSchema()` when the slot holds a non-empty, non-`Closure` value).
Sylament ports the first and not the second, so a named slot re-materializes on every `getChildSchema()` call — the Repeater needs only the default map, and the per-key cache would freeze slots whose components a consumer mutates between reads.
Filament's matching second arm in `getChildSchema()` (a *known* key that also appears in the cached default map wins from the cache) goes with it: our fallback arm answers unknown keys only, so `childComponents` always wins for a key it holds.
`cloneChildComponents()` resets the ported cache where Filament resets its per-key one.
Restore the per-key cache if slot materialization ever shows in a profile.

### components()/childComponents() accept a single component, not just an array

Filament types `components()` as `array | Closure` and `childComponents()` as a wide `array | Schema | Component | Action | ActionGroup | string | Htmlable | Closure | null` union.
Sylament widens `components()` to the union `childComponents()` documents, which also takes a `TranslatableInterface` ([a message child](schema.md#a-message-child-is-an-escaped-text)), as a single-value convenience matching how Section/`Field` pass one component.
Reversible if the single-value form proves ambiguous.

### getChildSchemas() drops the withHidden parameter

Filament's `getChildSchemas(bool $withHidden = false)` returns `[]` for a hidden component unless `withHidden` is true.
Sylament's `getChildSchemas()` has no such parameter and never filters on visibility: it always answers what Filament's `withHidden: true` answers, which is what [`CanBeHidden::hiddenWhenAllChildComponentsHidden()`](can-be-hidden.md) asks for upstream as well.
A caller that wants Filament's default checks `isHidden()` itself; restore the parameter when a visibility-aware traversal needs it.
Its own parameter, `bool $shouldBuild = true`, is about closures: with `false` none runs, so a child schema one builds is answered as it was last built and left out while it has not been.

### Constant state is read by the record walk, and state derived from relationships is not ported

Filament's `HasState` composes `CanGetStateFromRelationships`, which finds the Eloquent relation a path names, loads its results and reads an attribute off each, and `getConstantStateFromRecord()` chooses between that and `data_get()`.
A Doctrine association is a property like any other, so [`PropertyAccessor::walkRecord()`](property-accessor.md#a-record-walk-answers-a-flat-list-and-a-related-record-for-each-value) reads every path alone, whether the constant state is an entity, a plain object or an array, and answers the related records beside the values.
The trait, `getConstantStateFromRecord()` and `getStatePathForRelationship()` therefore have nothing left to do and are not ported.
An object is read by its properties alone, one that implements `ArrayAccess` included, where `data_get()` reads the keys of that one.
A path that crosses a collection answers a list however many items it reaches, as [a column's](../tables/has-cell-state.md#the-list-shape-follows-each-rows-walk-where-filaments-is-cached-off-the-first-row) does.

`loadStateFromRelationships()` on the trait is not ported either, and constant state does not bring it back: the Doctrine relation layer answers the relationship read with the [per-component hook pair](belongs-to-record.md#the-relationship-hooks-are-consulted-by-the-two-mapping-edges-not-by-a-schema-level-walk) consulted by the two mapping edges, and its post-save re-read is what [`Schema::loadStateFromRelationships()`](belongs-to-record.md#loadstatefromrelationships-is-the-hosts-reload-after-its-flush-and-takes-no-parameter) runs from the root, over the record path map.

### A component at its container's own path shows all of its constant state

`getConstantStatePath()` is a component's path below its container's, and null for a component without a path of its own, which then shows the whole of the container's constant state.
Filament answers the same where the container's constant state lies at no path, and throws below a state path such as `data`, where the two paths are equal; whether a component can show a whole record should not depend on where its schema keeps a form.

Any other path that does not lie below the container's throws, as in Filament.
Every path is built from the paths around it, so what leads there is a path that changed after a component read its own and [kept it](#belongstocontainer-lacks-getmodelrootcontainer-and-the-re-parenting-flush): a component moved to another schema, or a schema given another `statePath()`; the message names both paths and the fix.

### A closure that asks for the constant state it computes throws

A `constantState()` or `default()` closure that takes `$state`, a `separator()` closure on a string and a `distinctList()` closure on a list all ask for the value they are computing, and so does one that reads its own path through `$get()`.
Filament recurses there until the process dies; here the second read throws a `LogicException` naming the component, as [a column's](../tables/has-cell-state.md#a-closure-that-takes-state-throws-instead-of-recursing) does.
The `state()` closure of a schema that asks for the state it computes, itself or through a component of the schema, is refused the same way, with a message that names the schema's closure rather than the component it went through.
A form field is not touched: its `$state` is the host's, so its `default()` closure receives the state the fill replaces.

### Child-schema recursion moves from the component trait up to the schema trait

Filament's component-level `hydrateState` and `fillStateWithNull` recurse into `getChildSchemas()` to walk the tree.
Sylament's leaf variants handle only their own component (`hydrateState`: the defaults pass plus one cast-set pass keyed by `appliedStateCastPaths`; `fillStateWithNull`: `state(null)` when the raw slot is null); the whole-tree walk, and the `callAfterStateHydrated()` pass Filament runs inside each `hydrateState()`, are driven by the [`Schema`](schema.md)-level state trait: `hydrateState()` hydrates each component and only then reads the child schemas it descends into, `callAfterStateHydrated()` descends children-first, and `fillStateWithNull()` walks `getFlatComponents()`.
This is why the leaf `hydrateState` signature reads `(bool $applyDefaults = true, array &$appliedStateCastPaths = [], array &$hydratedDefaultState = [])` — no `$shouldCallHydrationHooks`, no `$shouldApplyStateCasts` and no `Arrayable`→array normalization, and the defaults flag is an explicit `bool` where Filament encodes it in the nullability of `$hydratedDefaultState`.
The shared record itself is ported, along with the `hydrateDefaultState` it feeds ([why it has to be](#a-defaults-fill-nulls-a-defaultless-component-and-the-shared-record-is-what-protects-a-containers-default)), one visibility down: Filament's is public, ours is `protected`, because only the component's own `hydrateState()` calls it.

### afterStateUpdated firing and bubbling move out of the trait to the LiveComponent host

Filament's `callAfterStateUpdated` orchestrates `partiallyRender`/`skipRender`/parent bubbling and dedups each hook run via `Livewire\store` run-ids; it also supports `afterStateUpdatedJs` client-side expressions.
Sylament ports the hook registry (`afterStateUpdated`, `clearAfterStateUpdatedHooks`), a public `callAfterStateUpdatedHooks()` (protected upstream) and the protected `callAfterStateUpdatedHook()`, which injects `old`/`oldRaw`.
Firing a hook when its field's value changed is the [`HasSchemas` host](has-schemas.md)'s `#[PostHydrate]` responsibility, and `$set(..., shouldCallUpdatedHooks: true)` fires them for the component it writes; no orchestrator and no JS-hook surface are ported.
The per-run de-dup lives on the component, as Filament's does: `callAfterStateUpdatedHooks()` runs each hook once per state of its component, where Filament runs each registration once ([detail](#afterstateupdated-runs-are-keyed-by-the-hook-object-not-by-its-registration)), so a field the client changed and another field's hook writes with the flag to the same value runs its hook once in that request, and a write of a different value runs it again.
The record of runs is held on the component instance, because Livewire's `store($this)` keys it by instance and the instance lives one request; a clone starts with an empty record, as a new object starts with an empty store upstream.
A run is keyed by the hook's `spl_object_id()` and `serialize()` of the raw state, where Filament keys it by the hook's registration index and an MD5 of `json_encode()` of the cast state ([detail](#afterstateupdated-runs-are-keyed-by-the-hook-object-not-by-its-registration)).
`json_encode()` returns `false` on a cycle or a unit enum and encodes an object with no public property as `{}`, so two different states would share one key and a real run would be skipped.
`serialize()` tells apart every two values that differ in type, key order, class or a property it encodes (every one, unless the class narrows them with `__serialize()` or `__sleep()`), follows cycles, and throws on a value it cannot encode (a closure) instead of sharing a key.
The raw state is the input because in a live bag it is plain data, which `serialize()` always encodes, where a cast state can be any object a cast builds.
A cast that reads only the value it is given makes the cast state a function of the raw one, so two equal raw states never hide two different cast ones: on the state half of the key the port then never skips a run Filament makes, and runs again only where two different raw states cast to one value.
`resolveRelativeKey()`, the key-path twin of `resolveRelativeStatePath()`, goes with the orchestrator: its one caller upstream is the parent bubbling.

### A component that only displays is not state-bound

A component's path does two jobs: it names what the component shows, and it says where the host keeps the component's value.
[`isStateBound()`](../../../packages/schemas/src/Components/Concerns/HasState.php), Sylament-only, answers for the second job alone, so a component that only displays keeps its path and `hasStatePath()` stays true of it.
Filament needs the split in three places, where its state walks skip `instanceof Entry` ([`HasState`](../../../vendor/filament/schemas/src/Concerns/HasState.php) of the schema and [of the component](../../../vendor/filament/schemas/src/Components/Concerns/HasState.php)); schemas may not name a class of infolists, and a custom read-only component gets the same seam.
Sylament needs it in every state walk, because its [record path map](belongs-to-record.md#a-component-that-only-displays-maps-nothing) and its [snapshot of old state](has-schemas.md#livewires-updatingupdated-state-hooks-become-a-predehydrateposthydrate-snapshot-and-diff) have no counterpart there: without it a record value the form never offered reaches the browser, and a page that has no property of the path's name throws.

A component with a path is state-bound when it is a field, which implements `HasValidationConstraints`, or when a component inside it is, at any depth.
Any other only displays as well.
That covers a `Group::statePath()` or a `Section::relationship()` around displays, whose save would otherwise build an empty related record.
It covers one that holds a text, or nothing a closure of it answers, too: `Section::relationship('maker')->components(fn ($record) => $record->maker ? [/* entries */] : [Text::make('No maker yet')])` leaves a missing maker missing, and a `Group::statePath('meta')` around a text neither sends the column to the browser nor writes it, [whatever its closure may show later](belongs-to-record.md#a-form-fills-sends-and-saves-what-its-fields-name-so-a-field-a-closure-chooses-later-is-empty).
A component of an application's own that extends `Component` and carries a path is no field either, with children or without.
Its value could never be saved, because `getState()` keeps the paths of fields alone, so sending it to the browser would only have the save write `null` in its place.
One that holds a value extends [`Field`](../../../packages/forms/src/Components/Field.php).
`state()` and `$set()` write nothing on one that does not, unless it overrides `isStateBound()`, which puts the value into the bag and still not into what is saved.

A component that is not state-bound is neither filled, nulled, cast, pruned nor saved, claims no path from a field that shares it and runs no update hook.
It ignores a write to its raw state as well, so `$set()` on its path writes nothing to the host ([an entry shows the value in that response](../infolists/entry.md#set-at-an-entrys-path-gives-it-a-state-for-that-response)), unless [a field lies beneath the path](set.md#a-write-at-the-path-of-a-component-that-only-displays-reaches-the-fields-beneath-it).
A layout that leaves its children to a closure takes the value even while it shows no field, since the closure may choose one by it (`$set('address', [...])` before a group that shows the fields of an address it has); where it then shows none, the value stays in the bag and `getState()` leaves it out.

What it reads there depends on who answers.
A component that itself answers false, a display, reads `null` as its raw state, and so does a component without a path inside one.
A layout that answers false because of what is inside it reads what the host holds, through `$state`, `$rawState` and `$get()` alike, as in Filament: null on a host without the property, an exception where the host has one nothing has initialized.
Its closures may ask for what a field beneath the same path holds, and the one that builds its children decides by it whether the layout holds state at all: read as `null`, it would build the field where the record is locked and save what the browser sent for it.

### A walk over live state passes by the items a component only shows

[`getStateChildSchemas()`](../../../packages/schemas/src/Components/Concerns/HasChildComponents.php), Sylament-only and `@internal`, answers the child schemas a walk over live state goes through: those of `getChildSchemas()`, save the items of a component that repeats a schema only to show them, whose slots alone it answers.
Infolists' [`RepeatableEntry`](../infolists/repeatable-entry.md) is the one such component, and says so by leaving `default` out of the `@internal` `getStateChildSchemaKeys()`.
Its `getStateChildSchemas()` adds the items where a processing limit [bounds a list the browser wrote](../infolists/repeatable-entry.md#the-walks-over-live-state-enter-a-client-written-list-that-a-limit-bounds).
None of its items holds state, and to build them reads the list: walks that enter them run the statement of a list that queries six times on a page load, where drawing it takes one.

What fills, sends, compares, validates, prunes or saves state asks it, or [`Schema::getFlatStateComponents()`](../../../packages/schemas/src/Concerns/HasComponents.php), which is `getFlatComponents()` over it: the hydration, null fill, dehydration and validation walks, the [record path map](belongs-to-record.md#a-component-that-only-displays-maps-nothing) with its relationship hooks and nullable branches, the [reads of a record fill](belongs-to-record.md#a-record-fill-shows-its-closures-the-record-before-they-choose), the [snapshot of old state](has-schemas.md#livewires-updatingupdated-state-hooks-become-a-predehydrateposthydrate-snapshot-and-diff), a repeater's item paths and the [key of a wizard](wizard.md#a-wizard-keyed-like-an-earlier-wizard-of-its-schema-takes-a-numbered-key).
`choosesChildComponents()` and the question whether a layout holds state leave the items out too, so a form fills, sends and saves with such a component exactly what it does without it.

A look-up still enters the items: `getAction()`, `getComponent()`, `$get()` and `hiddenWhenAllChildComponentsHidden()` ask `getChildSchemas()`.
While a record fill shows its closures the state, `$get()` of a component inside an item builds the items for that question alone.

### Whether a layout holds state is answered without running a closure

The question is [`isStateBound()`](#a-component-that-only-displays-is-not-state-bound).
A layout answers from the children it has: those a walk has built, else those it declares as components, its slots last.
Where a closure has yet to build them, the layout counts as state-bound.
So a closure runs as often as it would if nobody asked, and never before a fill has written the state it builds from.
Which components a record fill has to wait for is another question, and [its entry](belongs-to-record.md#a-record-fill-shows-its-closures-the-record-before-they-choose) answers it.
Three places need a certain answer before a walk has given one, and they have the children built first: pruning a component that is not saved, naming the paths a saved component owns, and writing to a property of the host.
The answer is not memoized, because a change of a nested component's children would have to reach the memo of every layout around it.

Hydration writes a layout's state before its children are read, since a closure may build them from it, and then puts back what stood at the path of a layout that turned out to only display.
It touches nothing else, because a closure of the layout may have set another value meanwhile, and that one stays as it was set.
That works below an array the host holds.
A property of the host itself may refuse a null, run a setter or answer another object on every read, so there the children are built first, and once more when writing the property changed the state they were built from.
A closure that throws without that state decides the second time, and the property gets its old value back when it answers displays.
A layout whose closure answers no field gets its own `default()` all the same, because the closure may be waiting for it, and loses it again when the closure still answers none, so a field it shows later starts without it, where Filament keeps it.
A defaults fill empties the path of such a layout, as it does that of a field, so what somebody typed while it showed one does not come back.

### getRawState returns null (not []) for a pathless component and skips blank-to-null coercion

Filament's `getRawState` returns `[]` when the state path is blank and coerces a non-array blank value to null.
Sylament returns `null` for a blank path and returns the [PropertyAccessor](property-accessor.md) value verbatim (no blank coercion).
On a host without the property a component reads `null`, as in Filament, because a page that only shows a record has none; one that implements `HasValidationConstraints` lets the accessor's error through, because its path can only be misspelled.
Downstream callers rely on `blank()`/`filled()` rather than the `[]` sentinel, so the change is contained; revisit if a caller depends on the array default.

### cachedAbsoluteStatePath uses an explicit has-flag instead of an unset typed property

Filament relies on `isset()` over an uninitialized typed string property plus `unset()` to flush the cache.
Sylament stores a nullable `?string cachedAbsoluteStatePath` guarded by a `bool hasCachedAbsoluteStatePath` flag (set in `cacheAbsoluteStatePath()` via try/finally), which PHPStan at level max reads without an `unset()` of a typed property.
`flushCachedAbsoluteStatePath()` is `protected` where Filament's is public; its callers are `statePath()` and `Cloneable::getClone()`.

### CanBeRepeated discriminates on HasKeyedItems, not on a forms type

Filament's [`CanBeRepeated`](../../../vendor/filament/schemas/src/Components/Concerns/CanBeRepeated.php) hard-codes `Repeater | Builder` in its return type, its `instanceof` test and its `assert()` — three references from `schemas` up into `forms`, which the package split forbids.
The port discriminates on [`HasKeyedItems`](../../../packages/schemas/src/Components/Contracts/HasKeyedItems.php) instead, the contract a repeater-shaped component already implements, and returns the intersection type `(Component&HasKeyedItems)|null`.
Filament's `assert()` becomes a thrown `LogicException`, because shipped source carries no assertions that vanish under `zend.assertions=-1`.

`getParentRepeaterItemIndex()` reads the index off `$repeater->getItemKeys()` rather than `array_keys($item->getParentComponent()->getState())`: the contract already publishes the item keying, so the index needs no state read at all, and it stays correct for a component whose state has not been hydrated.
The memo keeps Filament's three states, typed `Schema|false|null` where Filament types `Schema|bool|null`, and is tested with `!== null` / `instanceof` rather than Filament's `filled()` / `?:`.
Both spellings agree — `filled(false)` is `true` in Laravel's helper and in [ours](../support/helpers.md), so the `false` sentinel does short-circuit the walk — but only by an accident of the helper a reader has to reconstruct, and [`filled()`](../support/helpers.md)'s sole static assertion is a null check, so the `instanceof` is needed anyway to reach the `?Schema` return at level max.
Saying it directly costs nothing and pins the sentinel's meaning.

Filament also flushes the memo from its `container()`, through `flushCachedHierarchy()`, when a component is re-parented.
The port flushes it in [`Cloneable::getClone()`](../../../packages/schemas/src/Components/Concerns/Cloneable.php) alone, and its `container()` flushes nothing ([BelongsToContainer](#belongstocontainer-lacks-getmodelrootcontainer-and-the-re-parenting-flush)), so a component re-parented without a clone keeps its old answer.
