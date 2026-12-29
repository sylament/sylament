---
description: 'The host-side trait a panel page or UX Live Component mixes in to own, build, cache and fill its named `Schema` instances across a request round-trip'
ports:
  - vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php
owns:
  - packages/schemas/src/Concerns/HasSchemas.php
---
# HasSchemas (schemas)

[`Sylament\Schemas\Concerns\HasSchemas`](../../../packages/schemas/src/Concerns/HasSchemas.php) is the host-side trait a component mixes in to own one or more [`Schema`](schema.md) instances: it enumerates their names, builds and caches each from a same-named method, fills their state, and fires their `afterStateUpdated` hooks across a request round-trip.
Panels' [`Page`](../../../packages/panels/src/Pages/Page.php), [`RelationManager`](../../../packages/panels/src/Resources/RelationManagers/RelationManager.php) and [`SimpleUserMenu`](../../../packages/panels/src/Twig/Components/SimpleUserMenu.php) compose it.

The host owns the state shape, not the trait.
It declares its own state as `#[LiveProp(writable: true)]` properties — a `data` array bag, individual typed props, or one bag per form — and each schema-defining method binds to them with `->statePath(...)`, mirroring Filament's `->statePath($this->getFormStatePath())` (which likewise defaults to no path, i.e. top-level binding).
Because the trait presumes no state shape, one host can carry several independently-bound schemas without them colliding.

