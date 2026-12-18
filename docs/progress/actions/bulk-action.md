---
description: The preset that runs an action over a table's selected records, and the three selected-records concerns it turns on.
ports:
  - vendor/filament/actions/src/BulkAction.php
  - vendor/filament/actions/src/Concerns/InteractsWithSelectedRecords.php
  - vendor/filament/actions/src/Concerns/CanFetchSelectedRecords.php
  - vendor/filament/actions/src/Concerns/CanDeselectRecordsAfterCompletion.php
owns:
  - packages/actions/src/BulkAction.php
  - packages/actions/src/Concerns/CanDeselectRecordsAfterCompletion.php
  - packages/actions/src/Concerns/CanFetchSelectedRecords.php
  - packages/actions/src/Concerns/InteractsWithSelectedRecords.php
---
# BulkAction (actions)

[`Sylament\Actions\BulkAction`](../../../packages/actions/src/BulkAction.php) is a preset that is also a type: `setUp()` calls `bulk()` and `accessSelectedRecords()`, and `getExtraAttributes()` adds [the bulk-only marker](#bulk-only-visibility-is-a-data-marker-the-table-controller-flips-not-an-alpine-expression), as Filament's override does, so `Action::make('x')->bulk()->accessSelectedRecords()` mounts and reads the same way but renders no such marker.
A table files an action in its bulk map [by class (`instanceof BulkAction`)](../tables/has-actions.md#the-bulk-split-is-by-class-and-eviction-is-by-identity), so the plain one lands in the record map, is reached through the resolver's fall-through and turns no selection checkboxes on.
A table also [refuses a `BulkAction` made `bulk(false)`](../tables/has-actions.md#cacheaction-refuses-a-bulkaction-made-bulkfalse), because it would render a trigger that mounts nothing.
Every capability it presets lives on [`Action`](action.md) through the three concerns this file documents, because a plain `Action` may want any of them, and because the two flags are orthogonal: `bulk()` decides the **mount context** (the registry the host looks up first; which registry files the action is [decided by class](../tables/has-actions.md#the-bulk-split-is-by-class-and-eviction-is-by-identity)), and `accessSelectedRecords()` decides **data access** (whether the record readers throw).
[`BulkActionGroup`](../../../packages/actions/src/BulkActionGroup.php) is documented in [`action-group.md`](action-group.md).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`setUp()` — `bulk()` + `accessSelectedRecords()`](../../../packages/actions/src/BulkAction.php) | [`BulkAction.php`](../../../vendor/filament/actions/src/BulkAction.php) | done | — | — |
| [`getExtraAttributes()` — the bulk-only marker](../../../packages/actions/src/BulkAction.php) | [`BulkAction.php`](../../../vendor/filament/actions/src/BulkAction.php) (`x-cloak` + `x-show`) | done | — | [diverges](#bulk-only-visibility-is-a-data-marker-the-table-controller-flips-not-an-alpine-expression) |
| [`accessSelectedRecords()` / `canAccessSelectedRecords()` / `hasCanAccessSelectedRecords()`](../../../packages/actions/src/Concerns/InteractsWithSelectedRecords.php) | [`Concerns/InteractsWithSelectedRecords.php`](../../../vendor/filament/actions/src/Concerns/InteractsWithSelectedRecords.php) | done | — | — |
| [The report methods and `getTotalSelectedRecordsCount()`](../../../packages/actions/src/Concerns/InteractsWithSelectedRecords.php) | [`Concerns/InteractsWithSelectedRecords.php`](../../../vendor/filament/actions/src/Concerns/InteractsWithSelectedRecords.php) | done | — | [semantics](#a-keyed-failure-is-listed-by-its-message-and-a-key-with-none-is-counted-and-not-shown) · [diverges](#a-report-counts-the-selection-by-its-keys-when-the-body-never-read-it) |
| [`fetchSelectedRecords()` / `shouldFetchSelectedRecords()`](../../../packages/actions/src/Concerns/CanFetchSelectedRecords.php) | [`Concerns/CanFetchSelectedRecords.php`](../../../vendor/filament/actions/src/Concerns/CanFetchSelectedRecords.php) | done | — | [semantics](#under-fetchselectedrecordsfalse-a-body-receives-record-keys-not-column-values) |
| `chunkSelectedRecords()` / `getSelectedRecordsChunkSize()` | [`Concerns/CanFetchSelectedRecords.php`](../../../vendor/filament/actions/src/Concerns/CanFetchSelectedRecords.php) | skipped | — | [diverges](#chunking-is-not-ported) |
| [`deselectRecordsAfterCompletion()` / `shouldDeselectRecordsAfterCompletion()`](../../../packages/actions/src/Concerns/CanDeselectRecordsAfterCompletion.php) | [`Concerns/CanDeselectRecordsAfterCompletion.php`](../../../vendor/filament/actions/src/Concerns/CanDeselectRecordsAfterCompletion.php) | done | — | [semantics](#the-post-call-deselect-reaches-its-host-through-the-nullable-accessor) |
| [`getSelectedRecords()` / `getSelectedRecordsQuery()`](../../../packages/actions/src/Concerns/InteractsWithSelectedRecords.php) + their closure-injection arms | [`Concerns/InteractsWithSelectedRecords.php`](../../../vendor/filament/actions/src/Concerns/InteractsWithSelectedRecords.php) | done | — | [semantics](#the-two-record-readers-share-one-gate-and-one-message) · [semantics](#recordsquery-is-always-the-non-fetching-query-so-it-honors-the-selectable-check) · [diverges](action.md#the-selected-record-injections-are-gated-on-the-access-flag) |
| [`getIndividuallyAuthorizedSelectedRecords()` + the grouped denial buckets](../../../packages/actions/src/Concerns/InteractsWithSelectedRecords.php) | [`Concerns/InteractsWithSelectedRecords.php`](../../../vendor/filament/actions/src/Concerns/InteractsWithSelectedRecords.php) | done | — | [semantics](#per-record-authorization-leaves-a-denied-record-out-of-records) · [diverges](#a-denial-with-no-message-to-show-is-counted-with-those-that-carry-none) · [diverges](#per-record-authorization-refuses-record-keys-and-array-rows) |
| [`getBulkProcessingFailureMessages()` + the keyed `bulkProcessingFailureMessages` buckets](../../../packages/actions/src/Concerns/InteractsWithSelectedRecords.php) | [`Concerns/InteractsWithSelectedRecords.php`](../../../vendor/filament/actions/src/Concerns/InteractsWithSelectedRecords.php) | done | — | [semantics](#a-keyed-failure-is-listed-by-its-message-and-a-key-with-none-is-counted-and-not-shown) |

## Semantics

### Per-record authorization leaves a denied record out of `$records`

Under `authorizeIndividualRecords()`, `getIndividuallyAuthorizedSelectedRecords()` reads the selection and asks [`getIndividualRecordAuthorizationResponse()`](can-be-authorized.md#a-record-is-asked-by-its-ability-its-closure-or-its-hosts-resolver) about each record, as Filament's does; without it, it answers `getSelectedRecords()`.
The `records` and `selectedRecords` injections resolve it, behind the [access-flag gate](action.md#the-selected-record-injections-are-gated-on-the-access-flag), so a body receives only the records the user may act on, and each denied record lowers the successful count, so a denial makes the run a failure.
The denials of one `DenyResponse` key are grouped under that response's message, evaluated with the key's count and the selection's total ([semantics](can-be-authorized.md#a-denials-message-closure-is-evaluated-with-the-counts)), in the order each key first denied, and every other denial is counted without a message; the failure body lists each key's message, then the others' count through [`missingBulkAuthorizationFailureNotificationMessage()`](can-notify.md#a-reported-failure-message-is-escaped-in-a-paragraph-of-its-own).
Each read starts the buckets afresh, so a body that names `$records` twice is counted once.
`recordsQuery` and `selectedRecordsQuery` stay unfiltered, as in Filament, so a body that writes through the query reaches a record the user may not act on.
Pinned through live calls of a signed-in user: denials under two keys and without a message, listed with their counts while the body receives the granted records alone, and a body that reads both the records and their query.

### The two record readers share one gate and one message

Filament writes the `accessSelectedRecords()` gate twice, once in `getSelectedRecords()` and once in `getSelectedRecordsQuery()`, with two messages differing only in *"the selected records"* versus *"the selected records query"*.
The port resolves the host through one private `getSelectedRecordsHost()` that both readers call, so both raise the `getSelectedRecords()` wording:

> The action [archive] is attempting to access the selected records from the table, but it is not using [accessSelectedRecords()], so they are not available.

The same helper carries a check Filament has no room for.
Filament's `getLivewire()` returns `?object`, and its `HasTable` methods are called on it without narrowing; ours is typed `InteractsWithActions`, and the two selection members live on tables' [`InteractsWithTable`](../tables/has-table.md), which `sylament/actions` only `suggest`s.
So the helper narrows with an `instanceof` and throws a second `LogicException` naming that contract when the host is not a table host, the same [guarded soft reference](has-actions.md#the-table-branch-reaches-tables-through-a-guarded-soft-reference) `resolveTableAction()` uses.
An action with no live component at all reaches neither message: `getLiveComponent()` throws its own `RuntimeException` first, where Filament's `getLivewire()` answers `null` and the call on it fails with an `Error`.

### Under `fetchSelectedRecords(false)` a body receives record keys, not column values

The key pluck mints each row's key through [`RecordKey`](../schemas/record-key.md), so an identifier whose column form is not its printed form, such as a `uuid` stored `BINARY(16)` on MySQL or SQLite, arrives as the printed string rather than the bytes a raw pluck returns.
A body that writes by key therefore decodes each key through the key contract and never binds one raw.
The three shipped bodies do: [`DeleteBulkAction`](delete-action.md#the-by-key-arm-is-a-dql-delete-over-the-plucked-keys) and [`DissociateBulkAction`](dissociate-action.md#the-by-key-arm-is-a-dql-update-and-a-dbal-one-where-the-foreign-key-spans-several-columns) through `IdentifierConstraint`, and [`DetachBulkAction`](detach-action.md#the-no-fetch-arm-detaches-through-references-not-a-join-table-delete) through the reader's `getReference()`.

### `$recordsQuery` is always the non-fetching query, so it honors the selectable check

`getSelectedRecordsQuery()` asks the host for `getSelectedTableRecordsQuery(shouldFetchSelectedRecords: false)` whatever `fetchSelectedRecords()` says, as Filament's does.
The non-fetching arm is the one that runs `constrainQueryToSelectableTableRecords()`, so the query is bound to the keys the table's `checkIfRecordIsSelectableUsing()` accepts, for a client that forges a key and for an honest select-all while tracking deselected records alike.
Passing the action's own fetch flag would give a default-fetch action a query that leaves that check out, so a DQL write through `$recordsQuery` would reach a row the table refuses while `$records` did not.
The query is not eager-loaded on either arm, since eager loading belongs to the fetching read.
When the table checks selectability, handing the query out hydrates the selected records once to ask the callback, and the query is bound to the keys that passed.

### The post-call deselect reaches its host through the nullable accessor

`call()`'s `finally` is Filament's, minus the second branch, because the port's [`CanBeHidden`](action.md#canbehidden-omits-group-and-table-cache-integration) has no visibility cache to clear, and plus a narrowing:

```php
if ($this->shouldDeselectRecordsAfterCompletion() && ($host = $this->getLiveComponentOrNull()) instanceof InteractsWithTable) {
    $host->deselectAllTableRecords();
}
```

Filament reaches `getLivewire()->deselectAllTableRecords()` unguarded, which is safe there only because the flag is set by bulk actions that always have a Livewire host.
Here the throwing accessor would fatal any detached action carrying the flag, such as a unit test's `deselectRecordsAfterCompletion()` action or one built with `new`, so the read goes through [`getLiveComponentOrNull()`](action.md#the-live-component-chain-narrows-inline-instead-of-through-a-second-getter), and the `instanceof` is a real narrowing of `?InteractsWithActions` rather than a dead check.
The deselect is in a `finally`, so it also runs when the body throws or halts: a selection is cleared because the action *ran*, not because it succeeded.

### A keyed failure is listed by its message, and a key with none is counted and not shown

`reportBulkProcessingFailure($key, $message)` and `reportCompleteBulkProcessingFailure($key, $message)` bucket the failures of one key, so [`getBulkProcessingFailureMessages()`](../../../packages/actions/src/Concerns/InteractsWithSelectedRecords.php) lists a key once, its message evaluated with that bucket's `count`, `failureCount`, `isAll`, `total` and `totalCount`, rendered and translated.
A later report under the same key replaces the message; `reportBulkProcessingFailure()` adds one to the key's count and `reportCompleteBulkProcessingFailure()` sets it to the whole selection, as Filament's do.
A key whose message is blank counts toward the failure and shows nothing, as in Filament.
A report without a key is counted apart, and `reportBulkProcessingSuccessfulRecordsCount()` counts the records it leaves out of the success as failures without a message; the [failure body](can-notify.md#a-reported-failure-message-is-escaped-in-a-paragraph-of-its-own) shows them only through `missingBulkProcessingFailureNotificationMessage()`.

## Divergences

### Bulk-only visibility is a data marker the table controller flips, not an Alpine expression

Filament hides a bulk trigger while nothing is selected with two Alpine attributes on the trigger, `x-cloak` plus `x-show="getSelectedRecordsCount()"`, evaluated against the `filamentTable` Alpine component.
There is no Alpine here and no client-authoritative selection count to evaluate against, so the port stamps a **marker** instead: `getExtraAttributes()` returns `['data-sy-table-bulk-only' => true, ...parent::getExtraAttributes()]`, and `BulkActionGroup::getExtraDropdownAttributes()` stamps the same marker on the **group's dropdown root** rather than on its trigger.
The attribute bag renders the marker as `data-sy-table-bulk-only="true"`, but the template and the controller both match on the attribute's *presence*, so the rendered value is incidental.
The server renders `hidden` on every marked element while the table reports no selection, and the `sylament--tables--table` Stimulus controller flips `hidden` as the count changes, so the marker is the contract between the two halves, and the initial paint is correct without waiting for JavaScript, which is what `x-cloak` exists to paper over.

Two shapes are kept from Filament and one is not.
Kept: the parent spread comes **last**, so a caller's own `extraAttributes(['data-sy-table-bulk-only' => …])` wins; and the override hooks are the same two Filament uses, so the delete, detach and dissociate bulk actions that subclass this base inherit them unchanged.
Not kept: Filament's `getExtraDropdownAttributes()` spreads `parent::getExtraAttributes()`, the *trigger* bag, inside the *dropdown* accessor, which reads as a copy-paste slip and would silently drop a caller's `extraDropdownAttributes()`; the port spreads `parent::getExtraDropdownAttributes()`.

### A report counts the selection by its keys when the body never read it

Filament mints `totalSelectedRecordsCount` and `successfulSelectedRecordsCount` only in `getSelectedRecords()`, so a body that reads the selection through `getSelectedRecordsQuery()`, or not at all, and then reports gets a notification such as `-1 of 0`.
The port counts the selection once, from the table host's keys (`getSelectedTableRecords(false)`, so no entity is hydrated unless the table checks selectability, which hydrates each selected record to ask `isRecordSelectable()`), and `getSelectedRecords()` marks the count as made.
The count is taken when the action hands out `getSelectedRecordsQuery()`, or at the first report or `getTotalSelectedRecordsCount()` call, whichever comes first.
So a body that writes through `$recordsQuery` and then reports counts the selection as it was before the write.
That costs one key query for each body that reads the query, and under a selectability callback the selected records as well.
The host keeps those keys apart from the records it hands to a fetching read, so counting never changes what `$records` receives.
Only an action that [accesses the selection](#the-two-record-readers-share-one-gate-and-one-message) counts: an ordinary action that reports a successful count reports against zero, as [can-notify.md](can-notify.md#the-warning-arm-also-needs-the-selected-records-access-flag) describes.
A report from an action that accesses the selection also needs a table host, as the two readers do, and throws their `LogicException` on a host that is not one.

### A denial with no message to show is counted with those that carry none

Filament groups a denial by its `DenyResponse` key, else by the message of a Laravel `Response`, and a key whose message answers nothing reaches the body's paragraph closure, typed `string`, as `null`, a `TypeError`.
A Symfony voter's denial carries no message a user reads ([diverges](can-be-authorized.md#a-voters-denial-carries-no-message-a-user-reads)), so the port groups by key alone and counts every other denial without a message.
A key whose message answers nothing is counted there too, so `missingBulkAuthorizationFailureNotificationMessage()` still tells the user about those records.
Pinned through a live call whose body lists a key with a message once and counts a plain denial and a key whose message answers nothing in the missing message.

### Per-record authorization refuses record keys and array rows

Under `fetchSelectedRecords(false)` the body receives record keys, and a `records()` table's rows may be arrays, while a voter or a resolver decides on a record; Filament hands either to its resolver, whose `Model` parameter refuses it with a `TypeError`.
The port throws a `LogicException` naming the action: for record keys before it reads the selection, naming the two calls to drop, and for an array row when it meets one.
Pinned through live calls of a signed-in user: a by-key action and an array row of a `records()` table each throw, and neither body runs.

### Chunking is not ported

`chunkSelectedRecords()` and `getSelectedRecordsChunkSize()` are dropped, so `CanFetchSelectedRecords` ships as the fetch flag alone.
That is the **fetching** arm's chunking: a by-key arm, the delete's and the dissociate's, chunks its own key list by [the chunk rule](../schemas/record-key-contract.md#the-chunk-rule) rather than by a user-set size, because DQL parse time is superlinear in bound-key count and a platform caps the parameters one statement binds.
The two are unrelated mechanisms wearing one word, and only the fetching one is unported, for two reasons.
**No shipped Filament action calls `chunkSelectedRecords()`**: a grep over `vendor/filament/actions/src` returns only its definition, so the port would be API surface with no consumer on either side.
And the shape it produces is Laravel's: a `LazyCollection` whose count cannot be taken without consuming it, which is why Filament's `getSelectedRecords()` pays a second `COUNT` query for the lazy branch.
Doctrine's equivalent (`toIterable()`, or paginated batches) has different detachment and identity-map semantics, so the port would be inventing rather than translating.
A bulk action over a very large selection would reverse this; the entry point is a `chunk` argument threaded through the table host's `getSelectedTableRecords()`.
