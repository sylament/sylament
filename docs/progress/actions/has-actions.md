---
description: The host-side trait a UX LiveComponent page composes to mount, resolve, call and unmount a stack of Actions.
ports:
  - vendor/filament/actions/src/Concerns/InteractsWithActions.php
owns:
  - packages/actions/src/Concerns/HasActions.php
---
# HasActions (actions)

`Sylament\Actions\Concerns\HasActions` is the trait behind the [`InteractsWithActions`](interacts-with-actions.md) contract, and the [swapped](../renames.md#interface-and-trait-names-are-swapped) counterpart of Filament's `Concerns\InteractsWithActions`.
The stack's rendering, its per-frame modal ids and its open state are in [modals.md](modals.md).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`$mountedActions`](../../../packages/actions/src/Concerns/HasActions.php) stack + `dehydrateMountedActions()` | `Concerns/InteractsWithActions.php` `$mountedActions` | done | — | [diverges](#the-mounted-action-stack-is-a-server-controlled-liveprop-not-a-client-writable-array) · [diverges](#the-mountedactions-liveprop-dehydrates-through-a-bridge-method) · [semantics](#the-mounted-action-descriptor-is-typed-string-keyed-and-the-client-fills-two-thirds-of-it) |
| [`mountAction()`](../../../packages/actions/src/Concerns/HasActions.php) | `Concerns/InteractsWithActions.php` `mountAction()` | in progress | — | [detail](#mountaction-lacks-three-of-filaments-arms) · [detail](#no-table-cache-flush-runs-before-a-selected-records-action-mounts-or-is-called) · [semantics](#an-unauthorized-action-is-refused-on-every-live-request) · [diverges](#the-error-bag-reset-is-scoped-to-one-frame-not-a-global-reset) |
| [`callMountedAction(array $arguments = [])`](../../../packages/actions/src/Concerns/HasActions.php) | `Concerns/InteractsWithActions.php` `callMountedAction()` | in progress | — | [detail](#callmountedaction-lacks-the-exposesstatetoactiondata-merge) · [detail](#no-table-cache-flush-runs-before-a-selected-records-action-mounts-or-is-called) · [semantics](#callmountedaction-runs-filaments-pipeline-in-filaments-order) · [semantics](#an-unauthorized-action-is-refused-on-every-live-request) · [diverges](#a-redirect-leaves-the-pipeline-as-a-returned-response-not-through-a-framework-side-bag) · [diverges](#every-mounted-action-run-flushes-a-table-hosts-records-cache) · [semantics](#clearrecordafter-runs-at-both-of-filaments-sites) · [diverges](#a-schema-less-action-is-called-with-no-arguments-not-with-a-pair-of-nulls) |
| [`unmountAction(bool\|string\|null $cancelParentActions = null)`](../../../packages/actions/src/Concerns/HasActions.php) | `Concerns/InteractsWithActions.php` `unmountAction()` | in progress | — | [detail](#unmountaction-drops-the-default-action-reset) · [diverges](modals.md#the-stack-is-choreographed-declaratively-not-by-client-events) · [diverges](#the-error-bag-reset-is-scoped-to-one-frame-not-a-global-reset) · [semantics](#clearrecordafter-runs-at-both-of-filaments-sites) |
| [`unmountActionsWithoutModals()`](../../../packages/actions/src/Concerns/HasActions.php) + `$mountActionNestingLevel` | `Concerns/InteractsWithActions.php` `unmountActionsWithoutModals()` / `$mountActionNestingLevel` | done | — | — |
| [`replaceMountedAction()`](../../../packages/actions/src/Concerns/HasActions.php) | `Concerns/InteractsWithActions.php` `replaceMountedAction()` | done | — | [diverges](modals.md#a-frame-carries-two-identities-an-index-scoped-dialog-and-a-name-scoped-wrapper) |
| [`getMountedAction(?int $actionNestingIndex = null)`](../../../packages/actions/src/Concerns/HasActions.php) | `Concerns/InteractsWithActions.php` `getMountedAction()` | done | — | [diverges](#getmountedaction-never-guards-its-own-read-with-a-catch) |
| [`getMountedActions()`](../../../packages/actions/src/Concerns/HasActions.php) | `Concerns/InteractsWithActions.php` `getMountedActions()` | done | — | [diverges](#the-mountedactions-liveprop-dehydrates-through-a-bridge-method) |
| Resolved-frame cache ([`$cachedMountedActions`](../../../packages/actions/src/Concerns/HasActions.php), `cacheMountedActions()`) | `Concerns/InteractsWithActions.php` `$cachedMountedActions` / `truncateCachedMountedActions()` | done | — | [semantics](#an-unauthorized-action-is-refused-on-every-live-request) |
| [`isMountedActionAvailable()`](../../../packages/actions/src/Concerns/HasActions.php) | `Concerns/InteractsWithActions.php` `isMountedActionAvailable()` | done | — | [semantics](#a-hidden-group-field-or-column-refuses-its-action) · [semantics](#an-unauthorized-action-is-refused-on-every-live-request) |
| Resolving stack ([`$resolvingMountedActions`](../../../packages/actions/src/Concerns/HasActions.php)) | `Concerns/InteractsWithActions.php` `$resolvingMountedActions` | done | — | [semantics](#the-getters-answer-the-frames-resolved-so-far-while-a-stack-resolves) |
| `isActionMounted()` | `Concerns/InteractsWithActions.php` `isActionMounted()` | todo | — | — |
| The stale-stack self-heal ([`afterMountedActionsHydrated()`](../../../packages/actions/src/Concerns/HasActions.php)) | `Concerns/InteractsWithActions.php` `bootedInteractsWithActions()` / `unmountUnavailableActions()` | done | — | [diverges](#the-stale-stack-self-heal-is-a-posthydrate-hook-not-a-boot-hook) · [semantics](#an-unauthorized-action-is-refused-on-every-live-request) |
| Per-frame schema re-cache at hydrate | `Concerns/InteractsWithActions.php` `resolveActions()` | done | — | [diverges](#the-mounted-action-schema-re-cache-runs-above-callafterschemastateupdated-by-explicit-posthydrate-priorities) · [semantics](#a-mounted-modals-validation-errors-survive-an-unrelated-live-update) |
| [`getAction(string $name)`](../../../packages/actions/src/Concerns/HasActions.php) | `Concerns/InteractsWithActions.php` `getAction()` | in progress | — | [detail](#getaction-finds-an-action-by-its-method-and-mounts-it-only-under-its-own-name) · [diverges](#getaction-answers-a-mismatched-action-uncached-where-filaments-answers-null) |
| [`resolveActions()`](../../../packages/actions/src/Concerns/HasActions.php) (protected) | `Concerns/InteractsWithActions.php` `resolveActions()` | done | — | [semantics](#an-unauthorized-action-is-refused-on-every-live-request) · [diverges](#resolution-stops-at-the-first-null-frame-and-a-deeper-frame-reaches-schema-context-only-through-the-cache) · [diverges](#no-resolved-action-is-booted) · [diverges](#resolveactions-takes-no-ismounting-flag) · [diverges](#the-table-branch-reaches-tables-through-a-guarded-soft-reference) · [diverges](#the-mounted-action-schema-re-cache-runs-above-callafterschemastateupdated-by-explicit-posthydrate-priorities) · [diverges](#a-root-or-schema-component-frames-record-key-is-compared-with-the-key-its-action-mints-and-binds-nothing) |
| `resolveActions()`'s copy of an action already on the stack | `Concerns/InteractsWithActions.php` `resolveActions()` | todo | — | [detail](#an-action-mounted-on-top-of-itself-shares-one-object-between-its-frames) |
| [`getMaxMountedActions()`](../../../packages/actions/src/Concerns/HasActions.php) (protected) | `Concerns/InteractsWithActions.php` `getMaxMountedActions()` | done | — | [semantics](#a-stack-deeper-than-getmaxmountedactions-never-resolves) |
| [`resolveAction()`](../../../packages/actions/src/Concerns/HasActions.php) (protected) | `Concerns/InteractsWithActions.php` `resolveAction()` | done | — | [diverges](#a-root-or-schema-component-frames-record-key-is-compared-with-the-key-its-action-mints-and-binds-nothing) |
| [`resolveTableAction()`](../../../packages/actions/src/Concerns/HasActions.php) (protected) | `Concerns/InteractsWithActions.php` `resolveTableAction()` | done | — | [semantics](#a-client-supplied-record-key-is-type-checked-before-the-lookup) · [diverges](#the-table-branch-reaches-tables-through-a-guarded-soft-reference) · [diverges](#a-table-context-on-a-non-table-host-is-a-wiring-bug-not-a-miss) · [diverges](#a-record-or-column-action-resolved-without-a-record-key-mounts-nothing) |
| [`resolveSchemaComponentAction()`](../../../packages/actions/src/Concerns/HasActions.php) (protected) | `Concerns/InteractsWithActions.php` `resolveSchemaComponentAction()` | done | — | [diverges](#schema-context-resolution-returns-null-instead-of-throwing) |
| [`cacheAction()`](../../../packages/actions/src/Concerns/HasActions.php) + `$cachedActions` | `Concerns/InteractsWithActions.php` `cacheAction()` | done | — | — |
| `mergeCachedActions()` / `cacheTraitActions()` | `Concerns/InteractsWithActions.php` `mergeCachedActions()` / `cacheTraitActions()` | skipped | — | [diverges](#only-the-per-name-action-cache-is-ported) |
| [Action-schema integration](../../../packages/actions/src/Concerns/HasActions.php) (`getMountedActionSchema()`, `mountedActionHasSchema()`, `getMountedActionSchemaRecord()`, `forgetMountedActionSchema()`, `forgetCachedMountedActionSchemas()`) | `Concerns/InteractsWithActions.php` (`getMountedActionSchemaModel()`, `forgetCachedMountedActionSchemas()`) | done | — | [has-schema.md](has-schema.md) · [semantics](#the-per-mount-schema-is-seeded-with-the-actions-record-and-the-dotted-operation) · [diverges](#per-mount-form-state-lives-in-a-sibling-bag-not-in-the-stack-descriptor) · [diverges](#the-has-schema-check-is-memoized-separately-because-the-schema-cache-cannot-hold-null) · [diverges](#a-schema-bearing-action-on-a-host-without-schemas-throws) · [diverges](#set-and-get-are-unavailable-to-an-action-inside-a-mounted-action-schema) |
| `getMountedActionSchemaName()` | `Concerns/InteractsWithActions.php` `getMountedActionSchemaName()` | skipped | — | [interacts-with-actions.md](interacts-with-actions.md#getmountedactionschemaname-is-not-declared-because-the-name-is-built-inline) |
| `mountedActionHasForm()` / `getMountedActionForm()` (deprecated) | `Concerns/InteractsWithActions.php` `mountedActionHasForm()` / `getMountedActionForm()` | skipped | — | [diverges](#the-deprecated-mountedactionhasform-and-getmountedactionform-aliases-are-not-ported) |
| [`$mountedActionsData`](../../../packages/actions/src/Concerns/HasActions.php) + `getMountedActionData()` | `Concerns/InteractsWithActions.php` `mountedActions.{i}.data` | done | — | [diverges](#per-mount-form-state-lives-in-a-sibling-bag-not-in-the-stack-descriptor) |
| `#[Url]`-bound default-action state (`defaultAction*`, `defaultTableAction*`, `getDefaultActionUrlContext()`, `getDefaultTableActionUrlContext()`) | `Concerns/InteractsWithActions.php` public `#[Url]` properties | todo | — | [detail](#url-bound-default-action-state-is-not-ported) |
| [`getDefaultActionUrl()`](../../../packages/actions/src/Concerns/HasActions.php) | `Concerns/InteractsWithActions.php` `getDefaultActionUrl()` | done | — | — |
| [`getDefaultActionSuccessRedirectUrl()`](../../../packages/actions/src/Concerns/HasActions.php) / [`getDefaultActionFailureRedirectUrl()`](../../../packages/actions/src/Concerns/HasActions.php) | `Concerns/InteractsWithActions.php` `getDefaultActionSuccessRedirectUrl()` / `getDefaultActionFailureRedirectUrl()` | done | — | — |
| [`getDefaultActionSchemaResolver()`](../../../packages/actions/src/Concerns/HasActions.php) / [`getDefaultActionRecord()`](../../../packages/actions/src/Concerns/HasActions.php) / [`getDefaultActionRecordTitle()`](../../../packages/actions/src/Concerns/HasActions.php) / [`getDefaultActionRecordClass()`](../../../packages/actions/src/Concerns/HasActions.php) / [`getDefaultActionRecordLabel()`](../../../packages/actions/src/Concerns/HasActions.php) | `Concerns/InteractsWithActions.php` `getDefaultActionSchemaResolver()` / `getDefaultActionRecord()` / `getDefaultActionRecordTitle()` / `getDefaultActionModel()` / `getDefaultActionModelLabel()` | done | — | [semantics](#getdefaultactionrecord-answers-a-record-never-a-bare-key) · [interacts-with-actions.md](interacts-with-actions.md#the-host-record-hooks-may-answer-a-message) |
| [`getDefaultActionRelationship()`](../../../packages/actions/src/Concerns/HasActions.php) | `Concerns/InteractsWithActions.php` `getDefaultActionRelationship()` | done | — | — |
| [`getDefaultActionAuthorizationResponse()`](../../../packages/actions/src/Concerns/HasActions.php) / [`getDefaultActionIndividualRecordAuthorizationResponseResolver()`](../../../packages/actions/src/Concerns/HasActions.php) | `Concerns/InteractsWithActions.php` (same names) | done | — | [semantics](#the-getdefaultaction-host-override-hooks-default-to-null-on-the-trait) |
| `forceRender()` / `partiallyRenderActionParentSchema()` | `Concerns/InteractsWithActions.php` `forceRender()` / `partiallyRenderActionParentSchema()` | blocked | schemas partial-render infrastructure (`PartialsComponentHook`) | [detail](#partial-re-render-is-not-ported) |
| [`afterActionCalled()`](../../../packages/actions/src/Concerns/HasActions.php) hook | `Concerns/InteractsWithActions.php` `afterActionCalled()` | done | — | — |
| `bootedInteractsWithActions()` boot wiring | `Concerns/InteractsWithActions.php` `bootedInteractsWithActions()` | skipped | — | [diverges](#there-is-no-boot-hook) |
| [`setActionRateLimiter()`](../../../packages/actions/src/Concerns/HasActions.php) and the rate limit `callMountedAction()` applies | `Concerns/InteractsWithActions.php` `callMountedAction()`, `DanHarrin\LivewireRateLimiting\WithRateLimiting` | done | — | [semantics](can-be-rate-limited.md#a-rate-limit-counts-a-minutes-calls-after-the-availability-check-and-before-the-schema) · [diverges](can-be-rate-limited.md#the-key-holds-what-the-server-resolved-and-names-the-user-before-the-address) |
| `getOriginallyMountedActionIndex()` + `$originallyMountedActionIndex` | `Concerns/InteractsWithActions.php` `getOriginallyMountedActionIndex()` | skipped | — | [diverges](#originallymountedactionindex-and-getoriginallymountedactionindex-are-not-ported) |
| `syncActionModals()` | `Concerns/InteractsWithActions.php` `syncActionModals()` | skipped | — | [modals.md](modals.md#the-stack-is-choreographed-declaratively-not-by-client-events) |
| _rest not audited yet_ | — | — | — | — |

## Details

### An action mounted on top of itself shares one object between its frames

Filament's `resolveActions()` copies an action that already stands in the stack it is resolving, so each frame keeps its own parent, arguments and nesting index.
The port's does not, so where one component's action is mounted twice, the upper frame's arguments and index replace the lower one's.
A request that mounts it for two records and calls it twice runs both calls on the second record; a request per click runs each on its own.

### `mountAction()` lacks three of Filament's arms

Filament's `mountAction()` validates the child schemas of an `ExposesStateToActionData` schema component before the mount lifecycle, stores `hasUnsavedChangesAlert()` on the descriptor (the [unsaved-changes row](can-open-modal.md#surface)), and refuses to auto-run a modal-less action mounted with `mountedFromUrl` (the [default-action state](#url-bound-default-action-state-is-not-ported)).
The port has none of the three, and no `ExposesStateToActionData` interface exists.
Everything else runs in Filament's order: push, resolve, unmount the pushed frame with `cancelParentActions: false` on a miss, a disabled action, or a URL action whose click handler is off, send the [unauthorized notification](#an-unauthorized-action-is-refused-on-every-live-request) and cancel, `callBeforeFormFilled()` → `mount(['form' => $schema, 'schema' => $schema])` → `callAfterFormFilled()`, and the modal-open gate, whose modal-less arm calls the action and unmounts it with `cancelParentActions: false` if it is still the mounted action.
The port also seeds the frame's [data bag slot](#per-mount-form-state-lives-in-a-sibling-bag-not-in-the-stack-descriptor) before anything can render.

### `callMountedAction()` lacks the `ExposesStateToActionData` merge

Filament's `callMountedAction()` merges the state of an `ExposesStateToActionData` component's child schemas into the action's data.
Without that interface, the port's data is the schema's own state.
Two of Filament's statements also differ, for no recorded reason: its successful run ends with `$action->resetData()` after restoring the arguments, which the port omits, and its modal-less `ValidationException` catch unmounts with `cancelParentActions: false`, where the port's `unmountAction()` call in the same catch consults the action's cancel cascade.
Filament's `mergeMountedActionArguments()`, which writes merged arguments back into the persisted descriptor, is [tracked on the contract](interacts-with-actions.md#schema-mount-plumbing-is-not-on-the-contract); this method's transient merge-and-restore is not it.

### `unmountAction()` drops the default-action reset

The cancel cascade is Filament's: `false` pops one frame, `true` clears the stack, `null` consults the mounted action's `shouldCancelAllParentActions()` and then `getParentActionToCancelTo()`, a string pops until that named parent has itself been popped, and a `null` action takes the pop-one branch.
Absent is Filament's reset of `defaultAction` / `defaultActionArguments` / `defaultActionContext` to `[]` when the stack empties on a host that `isDefaultActionUrlTarget()`, since those `#[Url]` properties are [not ported](#url-bound-default-action-state-is-not-ported); it lands with them.
`syncActionModals()` has no port by design: see [declarative choreography](modals.md#the-stack-is-choreographed-declaratively-not-by-client-events).

### `getAction()` finds an action by its method and mounts it only under its own name

The port's `getAction(string $name)` carries Filament's generic arm: the `$cachedActions` lookup first, then `"{$name}Action"` preferred over the bare `"{$name}"` method (the suffixed form is skipped when the name already ends in `Action`), then a `ReflectionMethod` gate that refuses a method with a required parameter or one whose declared return type does not include `Action`, and an [`ActionNotResolvableException`](../../../packages/actions/src/Exceptions/ActionNotResolvableException.php) when a gate-passing factory returns a non-`Action` at runtime.
An unknown name returns `null`.
Reflecting before invoking is a security gate: `mountAction()`'s `$name` is a client-writable `#[LiveArg]`, and the two gates keep `getAction($clientName)` from invoking an arbitrary host method or one that would throw an `ArgumentCountError`.
Before them it refuses a method the [`InteractsWithActions`](interacts-with-actions.md) contract declares, as [`resolveSchemaByName()`](../schemas/interacts-with-schemas.md#resolveschemabyname-is-a-sylament-only-extraction-with-no-filament-source) refuses the schemas contract's, because `getMountedAction()` passes both gates and is the host's own machinery: a client naming it `getMounted` or `getMountedAction` would have it invoked while the stack [resolves](#the-getters-answer-the-frames-resolved-so-far-while-a-stack-resolves), and `getAction()` would answer the mounted action under a name that is not its own.
`resolveAction()`'s root arm then answers `null` for a method whose action has another name, so `mountAction()` unmounts the frame as for an unknown name.
`resolveActions()` carries Filament's blank-name guard, throwing the same exception.
Absent: Filament's `string | array $actions` descriptor-list form and its `$isMounting` flag; the nesting and the table-scoped and schema-scoped branches live on `resolveActions()`, whose loop calls this method once per root frame.
The descriptor-list form lands when a caller wants it.

### `#[Url]`-bound default-action state is not ported

Filament exposes `defaultAction`, `defaultActionArguments`, `defaultActionContext`, `defaultTableAction`, `defaultTableActionRecord` and `defaultTableActionArguments` as `#[Url(as: …)]`-bound public properties, so an action can be pre-mounted from the query string on page load, with `getDefaultActionUrlContext()` / `getDefaultTableActionUrlContext()` stamping `mountedFromUrl` on the context (`unmountAction()` resets them to `[]`, not `null`, to avoid Livewire's `'null'`-string URL bug).
The port has none of these properties and nothing that reads them to auto-mount an action.

The mechanism is not the blocker: UX LiveComponent's `#[LiveProp(url: …)]`, static or through a [per-prop `modifier:`](../tables/has-table.md#the-url-binding-is-a-per-prop-liveprop-modifier-opted-into-by-the-page) where the parameter name is computed, is the counterpart of Livewire's `#[Url]`.
What is missing is everything the binding feeds.
Filament calls `mountAction()` from those properties before the first render; the port has no such moment, and its design questions are its own: a mounted action's schema filled and validated on a GET, not a live action, six parameters (a client-supplied action name, arguments and record key) that need the untrusted-edge treatment a live mount gets, and a URL-opened modal surviving a refresh without re-firing its side effects.
The four `defaultTableAction*` members land with it or not at all: they deep-link a table row action, the same machinery one context over.

### Partial re-render is not ported

Filament's `forceRender()` (`app(PartialsComponentHook::class)->forceRender($this)`) and `partiallyRenderActionParentSchema()` walk up an action's schema and component ancestry to render only the affected schema after a successful `callMountedAction()`.
Sylament has no `PartialsComponentHook` equivalent, so every action call re-renders the whole LiveComponent.
It waits on a partial-render mechanism in schemas, and is low priority until render cost matters.

### No table-cache flush runs before a selected-records action mounts or is called

Filament's `mountAction()` and `callMountedAction()` call `flushCachedTableRecords()` on a `HasTable` host before an action that `hasCanAccessSelectedRecords()` runs (`InteractsWithActions`), and that flush clears the cached selected records too ([`HasRecords::flushCachedTableRecords()`](../../../vendor/filament/tables/src/Concerns/HasRecords.php)), so `mountUsing()` and `action()` each resolve the selection against the current records.
The port flushes only in `callMountedAction()`'s `finally`, and its [`flushCachedTableRecords()`](../tables/has-table.md) leaves both selection memos, `$cachedSelectedTableRecords` and `$cachedSelectedTableRecordKeys`, set.
So a modal-less action whose `mountUsing()` changes a selected record's selectability runs `action()` over the selection `mountUsing()` resolved, in the same request.
**Next step:** flush before the mount and the call of an action that accesses selected records, once `flushCachedTableRecords()` also clears both selection memos, which the tables trail owns.

## Semantics

### The `getDefaultAction*` host override hooks default to `null` on the trait

Filament's `getDefaultAction*(Action $action)` methods all return `null`: extension points a host page overrides to supply context-free defaults to any action it mounts.
Each lands by one recipe: declare it on [the contract](interacts-with-actions.md), default it to `return null;` here, and ship it with the `Action`-side concern that reads it (the per-record resolver excepted, below), so every host that composes this trait satisfies the wider interface with no edit.
The readers: [`CreateAction`](create-action.md) / [`EditAction`](edit-action.md) reach their resource page through `getDefaultActionUrl()`; [`CanRedirect`](action.md) reads the redirect pair; the [record chain on `Action`](action.md#the-record-chain-reaches-the-schema-the-component-and-the-host) walks to `getDefaultActionRecord()`, `getDefaultActionRecordTitle()`, `getDefaultActionRecordClass()` and `getDefaultActionRecordLabel()`; [`HasSchema::getSchema()`](has-schema.md) reads `getDefaultActionSchemaResolver()`; and [`CreateAction::getRelationship()`](create-action.md#the-created-record-joins-the-relationship-in-the-same-flush) ends at `getDefaultActionRelationship()`.
Two are renames, `getDefaultActionModel` and `getDefaultActionModelLabel`, under the [record vocabulary](../renames.md#the-model-vocabulary-collapses-onto-record).
A host answering any of them [must discriminate by action](interacts-with-actions.md#a-host-answering-the-url-hook-must-discriminate-by-action).
The record label and title hooks may answer a message ([interacts-with-actions.md](interacts-with-actions.md#the-host-record-hooks-may-answer-a-message)).

[`CanBeAuthorized::getAuthorizationResponse()`](can-be-authorized.md#an-action-with-no-authorize-call-takes-its-hosts-default-answer) reads `getDefaultActionAuthorizationResponse()`; [per-record authorization](can-be-authorized.md#a-record-is-asked-by-its-ability-its-closure-or-its-hosts-resolver) reads `getDefaultActionIndividualRecordAuthorizationResponseResolver()`.

### A hidden group, field or column refuses its action

Filament's `isMountedActionAvailable()` also refuses an action whose containing schema component, container or table column is hidden, and its `isDisabled()` term covers an action whose group is hidden, because `Action::isHidden()` asks the group's `baseIsHidden()` first ([action.md](action.md#canbehidden-omits-the-tables-visibility-cache)).
The port's check carries that term, so a row action of a group its user may not see is refused at its mount and on a call that user replays (pinned through a group only an admin sees).
It refuses the other two at every resolution, which the check follows: an action on a hidden field, because [`Schema::getAction()`](../schemas/schema.md#getaction-searches-visible-components-depth-first-by-nested-key) walks visible components only and a schema has no `hidden()` of its own, and a hidden column's action, which `resolveTableAction()` refuses with the record bound to the column first, as Filament's `resolveActions()` does (pinned by a column only an admin sees, mounted as a user, and by a column hidden for one record, mounted with that record's key).

### An unauthorized action is refused on every live request

Every live request asks the voters again about the whole mounted stack, so a stack replayed by another user, or after a revoked access, is refused whatever the page shows.
`afterMountedActionsHydrated()` refuses a stack that no longer resolves or holds an action `isMountedActionAvailable()` refuses: disabled, unauthorized, or a link whose click handler is off, three of Filament's terms ([semantics](#a-hidden-group-field-or-column-refuses-its-action)); an action with `authorizationNotification()` stays enabled while unauthorized, so only `isAuthorized()` refuses it.
`resolveActions()` refuses a frame under a disabled or unauthorized parent at every resolution.
`mountAction()` sends a denied action's [unauthorized notification](can-notify.md#the-unauthorized-notification-is-titled-by-the-denials-message), if it has one, and cancels; any other unauthorized action is disabled, whether it is hidden or [shows its denial as a tooltip](can-be-authorized.md#an-unauthorized-action-is-hidden-unless-a-tooltip-or-a-notification-shows-its-message).
`callMountedAction()` merges the call's arguments and [checks the frames' record keys](#a-root-or-schema-component-frames-record-key-is-compared-with-the-key-its-action-mints-and-binds-nothing) before it asks every mounted action again, so a closure, a `record()` closure over the arguments included, is judged on what the body would run on; a refused top action stays mounted, and a refused parent unmounts the stack.

A refused stack leaves nothing live: the hook runs [above](#the-mounted-action-schema-re-cache-runs-above-callafterschemastateupdated-by-explicit-posthydrate-priorities) the state hooks and forgets every `mountedActionSchema{N}` (`forgetCachedMountedActionSchemas()`), the stack, its resolved cache, `$mountedActionsData` and the has-schema memo, so no `afterStateUpdated` hook, exposed method or upload reaches its fields, which [`resolveSchemaByName()`](../schemas/interacts-with-schemas.md#resolveschemabyname-is-a-sylament-only-extraction-with-no-filament-source) cannot rebuild.
Its schemas are still built on the refusing request, as in Filament's order, because `resolveActions()` caches each frame's before the hook asks: the action's `schema()` closure, the host's default schema resolver and `modifyWizardUsing` run, and nothing reads their state.
`cacheMountedActions()`'s catch forgets the schemas too, so a stack refused for any reason, such as a deleted record, keeps none.
The hook's own test would refuse every stack that forget or the `resolveActions()` parent check refuses on a live request, so no case pins either alone; both guard a resolution later in a request, such as a body that mounts again.

Filament asks in `cacheMountedActions()`, skipping the entry `mountAction()` is resolving, and again in `unmountUnavailableActions()` before a render, because Livewire applies updates after its boot hook resolved the stack; UX applies them before any `#[PostHydrate]` hook, so the port asks at the hook, where the client's stack enters, and in `callMountedAction()`, and `assertActionExists()`, which resolves through `getMountedActions()`, still finds a hidden action, as Filament's `getAction()` does.
Pinned through live requests as an admin `PublishVoter` grants and a user it denies, each beside the admin's run: a forged mount of a hidden, a tooltip and a notification action, a forged call, a child under a parent the user may not use, a two-frame stack replayed by the user, a closure judged on a forged argument, and a refused stack's state hook, exposed method and upload.

### A stack deeper than `getMaxMountedActions()` never resolves

`getMaxMountedActions()` answers Filament's 20.
`resolveActions()` throws `ActionNotResolvableException` for a longer stack, so the stale-stack hook and `getMountedActions()` refuse it whole, and `getMountedAction()` answers `null` before resolving any of it, so `mountAction()` pops a frame past the limit and the frames beneath keep their schemas.
A client grows the stack by one frame per `mountAction()` call, and a schema component's action resolves under any parent, so without the limit every later request would resolve a stack as deep as the client built it.
Pinned by twenty nested frames opening and a twenty-first refused; `mountAction()` meets the limit in `getMountedAction()` first, so the case passes with either check alone.

### `callMountedAction()` runs Filament's pipeline in Filament's order

The port merges the caller's `#[LiveArg]` `$arguments` into the top action and restores the originals afterwards, refuses a root or schema component frame's [record key the action does not mint](#a-root-or-schema-component-frames-record-key-is-compared-with-the-key-its-action-mints-and-binds-nothing), refuses the call unless every mounted action is [available](#an-unauthorized-action-is-refused-on-every-live-request), counts it against the action's [rate limit](can-be-rate-limited.md#a-rate-limit-counts-a-minutes-calls-after-the-availability-check-and-before-the-schema), then opens the database transaction and runs, inside it: the schema arm, `call()`, `callAfter()`, `afterActionCalled()`, and the success or failure notification followed by the matching redirect, so the flashed notification survives the navigation.
`Halt` keeps the action mounted, for `mountAction()` to unmount when it has no modal, `Cancel` falls through to the unmount, and after the commit the starting stack is compared with the current one, by names and contexts only: a `replaceMountedAction()` mid-call returns without unmounting.
The [redirect read](#a-redirect-leaves-the-pipeline-as-a-returned-response-not-through-a-framework-side-bag) sits above that comparison, in Filament's relative order.

The schema arm, guarded by `mountedActionHasSchema()`, calls `callBeforeFormValidated()`, `$schema->getState()`, then `callAfterFormValidated()`, `data($state)` and `callBefore()`, so nothing after validation runs when the state is invalid; a schema-less action calls `callBefore()` alone.
Filament runs those three inside [`getState(afterValidate: …)`](../schemas/schema.md), the same behavior, since the callback is `getState()`'s last statement before its `return`.
The port writes the state into a local because PHPStan reads no PHPDoc above a closure, so a closure parameter carries no key type for `Action::data()`'s `array<string, mixed>`.
`call()` receives the mounted schema as both `form` and `schema`, so an `action()` closure can ask for `Schema $schema` as a `mount()` closure can; a schema-less action is [called with no arguments](#a-schema-less-action-is-called-with-no-arguments-not-with-a-pair-of-nulls).

A [`ValidationException`](../schemas/can-be-validated.md) rolls back and propagates when the action has a modal to keep open, since the stack, the data bag and the error bag are already correct and the re-render is the retry; only the modal-less case first restores the arguments, calls `resetData()` and unmounts, because no dialog is left to hold the messages.

As in Filament, `beginDatabaseTransaction()` is the first statement inside the `try`, so validation and the redirect resolution run in the transaction too.
`Halt` and `Cancel` commit or roll back per the flag their exception carries ([the pair](../support/cancel.md)), `Cancel` marking the transaction finalized so the tail does not commit twice, and `ValidationException` and any other `Throwable` roll back and rethrow.
That rollback is unguarded, as in Filament: when `beginDatabaseTransaction()` itself throws (an unreachable connection, a registry whose manager is not an ORM one), `rollBackDatabaseTransaction()` throws in turn and replaces the original cause.
A `hasBegun` flag would keep the first exception but invent state Filament does not carry, on an infrastructure-failure path.

### The per-mount schema is seeded with the action's record and the dotted operation

`getMountedActionSchema()` hands the fresh container a `record()` and an `operation()` beside its key, state path and heading level, Filament's own seed under the [record vocabulary](../renames.md#the-model-vocabulary-collapses-onto-record).
The record is what [`Schema::getStateFromRecord()`](../schemas/belongs-to-record.md) fills from and `getData()` writes back to.

The record is `resolveMountedActionSchemaRecord()`, Filament's chain: `$action->getRecord()`, then `$action->getRecordClass()` (a class-string binds the class without an instance, as a create modal wants), then the owning schema component's record or class, then the host's own `getMountedActionSchemaRecord()`.
The two action-side links take `withDefault: false` whenever a schema component owns the action, so a `Select`'s option action or a repeater item action never reaches past its own component to the host's default record; a host-level action keeps the default.
Filament's third link is the component's `getActionSchemaModel()`, which schemas' component `HasActions` does not port ([select.md](../forms/select.md#the-non-relationship-schema-record-is-read-off-the-field-not-off-a-getactionschemamodel)), so the chain reads `getRecord() ?? getRecordClass()` off the component instead.
One link is narrowed: `Action::getRecord()` is `mixed` here, because `record()` takes any value and [nothing resolves a bare key](interacts-with-record.md#a-bare-record-key-the-action-holds-is-never-resolved) the action holds, so a scalar binds nothing rather than reaching `record()`, where a string would mean a class.

It is passed as a closure, which the schema tier's `record()` takes through its `object` arm and evaluates once ([`BelongsToRecord`](../schemas/belongs-to-record.md)), so the seed stays lazy: an eager read during `resolveActions()` would be answered the [frames resolved so far](#the-getters-answer-the-frames-resolved-so-far-while-a-stack-resolves), without the one whose schema is being built.
An action's own `->schema(fn (Schema $schema) => … $schema->record(…))` runs after the seed and wins.

The operation is the dotted chain of mounted action names down to the frame (`edit`, or `edit.attachFile` one modal deeper), computed by `getMountedActionSchemaOperation()`.
Without it, [`Schema::getOperation()`](../schemas/has-operation.md)'s last fallback is the host class name, so `visibleOn('create')` or `hiddenOn()` inside a modal could never match.

### `getDefaultActionRecord()` answers a record, never a bare key

`getDefaultActionRecord()` returns `object|array<string, mixed>|null`, narrower than the `record(mixed)` setter it feeds.
The setter takes any value, as Filament's takes a key, but [nothing resolves a bare key](interacts-with-record.md#a-bare-record-key-the-action-holds-is-never-resolved), so a host answering a default answers the record itself.

### A client-supplied record key is type-checked before the lookup

`resolveTableAction()` is Filament's body (the nested-frame `getModalAction()` hop, the bulk-then-record map read, and the record bind `$resolvedAction->getRootGroup()?->record($record) ?? $resolvedAction->record($record)` that hands a grouped action's record to the group so every dropdown member shares one) with Filament's registered-record-action check: before the lookup, a filled key on an action neither in `getFlatRecordActions()` nor a column's `getAction()`, by identity, throws `ActionNotResolvableException` ("Action [%s] is not registered as a table record action."), so a header, toolbar or bulk action keeps its record class as the voters' [subject](can-be-authorized.md#the-voters-subject-is-the-record-else-its-class-and-explicit-arguments-replace-it).
Pinned through a live mount of a header, a toolbar and a bulk action, each run without a key and refused with one.

`context` is a client-writable `#[LiveArg]`, so the value reaching `getTableRecord(string $key)` could be an array or an object.
A filled key that is neither a string nor an int throws `ActionNotResolvableException`, which the pipeline swallows into the unmount a stale key gets, as Filament's check does.
An int key is cast to a string, because `getTableRecord()` takes `?string` under strict types.
The throw keeps the record bind all-or-nothing: skipping the bind would mount the action recordless and let a `fn (Song $record)` modal closure fatal downstream.
A bulk name absent from both maps takes the same path.

The row it binds to the stack's root is kept, with the action it binds it to, in two private members no frame writes, its key as the table mints it, cleared whenever the stack resolves again, for the rate limiter to count by ([diverges](can-be-rate-limited.md#the-key-holds-what-the-server-resolved-and-names-the-user-before-the-address)).

### `clearRecordAfter()` runs at both of Filament's sites

An `Action` is cached per name for the life of the host object, so a record bound onto one survives the run that bound it.
Filament and the port clear it at exactly two places: `unmountAction()`, once the stack has emptied (never while a parent frame is still open, whose child inherited that record), and `callMountedAction()`'s "the action replaced itself" early return, the one exit that leaves the stack standing without unmounting.

Only an action that asks for it is cleared: [`shouldClearRecordAfter()`](action.md) is a flat `false` on the base, which each create-shaped subclass overrides to true, because Filament's base answers `! $record->exists`, an Eloquent read of whether the bound model is persisted, and no Doctrine equivalent works without an entity manager the action may not have.

### A mounted modal's validation errors survive an unrelated live update

A modal that failed validation keeps its messages while the client types elsewhere on the page, through an ordering, not code that preserves them.
[`HasSchemas::revalidateValidatedSchemas()`](../schemas/has-schemas.md) runs at `#[PostHydrate(priority: -20)]` and re-validates every schema named in `$validatedSchemas` (a `#[LiveProp]`, so the names ride the wire and the messages never do), reading each by name; `resolveActions()` re-registers each mounted frame's schema earlier, at [`#[PostHydrate(priority: 10)]`](#the-mounted-action-schema-re-cache-runs-above-callafterschemastateupdated-by-explicit-posthydrate-priorities).
So the revalidation finds `mountedActionSchema0` in the cache and re-derives the same failures from the hydrated data on every request, which is also why fixing the field clears them without a submit.
Reverse the two priorities and the modal's messages vanish on the next unrelated update.

### The mounted-action descriptor is typed string-keyed, and the client fills two thirds of it

The stack is `array<int, array{name: string, arguments: array<string, mixed>, context: array<string, mixed>}>`, and `arguments` / `context` arrive as `#[LiveArg]` values: the client controls both, so their key type is a claim, not a guarantee, and a hand-written client can post a JSON array where a map belongs.
It is the right claim, since everything downstream declares it (`Action::$arguments`, `mergeArguments()` and `getArguments()` are `array<string, mixed>`), and needs no guard: a list merges by position into arguments no action asked for, crashing nothing, as [`tableFilters`](../tables/host-has-filters.md#the-filter-bags-are-arrays-never-null-and-carry-no-getters) does for its own client-writable bag.
The cost differs: a filter slice is indexed by field name in `apply()` (`$data['isActive']`, and `$data['value']` / `$data['values']` on [`SelectFilter`](../../../packages/tables/src/Filters/SelectFilter.php)), so a posted list reads as silently absent filter state and the query comes back unfiltered.
`arguments` is only merged (`mergeArguments()`) and handed whole to an evaluated closure, never indexed by a name the client did not supply, so the same wrong shape costs an action nothing.

`name` is a guarantee, so `resolveActions()` indexes it without a `??` fallback: it is a native `string` parameter of `mountAction()`, the only other writer is `replaceMountedAction()`, and the prop is not writable, so a hydrated stack that reshaped it would fail ux-live-component's checksum before this trait saw it.
`resolveActions()` spells its two presence checks as `$descriptor['arguments'] !== []` and `mb_trim($descriptor['name']) === ''` rather than `filled()` / `blank()`, because neither value can be `null` and the helpers' `@phpstan-assert-if-*` would make the call constant at level max.

### The getters answer the frames resolved so far while a stack resolves

While `cacheMountedActions()` runs, `getMountedActions()` answers the frames `resolveActions()` has resolved, and `getMountedAction()` one of them by its index, so a closure that takes `$mountedActions` while a frame resolves reads its parents instead of resolving the stack again until memory runs out.
The frame being resolved and those above it answer `null`, as in Filament, whose `$resolvingMountedActions` takes each frame as it resolves too.
A closure answered `[]` there could mint another [record key](#a-root-or-schema-component-frames-record-key-is-compared-with-the-key-its-action-mints-and-binds-nothing) or none and refuse the frame it was drawn for.
`mountedActionHasSchema()` memoizes nothing read while a stack resolves, as Filament memoizes none, since a frame not yet resolved answers no schema and the click would run the body without its form.
Pinned through live requests: a modal's schema action whose `record()`, `schema()` or `visible()` takes `$mountedActions`, and one whose `record()` asks `mountedActionHasSchema()`.

## Divergences

### A redirect leaves the pipeline as a returned response, not through a framework-side bag

Filament's `CanRedirect::redirect()` calls Livewire's `$component->redirect($url, navigate: …)`, which writes into Livewire's request store, and `callMountedAction()` reads `store($this)->has('redirect')` to decide whether to unmount and return early.
UX LiveComponent has no such bag: a `#[LiveAction]` method is the controller (`LiveComponentSubscriber` sets `_controller` to it), so returning a `Symfony\Component\HttpFoundation\RedirectResponse` is the whole mechanism, which the subscriber turns into a `204` carrying `X-Live-Redirect` and the `Location` header the client controller follows.
The port stores the resolved URL on the action ([`getPendingRedirectUrl()`](action.md), Sylament-only), and `callMountedAction()` reads it where Filament reads the store: after the commit, before the argument restore and the replaced-stack comparison, so an action that replaced the mounted stack still navigates.
`mountAction()`'s auto-run path returns this method's value verbatim, so a modal-less action redirects too.
The component is not re-rendered on that path, so `unmountAction()` runs before the return, and Filament's `navigate:` (SPA-mode) argument has no analogue and is dropped: the browser is the one navigation channel.
Storing the URL on the action costs what Filament's per-request bag never does: `$cachedActions` holds one instance for the host object's life, so a second run on that object would navigate on the first run's URL even where the host now answers `null`; a live request hydrates a fresh host, so only a host object kept across two runs of one cached action meets it.
`callMountedAction()` therefore calls `resetPendingRedirect()` once it has read the URL, before unmounting.
The read sits after the `catch (Halt)` that returns `null`, so a `halt()` after `redirect()` ends the run with no redirect, where Filament's already-stored redirect still navigates ([the action's entry](action.md#redirect-records-a-pending-url-instead-of-redirecting-the-host)).

### A root or schema component frame's record key is compared with the key its action mints, and binds nothing

Filament's root arm (`resolveAction()`) reads no record key, and neither does the port's: an action outside a table or a schema takes no record from the client.
A record page's actions keep the page's record through `getDefaultActionRecord()`, and a per-record action outside a table takes `record(fn (array $arguments) => …)`, resolving the record its arguments name through the host's own scoped query.
The port adds a refusal to the root arm, which Filament lacks, and keeps Filament's for a schema component's frame, both in `refuseForeignRecordKey()`: when a frame at any depth names a `schemaComponent`, its action taking its component's record, or the root arm resolves the stack's root frame (no `table` on a table host, so a `table` frame on a host that is no table host lands there too), and the frame sends a `recordKey`, a key that is neither a string nor an int, or that differs as a string from the key the resolved action mints in [`Action::getContext()`](action.md#getcontext-drops-the-record-model-gate), a key sent where it mints none included, throws `ActionNotResolvableException`.
It runs in `resolveActions()` after the frame's arguments merge, and again in `callMountedAction()` after the call's arguments merge, which restores them and empties the stack, as Filament's `refreshMountedActionTableRecord()` unmounts a table frame whose key no longer matches.
A frame refused at its own mount takes only itself off the stack, so the parents of one above the root stay mounted, while a stack refused on a later request or at the call is emptied whole.
So a root frame's action whose `record()` closure reads its arguments is judged on the record they name at the mount and at the call, and a key forged against them refuses the stack.
A schema component's frame is compared because the component it names may hold another record than the one the trigger was drawn for: a component that keys its items by position resolves the frame's path to whatever sits there now, so without the comparison an action opened on one record runs on the next.
`resolveActions()` asks for `schemaComponent` before `table`, so a frame carrying both is compared, as it is resolved.
As in Filament's `resolveActions()`, such a frame is compared only where the action has no record or takes its schema's: one whose own `record()`, or its group's, names another record than its schema's is left alone, because a `Select` that is not `live()` draws its button for one state and mounts it on the next.
The rule accepts a limit: an own `record()` that derives from the component (`fn ($schemaComponent) => $schemaComponent->getRecord()->supplier`) is left alone too, though it moves with the component's position.
An own `record()` that answers the component's own record is compared like any other, so a select drawn for another option and then set to that very record opens on the second click.
Its key is not read at all, a malformed one included, since nothing binds a schema component frame's key.
The port asks again at the call and, unlike Filament, tells two objects apart by class and key rather than identity, because a component's `record()` closure may answer a new object on each read, which an action with no `record()`, or with one answering null, would otherwise pass as a record of its own.
A record that mints no key, one [keyed by several fields or by an association](action.md#getcontext-drops-the-record-model-gate) among them, leaves nothing to compare, so a component that keys such records by position is not guarded.
The key does not name the record's class either, so in a list keyed by position over several classes a record of another class with the same id passes.
An action that takes its component's record and whose body consumed it cannot follow it with `mountAction()`, because its own frame no longer matches: the new frame mounts nothing at once where the key is read anew, a record Doctrine removed having none, and otherwise the next request empties the stack; `replaceMountedAction()` follows it with another action.
A frame that sends no key passes, since Filament's root arm reads none, and the key of a parent's modal action, above the root and naming no schema component, is not compared: `prepareModalAction()` hands it its parent's record only when it has no `record()` of its own, so one with its own closure neither inherits nor is compared.
The record is still the client's choice through the arguments, which is why an action outside a table keeps the [rate-limit key](can-be-rate-limited.md#the-key-holds-what-the-server-resolved-and-names-the-user-before-the-address) of its name alone.
Pinned through live requests: a key on an action holding no record (a host action, and a `table` frame on a host that is no table host), a key naming another record than the action's own, the key a record page's action mints (a string and an int), a key that is no string or int, a per-record action judged on the record its arguments name, a key forged against the arguments at the mount and at the call, a schema component's key where its action mints none, an item action whose position another record took (at the root and inside a modal), a replaced record of a component answering a new object on each read (for an action without a `record()` and for one whose `record()` answers null), a record the confirming request replaced under a modal's action, an action with its own `record()` drawn for another state than it mounts on, a frame carrying a `table` flag beside its `schemaComponent`, and in panels a list page's header action, a record page's and a nested record page's.

### Every mounted-action run flushes a table host's records cache

`HasTable::getTableRecords()` memoizes into `$cachedTableRecords`, which outlives a run on the same host object.
Without a flush, a modal create would render its new row only when nothing had populated that cache before the write; a header action reading `getAllTableRecordsCount()` first would hide it.
So `callMountedAction()` calls [`flushCachedTableRecords()`](../tables/has-table.md) on any `InteractsWithTable` host, through the `getActionsTableHostOrNull()` guard the [table branch](#the-table-branch-reaches-tables-through-a-guarded-soft-reference) uses.

It runs in a `finally` around the whole run, so success, an explicit `failure()`, a `Halt` out of a create-another, a `Cancel` and a rethrown `ValidationException` all reach it.
A success-only flush would be wrong: an action that halted or failed after its write has still written, and the stale cache is what the user would see.
Filament flushes before an action that accesses selected records ([detail](#no-table-cache-flush-runs-before-a-selected-records-action-mounts-or-is-called)), never after a run, because Livewire re-renders from a fresh component each request, so its table cache cannot outlive the call.

### Schema-context resolution returns null instead of throwing

Filament folds every schema-context resolution failure (an unknown table, schema or action, a host missing the schemas contract) into the swallowable `ActionNotResolvableException` its mount pipeline catches.
The port throws that exception on the generic arm (blank descriptor names, lying factories: [getAction()](#getaction-finds-an-action-by-its-method-and-mounts-it-only-under-its-own-name)), but a schema-context miss is a `null` return that `mountAction()`'s null branch turns into an unmount, the same outcome without the control-flow exception.
A host that receives a `schemaComponent` context without implementing schemas' [`InteractsWithSchemas`](../../../packages/schemas/src/Contracts/InteractsWithSchemas.php) is a wiring bug, not a client-data miss, so `resolveSchemaComponentAction()` throws a `LogicException` naming both fixes (implement the contract, compose the `HasSchemas` trait).
An unknown schema name must stay a miss, but schemas' `HasSchemas::getSchema()` throws where Filament's returns `null`, so the resolver ports the discovery guard of Filament's `cacheSchema()`: it returns `null` without calling `getSchema()` unless the candidate `{$name}()` / `{$name}Schema()` method exists and is schema-shaped, its first parameter typed `Schema` or parameterless with a `Schema` return type.
The shape check is a security gate: the context key is a client-writable `#[LiveArg]` and `getSchema()` invokes whatever method discovery finds, so a bare `method_exists` check would let a crafted context invoke any host method (`unmountAction`, a recursing `callMountedAction`, or a consumer's parameterless `save()`), all of which Filament no-ops; the guard misses exactly where Filament's `cacheSchema()` misses.
A crash inside a real schema-builder method still propagates, uncaught.
The guard is schemas' shared [`resolveSchemaByName()`](../schemas/interacts-with-schemas.md#resolveschemabyname-is-a-sylament-only-extraction-with-no-filament-source), which `getSchemaComponent()` calls too, so the two sites cannot drift.
The `$parentActions` parameter is outside this divergence: Filament accepts and ignores it on the schema branch, while the port's `resolveSchemaComponentAction(array $descriptor, array $parentActions)` reads it to tell a root frame from a deeper one, as the [deeper-frame gate](#resolution-stops-at-the-first-null-frame-and-a-deeper-frame-reaches-schema-context-only-through-the-cache) needs.
Reverses, the schema path adopting the exception class, if a frame ever needs a typed failure signal the null return cannot carry.

### A schema-less action is called with no arguments, not with a pair of nulls

Filament computes `$schema` once, before the try block, and passes `['form' => $schema, 'schema' => $schema]` into `Action::call()` on every branch (`InteractsWithActions::callMountedAction()`), so an action with no modal schema still binds both names, to `null`.
The port computes `$schema` inside the schema branch and passes `[]` on the other, since there is no schema to name.

That changes only which mechanism answers a closure asking for one.
`form` reaches no resolver here, so a `$form` parameter is filled from its own default or `null` when it is optional and raises the Invoker's named error otherwise, where Filament binds it to `null`.
`schema` is answered anyway, by `Action`'s own [name resolver](../../../packages/actions/src/Action.php), which returns `getSchemaContainer()`, the container the action was registered on, not the modal schema, so a `?Schema $schema` parameter still lands and a non-nullable one still takes a `TypeError` when that container is null, as under Filament's explicit `null`.
Reverses by passing the pair unconditionally once a caller wants `form` bound on the schema-less branch.

### `getMountedAction()` never guards its own read with a `catch`

Filament wraps three `getMountedAction()` call sites (`mountAction()`, `unmountActionsWithoutModals()`, `unmountAction()`) in `try { … } catch (ActionNotResolvableException)`, dead code there too, since its `cacheMountedActions()` already catches that exception and caches `[]`.
The port's `cacheMountedActions()` alone swallows it, caching an unresolvable stack as `[]`, so `getMountedAction()` returns `null` rather than throwing, and a `catch` around it in `unmountAction()` would be dead code PHPStan proves at level max.
The guard is absent, not forgotten: do not re-add it.
The rest of the method follows Filament's: the optional `$actionNestingIndex` defaults to the top of the stack, a warm positional `$cachedMountedActions` entry short-circuits, and a cold read resolves the prefix `array_slice($mountedActions, 0, $index + 1)` so a deeper frame still resolves through its parents.
The answer is the frame at the index asked for, or `null` when it did not resolve, as in Filament, where a miss at any depth makes `cacheMountedActions()` cache `[]`, all or nothing.
Here a [refused deeper frame](#resolution-stops-at-the-first-null-frame-and-a-deeper-frame-reaches-schema-context-only-through-the-cache) ends the cached prefix one frame short instead of emptying it, and the answer for the missed index is still `null`, because answering its parent would let `mountAction()` keep the refused frame as if its parent were the action it pushed.

### Only the per-name action cache is ported

Filament populates `$cachedActions` from three sources: `cacheAction()` (called by `resolveAction()` on every method-resolved action and by external registrars), `mergeCachedActions()` (bulk registration), and `cacheTraitActions()` (a `class_uses_recursive()` walk on Livewire boot by which sibling `*Actions`-suffixed traits register their actions).
The port ships `cacheAction()` and the `$cachedActions` property: `getAction()` consults the cache before calling the `{name}Action()` factory and caches an action it resolves under its own name (a mismatched one is [answered uncached](#getaction-answers-a-mismatched-action-uncached-where-filaments-answers-null)), so the trigger button and the confirm modal share one `Action` instance per name per request.
`mergeCachedActions()` and `cacheTraitActions()` have no Sylament consumer (no `*Actions` sibling traits exist), and `cacheTraitActions()` rides Livewire's boot hook, which has [no equivalent here](#there-is-no-boot-hook).
Both return with their first bulk consumer (e.g. a table-actions trait).

### There is no boot hook

Filament's `bootedInteractsWithActions()` restores `$originallyMountedActionIndex` from the stack on every Livewire boot, calls `cacheTraitActions()`, and, when the host is not `HasTable`, re-derives `$cachedMountedActions`, clearing `mountedActions` if none resolve.
Sylament's `HasActions` declares no boot method, since UX LiveComponent has no component boot lifecycle: the half that matters moves to a hydration hook ([the stale-stack self-heal](#the-stale-stack-self-heal-is-a-posthydrate-hook-not-a-boot-hook)), and `$originallyMountedActionIndex` is [not ported](#originallymountedactionindex-and-getoriginallymountedactionindex-are-not-ported).

### The stale-stack self-heal is a `#[PostHydrate]` hook, not a boot hook

Filament's boot check is needed here too: the `$mountedActions` LiveProp round-trips through the browser, so a stack that no longer resolves (a renamed action, a changed schema, a redeployed app) would otherwise render a broken modal chain.
The port hangs it on UX LiveComponent's `#[PostHydrate]`: `afterMountedActionsHydrated()` returns at once on an empty stack and otherwise resolves it once, clearing the stack when nothing resolves or an action of it is [unavailable](#an-unauthorized-action-is-refused-on-every-live-request), and that resolution warms `$cachedMountedActions` for the rest of the request.
Filament's `! $this instanceof HasTable` guard has no port: the self-heal runs for a table host too, where the [table branch](#the-table-branch-reaches-tables-through-a-guarded-soft-reference) re-resolves the stack against the table on the same hook.

### `$originallyMountedActionIndex` and `getOriginallyMountedActionIndex()` are not ported

Filament tracks which frame was mounted first so a `replaceMountedAction()` chain can tell "the action the user started" from "the action currently on top", and restores that index on boot.
Nothing in the port reads it: the cancel cascade addresses parents by name (`getParentActionToCancelTo()`) or by "all", never by a remembered index.
It returns with the first feature that needs to name the originating frame.

### The mounted-action stack is a server-controlled LiveProp, not a client-writable array

Filament's `$mountedActions` is a client-writable Livewire property whose integrity rides on a checksum round-tripped from the browser.
Sylament's `$mountedActions` is a `#[LiveProp]` with no `writable: true`: each frame's descriptor (`name`/`arguments`/`context`) is written only by `mountAction()`, `unmountAction()` and `replaceMountedAction()`, never by the client.
So the stack is no tampering surface and a confirm action carries no user-editable payload: the client can name an action only through `mountAction`'s `#[LiveArg]`, which the [reflection gates](#getaction-finds-an-action-by-its-method-and-mounts-it-only-under-its-own-name) and the [schema-context resolution gate](#resolution-stops-at-the-first-null-frame-and-a-deeper-frame-reaches-schema-context-only-through-the-cache) police.
The one deliberate exception is a form-in-modal's per-frame state, which a [sibling bag](#per-mount-form-state-lives-in-a-sibling-bag-not-in-the-stack-descriptor) keeps `writable: true` while the descriptor stack stays server-controlled.

### Per-mount form state lives in a sibling bag, not in the stack descriptor

Filament binds each mounted action's form at `mountedActions.{$i}.data`, a key inside the stack descriptor.
The port binds `mountedActionsData.{$i}` instead, because `Sylament\Schemas\State\PropertyAccessor` translates the dotted path into the Symfony property path `mountedActions[0][data][title]`, and `ReflectionExtractor::getReadInfo()` resolves that first segment through `getMountedActions()`, a getter returning resolved `Action` objects, so every read and write raises `NoSuchIndexException`.
The same getter-precedence rule forces [the `dehydrateWith:` bridge](#the-mountedactions-liveprop-dehydrates-through-a-bridge-method); Livewire has none, which is why Filament can nest the two.
The rejected alternative was `writable: true` on `$mountedActions` itself, which `LiveComponentHydrator::calculateWritablePaths()` would extend to `name`, `arguments` and `context`, so the client would write the stack the host then authorizes.

Consequences, all deliberate: the bag is the narrowest reversal of [that divergence](#the-mounted-action-stack-is-a-server-controlled-liveprop-not-a-client-writable-array), form state only; a frame's presence in the bag is never evidence of a mount, `$mountedActions` alone is; and the bag is kept in lockstep by hand: `mountAction()` seeds `[$i] = []` before the frame can render, `unmountAction()` drops every index the stack no longer has, and `replaceMountedAction()` and a [refused stack](#an-unauthorized-action-is-refused-on-every-live-request) clear it.
The lockstep is load-bearing: `live_controller.js`'s `getDeepData()` dereferences every `[data-model]` path segment unguarded after every render, so a field rendered at `mountedActionsData.0.title` with no index `0` in the props throws an uncaught `TypeError` that kills the component's live updates.
Because the bag is client-writable, both purges key off the index value against the server-controlled stack, never off the bag's own key order, which a client could scramble.
The bag is read through `getMountedActionData(?int)`, singular so it never collides with the property as `getMountedActions()` does; a plural `getMountedActionsData()` would reintroduce the trap this bag routes around.

### The error-bag reset is scoped to one frame, not a global reset

Filament calls Livewire's `resetErrorBag()`, which wipes the whole component's errors, before a modal opens in `mountAction()` and at the end of an `unmountAction()` that leaves frames standing.
The port calls [`clearSchemaValidation()`](../schemas/interacts-with-schemas.md#clearschemavalidation-is-scoped-where-filament-resets-the-whole-livewire-error-bag) with one key: `mountAction()` clears `mountedActionSchema{$i}` for the index it just pushed, and `forgetMountedActionSchema($i)` the frame it forgets, which puts the unmount-side clear on every path that drops a frame.

The difference shows in a nested stack: the frame's key is also what keeps it [sticky](../schemas/can-be-validated.md#sticky-re-validation-replaces-filaments-submit-only-model), since `$validatedSchemas` re-validates `mountedActionSchema{$i}` on every hydrate, so a modal's messages after a failed submit are recomputed, not remembered, until the key is cleared.
With a global reset, mounting a child action erases the parent modal's messages, so a user who submits an invalid parent form and opens a child from it returns to a form that silently forgot what was wrong.
Per-frame clearing keeps each frame's errors alive as long as the frame.

### The has-schema check is memoized separately, because the schema cache cannot hold null

`mountedActionHasSchema()` keeps its own memo beside the schema cache, `protected array $cachedMountedActionHasSchema = []`, keyed by nesting index.
The memo is required, not an optimization: [`isMountedActionModalOpen()`](modals.md#the-stack-is-choreographed-declaratively-not-by-client-events) runs the modal-open gate once per frame per render ([`Modals/index.html.twig`](../../../packages/actions/templates/components/Modals/index.html.twig)), passing `checkForSchemaUsing: $this->mountedActionHasSchema(...)`, so unmemoized a stack of _n_ frames costs O(_n_²) schema constructions per render.

The schema cache cannot hold the negative answer, which most needs caching: `cacheSchema(string $name, ?Schema $schema)` treats `null` as unset ([`HasSchemas`](../schemas/has-schemas.md#cacheschema-has-no-discovery-arm-and-requires-its-second-argument), mirroring Filament's `InteractsWithSchemas::cacheSchema()`) and `$cachedSchemas` is typed `array<string, Schema>`, so without a memo a schema-less action would rebuild and re-probe on every call.
A boolean sidecar is the smallest fix.

Its cost is one rule: `unmountAction()` and `replaceMountedAction()` each forget `mountedActionSchema{$i}` and `$cachedMountedActionHasSchema[$i]` together.
If the two caches drift, a replaced frame reports the previous frame's answer: a modal that opens empty, or one that never opens.

Filament has no such memo: Livewire's `$cachedSchemas` has the same null-is-absent shape, but Filament, whose stack is choreographed client-side, calls `mountedActionHasSchema()` once per modal render, so the memo follows from computing open state on the server.

### The mounted-action schema re-cache runs above `callAfterSchemaStateUpdated()`, by explicit `#[PostHydrate]` priorities

A mounted-action schema is cache-only: no `getHydratedSchemaNames()` name can rebuild it, and `HasSchemas::$cachedSchemas` is a plain protected property, not a `#[LiveProp]`, so it arrives empty on every request.
Two hooks therefore run in a fixed order, which each states in its attribute:

| Hook | Attribute | Job |
| --- | --- | --- |
| `HasActions::afterMountedActionsHydrated()` | `#[PostHydrate(priority: 10)]` | Resolves the hydrated stack, which is what puts every frame's schema back under `mountedActionSchema{$i}` (via `resolveActions()`) |
| [`HasSchemas::callAfterSchemaStateUpdated()`](../schemas/has-schemas.md) | `#[PostHydrate(priority: -10)]` | Walks `getCachedSchemas()` and fires `afterStateUpdated` on every component whose state changed |

Higher priority runs earlier (`vendor/symfony/ux-live-component/src/Attribute/PostHydrate.php` documents `$priority` as "higher called earlier").

The order fails silently: on a request that is no `mountAction()` call, such as a field update inside an open modal, nothing else restores the mounted-action schema before the state-hook walk, so reversed, `callAfterSchemaStateUpdated()` skips every field of the open modal, and `live()` and `afterStateUpdated()` never fire there.
Both hooks state a number although only their relative order matters, because equal priorities would sort by reverse declaration order, an artifact of the host's trait composition, not a contract.
Filament needs none of this: Livewire re-runs Filament's `resolveActions()` schema caching in its own lifecycle, so the order is implicit.

### `Set` and `Get` are unavailable to an action inside a mounted-action schema

An `Action` declared as a direct child of a mounted-action schema cannot inject `$set` / `$get` (or `$schemaSet` / `$schemaGet`).
[`BelongsToSchemaComponent::getSchemaComponent()`](../../../packages/actions/src/Concerns/BelongsToSchemaComponent.php) resolves `$this->schemaComponent ?? $this->getSchemaContainer()?->getParentComponent() ?? $this->getGroup()?->getSchemaComponent()`.
A mounted-action schema is a root schema (`getMountedActionSchema()` builds it from `makeSchema()`, so it has no parent component), and an action declared inside it belongs to no group and is bound to no component, so all three arms are `null`.
`Action`'s `get` / `set` arms in `resolveDefaultClosureDependencyForEvaluationByName()` reach the component through `getSchemaComponentOrFail()`, which throws a `LogicException` naming the class ([why](action.md#get-and-set-throw-on-an-action-with-no-schema-component-where-filament-fatals)).

Filament fails on the same case: its `BelongsToSchemaComponent::getSchemaComponent()` is the port's resolution chain verbatim, and its `Action::resolveDefaultClosureDependencyForEvaluationByName()` calls `->makeGetUtility()` / `->makeSetUtility()` on it unguarded, a fatal on `null`.
The same action works in a top-level host schema, whose container has a parent component (a `Section`, say) for the second arm to find, so the limitation is specific to root schemas, of which users meet only the mounted-action schema.

Such an action can still inject `$liveComponent`, `$arguments`, `$record` and `$data`, and reach the form state through those.
A fix is upstream-shaped (bind the mounted-action schema to a component, or make the arms null-safe on both sides), so the port keeps Filament's reach.

### The `$mountedActions` LiveProp dehydrates through a bridge method

Without `#[LiveProp(dehydrateWith: 'dehydrateMountedActions')]`, the `getMountedActions()` getter silently breaks dehydration.
Symfony's `PropertyAccessor` tries a same-named getter before the property (`ReflectionExtractor::getReadInfo()` checks the `get`/`is`/`has`/`can` prefixes first), and [`LiveComponentHydrator::dehydrate()`](../../../vendor/symfony/ux-live-component/src/LiveComponentHydrator.php) reads every `#[LiveProp]` through it, so `$mountedActions` would dehydrate as the resolved `Action` objects `getMountedActions()` returns rather than the wire-safe descriptor array.
`dehydrateWith:` names a method returning the raw property, the remedy the vendor's exception message gives.

Filament has the same property and getter pair, but Livewire has no getter-precedence convention, so they never collide and need no bridge.
Do not delete the attribute when the pair looks redundant.
`getMountedActions()` runs on every dehydrate and its result is discarded (cheap, since the cache is usually warm), and this prop must never gain `writable: true` while the getter exists, because hydration would meet the same ambiguity in reverse.
The same collision exists benignly on [`$actionsHostId`](modals.md#the-host-id-is-a-round-tripped-liveprop-not-a-framework-component-id).

### `getAction()` answers a mismatched action uncached, where Filament's answers null

When a method's action has another name than the one asked for (`disguisedAction()` returning `Action::make('remove')`), Filament's lookup answers `null`, and its `__get()` renders such an action for a view without caching it, so it is never found or mounted by the method's name.
The port's `getAction()` answers the action itself, bound to the host with `liveComponent($this)` and never cached, because `sy_render_action()` reaches the action through it, so a never-mounted link still renders as Filament's does, while `sy_render_action()` refuses a button unless the host also answers an action under the made name, since its click would mount nothing ([the extension's entry](actions-bundle.md#the-bundle-registers-a-sy_render_action-twig-extension-which-filament-has-no-counterpart-for)).
A mount by the method's name still unmounts, through [`resolveAction()`'s root arm](#getaction-finds-an-action-by-its-method-and-mounts-it-only-under-its-own-name).
Uncached, it is not found by a later `getAction()` under its own name either, and each `getAction()` by the method's name runs the factory again.

### Resolution stops at the first null frame, and a deeper frame reaches schema context only through the cache

Filament's `resolveActions()` returns `[]` when a frame resolves to nothing; the port `break`s and keeps the frames resolved below it.
Only Filament's root lookup answers `null` (a name no method answers, or a method whose action has another name), while its nested, schema-context and table lookups throw, so its `null` frame is always the first and nothing has resolved below it.
The port's `resolveAction()` answers `null` in the same two cases, and the port meets that `null` deeper too, because its [schema-context resolver returns `null`](#schema-context-resolution-returns-null-instead-of-throwing) where Filament's throws.
Continuing past a null frame would hand the next frame an empty parent chain, which means "resolve against the host", so a client-named child frame could re-root itself as a top-level host action.
A stack with a hole is never valid, so both stop, and the kept prefix, always a prefix of the stack given, answers as Filament's `[]` does in every case Filament can reach, where it is empty.

The schema-context branch is not gated on frame position alone: the loop takes it for any frame carrying the key, and `resolveSchemaComponentAction()` owns the policy beside the cache lookup it depends on: `if (($parentActions !== []) && (! $isCachedSchema)) { return null; }`.
A deeper frame is admitted only when the container it names is already in the schema cache, so one naming a method-discovered schema is refused.
Filament branches on the context key alone, since its `Action::getContext()` never emits `schemaComponent` for a child frame (the port's `getContext()` has [the same early return](action.md#getcontext-drops-the-record-model-gate)), but `context` is a client-supplied `#[LiveArg]`, so a hand-built descriptor could carry both a `schemaComponent` key and a nesting position, which the gate answers.

The loop puts that entry in the cache in time: the port registers each frame's schema inside the walk, at Filament's position, because the next frame may be one of that schema's actions, and a descriptor carrying `context['schemaComponent'] = 'mountedActionSchema0'` resolves by reading the entry the previous iteration wrote.
A host that is not an `InteractsWithSchemas` skips the registration rather than throwing: a schema-bearing action can never have been mounted on such a host, because [`mountAction()`](#mountaction-lacks-three-of-filaments-arms) throws first.

The cache concession does not weaken the gate, because only `getMountedActionSchema()` registers a cache-only schema, always under a server-minted `mountedActionSchema{$i}`: a client can name one but never create one, and nothing method-discovered enters that branch.
So a nested frame can never re-root itself against a host-declared schema, while the gate admits what a position-only gate would refuse: an `Action` declared inside a mounted-action schema, whose container has no declaring method and which always sits at frame 1 or deeper.
Filament reaches that same case through `getCachedSchema()` in its `resolveSchemaComponentAction()`, which finds the schema `resolveActions()` cached for the frame below.
Together with the `break` above, this is the whole guarantee that a deeper frame cannot resolve against the host.

### No resolved action is `boot()`ed

Filament calls `$resolvedAction->boot()` on every frame in `resolveActions()`, part of its `CanBeBooted` concern (a per-instance `booted` flag and a queue of boot callbacks).
Neither the concern nor any component boot lifecycle exists in Sylament, so the call has no target; it returns with `CanBeBooted`, in the same loop position.

### `resolveActions()` takes no `$isMounting` flag

Filament's `resolveActions(array $actions, bool $isMounting = true)` gates only the per-frame `cacheSchema("mountedActionSchema{$i}", …)` registration on that parameter.
The port drops it: `resolveActions()` has one caller, `cacheMountedActions()`, which only passes a prefix of `$mountedActions`, so there is no non-mounting path to gate.
It returns only if a second, non-mounting caller ever appears.

### The table branch reaches tables through a guarded soft reference

`resolveActions()` imports tables' [`InteractsWithTable`](../../../packages/tables/src/Contracts/InteractsWithTable.php) and dispatches on `$this->getActionsTableHostOrNull() !== null && filled($descriptor['context']['table'] ?? null)`, yet `sylament/actions` only suggests `sylament/tables`, never requires it.
The guard is Filament's (`$this instanceof HasTable`, and `filament/actions` does not require `filament/tables` either); the `suggest` entry is ours, since Filament declares the optional link nowhere.
Two things make the soft reference safe: tables' classes are named only in an `instanceof`, a `::class` constant, a return type and the parameter type of a closure only a table host calls, none of which loads the class (an `instanceof` against a missing interface is `false`, not an error, and PHP checks a return or parameter type without autoloading); and the host check comes first in the `elseif`, so a host without the contract falls through to generic resolution even when a client hands it a `table` context.

Every site of `HasActions` that touches the table reaches the host through a private pair typed `InteractsWithTable`, `getActionsTableHost()`, which throws the [`LogicException`](#a-table-context-on-a-non-table-host-is-a-wiring-bug-not-a-miss), and `getActionsTableHostOrNull()`, which answers null, and calls the table methods on that value, never on `$this` after an inline `$this instanceof InteractsWithTable`.
The pair lets a final host that holds no table analyze clean at level max, for the reason [the schema guard](#a-schema-bearing-action-on-a-host-without-schemas-throws) gives.

It is a pattern [`docs/internals/dependencies.md`](../../internals/dependencies.md#the-guarded-optionals-and-their-pins) names, whose cost is that composer checks nothing: rename or move the contract and the branch silently dead-ends.
The table-host cases catch that: a row action mounting through the table and binding the row's record fails loudly once the guard stops matching, and a table context on a non-table host pins the fall-through to generic resolution.
The same file's `src`-mirror position is deliberately relaxed for the same reason: the branch lives in actions, but only a tables host can exercise it.

### A table context on a non-table host is a wiring bug, not a miss

Filament's `resolveTableAction()` opens by throwing `ActionNotResolvableException` when the host is not a `HasTable`, the swallowable exception its mount pipeline catches, so the frame silently unmounts.
The port throws a `LogicException` naming the contract to implement instead, as [`resolveSchemaComponentAction()`](#schema-context-resolution-returns-null-instead-of-throwing) does for a host missing `InteractsWithSchemas`.
The case is unreachable through the dispatch, which takes the branch only for an `InteractsWithTable` host, so the throw guards a direct call, and `getActionsTableHost()`, which throws it, returns the host typed for the `getTable()` / `getTableRecord()` calls that follow.

### A record or column action resolved without a record key mounts nothing

Filament's `resolveActions()` refuses a table record or column action that holds no record once resolved, and only while it resolves the mounted stack (`InteractsWithActions::resolveActions()`).
The port's `resolveTableAction()` throws `ActionNotResolvableException` ("Action [%s] is a record action of the table; name its record.") at every resolution, when the frame names no record and the resolved action is one of the table's `getFlatRecordActions()` or some column's action, compared by identity.
A forged descriptor such as `{name: delete, context: {table: true}}` therefore mounts nothing and runs no closure: `cacheMountedActions()` swallows the exception, as it does for a stale key.
A header or toolbar action needs no record and is not in that list, so it still resolves under a name it shares with a record action, as long as it is the action the table's one name-keyed map holds (the one registered after the row action, as `SharedNameProductTable` does); a shared name answers one action only.
The bulk variants keep their single action's default name (`delete`, `detach`, `dissociate`), so `TestAction::make(DeleteBulkAction::class)->table()` without `bulk()` addresses the row action; the tester fails on its visibility or mount assertion where it would have thrown the `TypeError`.

### A schema-bearing action on a host without schemas throws

Filament's `getMountedActionSchema()` calls `hasCachedSchema()` and `makeSchema()` unconditionally, so a host that does not also compose schemas' `InteractsWithSchemas` fails on an undefined method.
Here `getMountedActionSchema()` on a host that is not an `InteractsWithSchemas` probes the action against a detached `Schema::make()`: a schema-bearing action throws a `LogicException` naming the missing contract and trait, and a schema-less action mounts normally.

Every site of `HasActions` that touches schemas reaches the host through the private `getActionsSchemaHostOrNull()`, which answers `$this` typed as `InteractsWithSchemas` or null, and calls the schema methods on that value, never on `$this` after an inline `$this instanceof InteractsWithSchemas`.
PHPStan analyzes a trait in the context of every class that uses it, and on a final host that lacks the contract the inline test is a constant, so it reads the rest of the method as `mixed` and reports every call after it.

### The deprecated `mountedActionHasForm()` and `getMountedActionForm()` aliases are not ported

Filament marks both `@deprecated`, pointing to `mountedActionHasSchema()` and `getMountedActionSchema()`.
The port ships only those replacements, as it ships no deprecated surface.