The label is swapped as part of the interface⇄trait switch: Filament's *trait* `InteractsWithSchemas` becomes Sylament's *trait* `HasSchemas`, while Filament's *interface* `HasSchemas` becomes Sylament's *interface* [`InteractsWithSchemas`](interacts-with-schemas.md) — recorded in the [rename table](../renames.md).
The trait's validation members (`validateSchema()`, the error bag, `clearSchemaValidation()`, the `$validatedSchemas` sticky loop, `validateSchemaRecord()` and the `sy:form-validation-error` event) are tracked in [`can-be-validated.md`](can-be-validated.md) with the rest of the validation subsystem.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`schemas()` default `['schema']`](../../../packages/schemas/src/Concerns/HasSchemas.php) | [`InteractsWithSchemas`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | done | — | — |
| [`getSchema()` — build from matching method, cache, throw, key by name](../../../packages/schemas/src/Concerns/HasSchemas.php) | [`InteractsWithSchemas::getSchema()`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | done | — | [diverges](#schema-discovery-is-explicit-via-schemas-not-reflection-based) |
| [`getCachedSchemas()` — build every `getHydratedSchemaNames()` name, reuse cached](../../../packages/schemas/src/Concerns/HasSchemas.php) | [`InteractsWithSchemas::getCachedSchemas()`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | done | — | — |
| [`schemasHostId` `#[LiveProp]` + `getSchemasHostId()`](../../../packages/schemas/src/Concerns/HasSchemas.php) — the key prefix | [`Components/Concerns/HasKey::getLivewireKey()`](../../../vendor/filament/schemas/src/Components/Concerns/HasKey.php) | done | — | [diverges](live-component.md#the-host-id-is-minted-by-the-host-because-ux-has-no-stable-component-id) |
| [`getHydratedSchemaNames()` — the names `getCachedSchemas()`, the `#[PreDehydrate]` pass and `revalidateValidatedSchemas()` build, `schemas()` by default](../../../packages/schemas/src/Concerns/HasSchemas.php) | [`InteractsWithSchemas::$discoveredSchemaNames`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | done | — | [diverges](#schema-discovery-is-explicit-via-schemas-not-reflection-based) |
| [`getDefaultTestingSchemaName()` — the first name `schemas()` declares](../../../packages/schemas/src/Concerns/HasSchemas.php) | [`InteractsWithSchemas::getDefaultTestingSchemaName()`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | done | — | [diverges](#the-default-testing-schema-is-the-first-one-schemas-declares) |
| [`makeSchema()` — `Schema::make($this)`](../../../packages/schemas/src/Concerns/HasSchemas.php) | [`InteractsWithSchemas::makeSchema()`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | done | — | — |
| [`fill(object\|array\|null $state = null)` default schema](../../../packages/schemas/src/Concerns/HasSchemas.php) | — (Sylament-only; Filament's host has no `fill()`) | done | — | [diverges](#the-hosts-fill-is-sylament-only-and-fills-the-schema-named-schema) · [belongs-to-record.md](belongs-to-record.md#fillobject-reads-only-the-paths-the-schema-declares) · [diverges](#every-missing-or-null-level-a-fields-state-path-crosses-starts-as-an-empty-array) |
| [`oldState` `#[LiveProp]` + `persistOldState()` `#[PreDehydrate]`](../../../packages/schemas/src/Concerns/HasSchemas.php) | [`InteractsWithSchemas::updatingInteractsWithSchemas()`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | done | — | [diverges](#livewires-updatingupdated-state-hooks-become-a-predehydrateposthydrate-snapshot-and-diff) · [diverges](#every-missing-or-null-level-a-fields-state-path-crosses-starts-as-an-empty-array) |
| Drop the missing-level write once Symfony UX creates them | — | blocked | a Symfony UX release whose hydrator creates a missing or null level under an array root | [diverges](#every-missing-or-null-level-a-fields-state-path-crosses-starts-as-an-empty-array) |
| [`callAfterSchemaStateUpdated()` `#[PostHydrate]` — diff snapshot, fire hooks](../../../packages/schemas/src/Concerns/HasSchemas.php) | [`InteractsWithSchemas::updatedInteractsWithSchemas()`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | done | — | [diverges](#the-host-level-afterstateupdated-hook-is-renamed-to-callafterschemastateupdated) |
| [`getOldSchemaState(?string)` — path-keyed pre-change lookup](../../../packages/schemas/src/Concerns/HasSchemas.php) | [`InteractsWithSchemas::getOldSchemaState()`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | done | — | — |
| [`<name>Schema` method-name fallback — bare name first, suffix second](../../../packages/schemas/src/Concerns/HasSchemas.php) | [`InteractsWithSchemas::cacheSchema()`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | done | — | — |
| [`cacheSchema()` — register/unset a schema instance by name](../../../packages/schemas/src/Concerns/HasSchemas.php) | [`InteractsWithSchemas::cacheSchema()`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | done | — | [diverges](#cacheschema-has-no-discovery-arm-and-requires-its-second-argument) |
| [`hasCachedSchema()` — raw-cache membership test](../../../packages/schemas/src/Concerns/HasSchemas.php) | [`InteractsWithSchemas::hasCachedSchema()`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | done | — | [diverges](#hascachedschema-checks-the-raw-cache-not-getcachedschemas) |
| Reflection schema discovery (`default<Name>` hooks, return-type detection, the `isCachingSchemas()` guard) | [`InteractsWithSchemas::cacheSchema()`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | todo | — | [diverges](#schema-discovery-is-explicit-via-schemas-not-reflection-based) |
| `discoveredSchemaNames` `#[Locked]` name memo | [`InteractsWithSchemas::getCachedSchemas()`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | skipped | — | [diverges](#schema-discovery-is-explicit-via-schemas-not-reflection-based) |
| [`resolveSchemaByName()` — the shared reflection gate](../../../packages/schemas/src/Concerns/HasSchemas.php) | — | done | — | [interacts-with-schemas.md](interacts-with-schemas.md#resolveschemabyname-is-a-sylament-only-extraction-with-no-filament-source) |
| [`getSchemaComponent()` absolute-key addressing](../../../packages/schemas/src/Concerns/HasSchemas.php) | [`InteractsWithSchemas::getSchemaComponent()`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | done | — | [interacts-with-schemas.md](interacts-with-schemas.md#getschemacomponent-drops-the-child-container-skip-list) |
| [`callSchemaComponentMethod()`](../../../packages/schemas/src/Concerns/HasSchemas.php) | [`InteractsWithSchemas::callSchemaComponentMethod()`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | done | — | [interacts-with-schemas.md](interacts-with-schemas.md#callschemacomponentmethod-answers-through-a-browser-event-with-no-partial-render) · [semantics](#callschemacomponentmethod-refuses-a-hidden-component-never-a-disabled-one) |
| [`uploadSchemaComponentFile()`](../../../packages/schemas/src/Concerns/HasSchemas.php) | — | done | — | [interacts-with-schemas.md](interacts-with-schemas.md#uploadschemacomponentfile-carries-the-bytes-beside-the-seam) |
| `partiallyRenderSchemaComponent()` | [`InteractsWithSchemas::partiallyRenderSchemaComponent()`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | skipped | — | [diverges](#partiallyrenderschemacomponent-has-no-livecomponent-twin) |
| Deferred schema loading (`loadDeferredSchema()`, `isDeferredSchemaLoaded()`, `renderingInteractsWithSchemas()`) | [`InteractsWithSchemas::loadDeferredSchema()`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | todo | — | — |
| [`ComponentToolsTrait` composition (`dispatchBrowserEvent()` and siblings)](../../../packages/schemas/src/Concerns/HasSchemas.php) | — | done | — | [diverges](#hasschemas-composes-componenttoolstrait-alongside-hasactions) |
| Livewire file-upload integration (`use WithFileUploads`, `componentFileAttachments`, `isFileUploadForSchemaComponent()`, `getSchemaComponentForFileUpload()`) | [`InteractsWithSchemas`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | skipped | — | [interacts-with-schemas.md](interacts-with-schemas.md#uploadschemacomponentfile-carries-the-bytes-beside-the-seam) |
| `ResolvesDynamicLivewireProperties` (used trait) | [`InteractsWithSchemas`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | skipped | — | [diverges](#dynamic-livewire-properties-are-not-ported-because-they-hide-from-phpstan) |
| Translatable content driver (`getFilamentTranslatableContentDriver()`, `makeFilamentTranslatableContentDriver()`, `getActiveSchemaLocale()`) | [`InteractsWithSchemas`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | todo | — | [detail](#the-translatable-content-driver-is-not-ported) |
| Testing helpers (`fillFormDataForTesting()`, `disableSchemaStateUpdateHooksForTesting()`, `enableSchemaStateUpdateHooksForTesting()`, `unsetMissingNumericArrayKeys()`) | [`InteractsWithSchemas`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | skipped | — | [diverges](#the-host-carries-no-state-writing-testing-helpers) |

## Details

### The translatable content driver is not ported

`getFilamentTranslatableContentDriver()` / `makeFilamentTranslatableContentDriver()` / `getActiveSchemaLocale()` — the per-locale content driver Filament threads through schema state — has no consumer and nothing blocking it, so it is plain **todo**.

## Semantics

### `callSchemaComponentMethod()` refuses a hidden component, never a disabled one

The seam finds a visible component only, as Filament's does, so a disabled component's `#[Exposed]` methods stay callable.
A refusal at the seam would stop a disabled wizard from stepping, since `disabledSchema()` makes every wizard modal of a `ViewAction` one, and a disabled `Tabs` from loading the badges it shows.
`disabled()` blocks writes on the server through `saved(false)` and the per-method guards; it is not authorization, as Filament's own comment on `disabled()` says.
A method that must not run while its component is disabled therefore checks `isDisabled()` itself, as `BaseFileUpload`'s do and [`Select`'s two lookups](../forms/select.md#a-disabled-select-answers-no-search-or-option-list) do.
A disabled wizard still steps, because its Next action stays enabled.

## Divergences

### Every missing or null level a field's state path crosses starts as an empty array

Before `persistOldState()` takes its snapshot, a separate pass walks the state path of every state-bound component in a cached schema and writes `[]` at each level below the host property that is missing or `null`, wherever that level's parent is an array.
The levels are the keys of the component's own path but its last, of each ancestor component's path and of the root schema's own path (`data.profile`), and each repeater item's whole key, each joined onto the absolute path of what holds it, so a layout component with no path of its own adds none and no level is found by splitting a path that holds an item key.
An item the host holds as `null` therefore starts as `[]` like any other level, and the first value typed into its fields is kept.
A component inside an item whose key holds a dot starts no level, because every dotted path, a client write's included, splits that key and so never reaches the item, and an item keyed by the part before the dot is left as it is.
A level the host holds as a scalar keeps it, and the pass starts no level below it.
The write works around UX's hydrator: `LiveComponentHydrator::adjustPropertyPathForData()` stops bracketing a path once an intermediate value is missing or `null`, so `data.address.city` on a `data` without `address` reaches PropertyAccess as `[address].city`, a property write on an array, and the exception it throws is swallowed as bad user data.
Without the write, a host that never fills loses the first value typed below a container its state lacks, and a container a hook sets to `null` (`$set('address', null)`) loses every write below it, because PropertyAccess will not traverse `null`.
Filament's Livewire starts a missing or `null` level as `[]` before it descends, so the same writes land there, and with the write they land here too.
A host fills each schema before the first render a user types into, and every shipped host does: panels' `CreateRecord` and `EditRecord` and its login, registration, password reset and profile pages in `mount()`, a mounted action's form through its `mountUsing`, and tables' filters form as the table mounts.
A fill creates every container a field's state path crosses, so without the write a filled host would meet the gap only where its own code sets a container to `null`.
The pass runs before the snapshot, so a container's snapshot already holds the `[]` the next request reads, and its `afterStateUpdated` hooks run for no request that leaves it alone.

Two differences from Filament remain visible.
A host that never fills gains the empty level on its first render (`address => []` in `$data`), where Filament's state lacks the key until the first write below it.
A hook's `null` is replaced too: after `$set('address', null)`, `$get('address')` answers `null` for the rest of the hook's request and `[]` from that request's render on, where Filament keeps the `null` until the next write below it, because keeping it here would lose every such write.
The write is dropped once a Symfony UX release's hydrator creates a missing or `null` level under an array root itself.

### Livewire's updating/updated state hooks become a PreDehydrate/PostHydrate snapshot-and-diff

Filament's trait relies on Livewire's path-keyed `updating*`/`updated*` lifecycle: `updatingInteractsWithSchemas` snapshots into a protected `$oldSchemaState` via `data_get`, and `updatedInteractsWithSchemas` fires `callAfterStateUpdated` on every cached schema for each changed path.
UX Live Components have no per-property update hook, so the port snapshots the raw state of every [state-bound](component.md#a-component-that-only-displays-is-not-state-bound) component, and of every layout [a fill reads whole](belongs-to-record.md#a-layout-a-closure-left-without-a-field-is-read-whole), keyed by absolute state path at `#[PreDehydrate]` (`persistOldState`) and, after re-hydration, diffs each component's raw state against that snapshot at `#[PostHydrate]` (`callAfterSchemaStateUpdated`) to fire the `afterStateUpdated` hooks.
The changed set is taken before any hook runs, so a hook's write runs the written field's hooks only through [`Set`](set.md)'s `shouldCallUpdatedHooks`, as Filament's per-path hook runs them only for the paths the request updated.
The raw-state reads route through Symfony PropertyAccess, the state backend owned by [`property-accessor.md`](property-accessor.md).
Because UX must reconstruct the object across the wire, the snapshot lives in a public `#[LiveProp]` array `$oldState` rather than Filament's protected property, roughly doubling the wire state.
Reverses only if UX gains a native per-property `updated` hook.

`callAfterSchemaStateUpdated()` carries an explicit `#[PostHydrate(priority: -10)]`, and that number is a **cross-package contract**, not a tuning knob.
It walks `getCachedSchemas()`, so any schema no `getHydratedSchemaNames()` name can rebuild has to be back in the cache before it runs.
Each such schema is re-registered at `#[PostHydrate(priority: 10)]` — higher runs earlier (`vendor/symfony/ux-live-component/src/Attribute/PostHydrate.php`): a mounted action's by [`HasActions::afterMountedActionsHydrated()`](../actions/has-actions.md#the-mounted-action-schema-re-cache-runs-above-callafterschemastateupdated-by-explicit-posthydrate-priorities), and a table's filter form by tables' `HasFilters::afterTableFiltersFormHydrated()`.
Reverse the order and every field inside such a schema is skipped: `live()` and `afterStateUpdated()` silently never fire there, and nothing reports an error.
Equal priorities would leave the order to reverse declaration order across traits composed onto one host, which is why both sides state a number rather than relying on the default `0`.
Neither side can be changed without the other.

### Schema discovery is explicit via `schemas()`, not reflection-based

Filament's `cacheSchema()` auto-discovers schema-defining methods by reflection: it accepts a bare name or an `<name>Schema` suffix, inspects the method's first-parameter type or return type to confirm it is a `Schema`, records the name in `discoveredSchemaNames`, and runs a `default<Name>()` hook if present.
Sylament's `getSchema()` ports the **method-name half** — it tries the bare name, then `"{$name}Schema"`, bare winning when both exist, and keys the schema by the declared name either way — but requires `schemas()` to enumerate the names, and has no reflection guard, no return-type detection, no `default<Name>` hook, and no `discoveredSchemaNames`.
A method that resolves but does not return a `Schema` still fails on the post-call `instanceof` check rather than being skipped by reflection.

`discoveredSchemaNames` in particular is skipped, not deferred.
It is a `#[Locked]` Livewire property memoizing names the *view* resolved, and it works only because Livewire dehydrates **after** render.
UX LiveComponent dehydrates in [`AddLiveAttributesSubscriber::onPreRender()`](../../../vendor/symfony/ux-live-component/src/EventListener/AddLiveAttributesSubscriber.php), **before** the template body runs, so a name first resolved by `{{ sy_render_schema('article') }}` would be appended after the props are already frozen and would never reach the next request.
That is a correctness hole, not an inefficiency: `callAfterSchemaStateUpdated()` is `#[PostHydrate]` and iterates `getCachedSchemas()`, so a template-only schema would silently miss its `afterStateUpdated` hooks.
Names resolved before dehydration — in `mount()`, in `#[PostHydrate]`, or in a `#[LiveAction]` — would persist, but the partial guarantee is worse than none.
`schemas()` therefore stays the declaration that works in every case.
A host whose body is built outside `schemas()` adds its names through the `@internal` `getHydratedSchemaNames()`, which defaults to `schemas()`: a panel page always adds `content`, the one name Filament's discovery reaches for it ([semantics](../panels/custom-pages.md#content-is-always-hydrated-though-schemas-does-not-list-it)).
The reflection loop itself is todo: it arrives when a consumer needs the `default<Name>` seeding hook or the no-parameter `articleSchema(): Schema` shape.

### The default testing schema is the first one `schemas()` declares

`getDefaultTestingSchemaName()` answers the first name `schemas()` declares, where Filament's answers the first schema its cache holds, because the port keeps no discovered-name cache ([why](#schema-discovery-is-explicit-via-schemas-not-reflection-based)).
The two name the same schema for a host that builds its declared schemas first, in the order it declares them.
A host whose `schemas()` declares none answers `null`, so a testing helper called without a schema and with no action mounted, `assertFormSet()` excepted ([tests-forms.md](../forms/tests-forms.md#assertformset-asserts-the-schema-named-form-whichever-action-is-mounted)), throws "declares no schema to test", where Filament's host answers whichever schema its cache holds first.
Panels' [`Page`](../panels/page.md#a-page-tests-its-form-schema-by-default-else-its-content-whatever-it-declares) and [`RelationManager`](../panels/relation-manager.md#the-manager-builds-its-table-filters-form-for-the-testing-helpers) override it and answer a name whatever they declare, while the user menu's [`SimpleUserMenu`](../../../packages/panels/src/Twig/Components/SimpleUserMenu.php), which declares none, keeps the trait's `null`.

### cacheSchema() has no discovery arm and requires its second argument

Filament's `cacheSchema(string $name, Schema | Closure | null $schema = null)` overloads a single call three ways via `func_num_args()`: pass a built schema to register it, pass nothing to run method-name discovery (mirroring `getSchema()`'s own resolution), or explicitly pass `null` to unset the cache entry — the last two are told apart only by argument count.
Sylament's `cacheSchema(string $name, ?Schema $schema)` drops the discovery arm — that logic already lives in `getSchema()`, so duplicating it here would be a second copy to keep in sync — and makes `$schema` required, so there is no argument-count ambiguity: a non-null `Schema` registers, `null` always unsets.
A schema registered this way — the mounted-action modal caches the action's schema under a synthetic name — is returned by `getCachedSchemas()` like any other, so it joins the `persistOldState()` / `callAfterSchemaStateUpdated()` loop for free; that is what makes reactive fields work inside an open modal.
Reverses only if a caller needs single-argument discovery through this method specifically rather than through `getSchema()`.

### hasCachedSchema() checks the raw cache, not getCachedSchemas()

Filament's `hasCachedSchema()` is `array_key_exists($name, $this->getCachedSchemas())`, which builds every schema declared in `schemas()` before answering a membership question.
Sylament's checks `array_key_exists($name, $this->cachedSchemas)` — the raw property — instead, so a lookup for a name that was never built (or was explicitly unset via `cacheSchema($name, null)`) never triggers a build.
Every caller wants a pure membership test — the mounted-action schema lookup (`HasActions::getMountedActionSchema()`), the schema-component action resolver, tables' filter form and `resolveSchemaByName()` — and none should force-build unrelated declared schemas just to check whether one specific name is cached.

### `partiallyRenderSchemaComponent()` has no LiveComponent twin

When the called method carries no `#[Renderless]` attribute, Filament's `callSchemaComponentMethod()` restricts Livewire's response to a re-render of the outermost enclosing schema that opted into partial rendering, and `partiallyRenderSchemaComponent()` asks one component to render itself partially — cheaper than re-rendering the whole component.
UX LiveComponent has no partial-render mechanism at all: an action response is always a full re-render of the host.
`partiallyRenderSchemaComponent()` is therefore **skipped**, not deferred — there is nothing to port it onto.
See [interacts-with-schemas.md](interacts-with-schemas.md#callschemacomponentmethod-answers-through-a-browser-event-with-no-partial-render) for the cost accounting (every call re-renders the host; bounded by the caller's debounce, same as any other `live()` field).

### `HasSchemas` composes `ComponentToolsTrait` alongside `HasActions`

`Symfony\UX\LiveComponent\ComponentToolsTrait` supplies `dispatchBrowserEvent()` (and its `emit*()` siblings), which both `HasActions` and `HasSchemas` need, so both compose it.
PHP's trait flattening dedupes a trait pulled in through two different composing traits without an `insteadof`, which the test table hosts composing both `HasActions` and `HasSchemas` exercise.
No conflict resolution is needed.

### Dynamic Livewire properties are not ported because they hide from PHPStan

Filament's trait uses `ResolvesDynamicLivewireProperties`, whose `__get()` answers an undeclared property with the schema `getSchema($property)` builds, or with the action `getAction()` finds, so a Blade view can write `$this->form`.
A magic `__get()` is an API PHPStan cannot see, which the port's Symfony-idiom principle rules out whatever its source.
Twig reaches a schema through `getSchema()` or `sy_render_schema()` instead, so the trait is **skipped**.

### The host-level afterStateUpdated hook is renamed to `callAfterSchemaStateUpdated`

Filament names the host method `updatedInteractsWithSchemas` (mirroring the Livewire `updated<Trait>` convention).
Sylament names it `callAfterSchemaStateUpdated` to keep it distinct from the component-level `afterStateUpdated()` setter that lives on the state concern (see [`component.md`](component.md)), with which a host-level `afterStateUpdated` would collide.
The rename is deliberate and permanent.

### The host carries no state-writing testing helpers

Filament folds `fillFormDataForTesting()`, the hook toggles and `unsetMissingNumericArrayKeys()` into `InteractsWithSchemas`, beside the `#[Locked]` `$areSchemaStateUpdateHooksDisabledForTesting` flag, so its `fillForm()` can write state in process.
Here [`fillForm()`](../forms/tests-forms.md#fillform-sends-one-live-request-per-key) writes through live requests and prunes numeric keys itself, so the host's only method that exists for tests is the contract's `getDefaultTestingSchemaName()`.

### The host's fill() is Sylament-only and fills the schema named schema

Filament's `InteractsWithSchemas` has no `fill()`: a page fills the schema it names, as `$this->form->fill()`, and Livewire's own `fill()` fills the component's properties.
The port's `fill()` fills the schema named `schema` (`getSchema()` with no name), so a host whose only builder is `form()` gets a `RuntimeException` from it and fills with `getSchema('form')->fill()` instead.
The testing API's `fillForm()` does not follow it: it fills the schema the host's `getDefaultTestingSchemaName()` names, the first entry of `schemas()`, so the two agree only on a host whose first schema is `schema`.
