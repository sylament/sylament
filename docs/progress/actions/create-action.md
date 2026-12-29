---
description: The prebuilt create action, a link to a create page or a modal that maps a form onto a new record and persists it through Doctrine.
ports:
  - vendor/filament/actions/src/CreateAction.php
  - vendor/filament/actions/src/Concerns/CanCustomizeProcess.php
  - vendor/filament/actions/resources/lang/en/create.php
owns:
  - packages/actions/src/Concerns/CanCustomizeProcess.php
  - packages/actions/src/Concerns/RefusesUnmappedData.php
  - packages/actions/src/CreateAction.php
---
# CreateAction (actions)

[`Sylament\Actions\CreateAction`](../../../packages/actions/src/CreateAction.php) is the prebuilt "new record" action a resource's list page puts in its header.
It works both of Filament's ways off one class.
With a create page to link to it renders as a link; without one it opens a modal, fills a form from whatever [`HasSchema::getSchema()`](has-schema.md#the-host-resolver-answers-only-when-the-action-declares-nothing) resolves, maps the validated state onto a new record of the action's class, persists it through Doctrine and reports `success()`.

Both arms are pinned end to end, the relationship arm on a relation table and on hosts that name a relationship.
The tests that pin each rule are named in its entry below.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`getDefaultName()`](../../../packages/actions/src/CreateAction.php) (`'create'`) | [`CreateAction.php`](../../../vendor/filament/actions/src/CreateAction.php) | done | — | — |
| [`setUp()` label + success-notification title](../../../packages/actions/src/CreateAction.php) | [`CreateAction.php`](../../../vendor/filament/actions/src/CreateAction.php) | done | — | [diverges](#the-texts-are-catalogue-messages-under-filaments-keys) |
| [`CanCustomizeProcess`](../../../packages/actions/src/Concerns/CanCustomizeProcess.php) (`using()` / `process()`) | [`Concerns/CanCustomizeProcess.php`](../../../vendor/filament/actions/src/Concerns/CanCustomizeProcess.php) | done | — | — |
| [URL mode](../../../packages/actions/src/Concerns/CanOpenUrl.php) (the host-hook fallthrough) | [`Concerns/CanOpenUrl.php`](../../../vendor/filament/actions/src/Concerns/CanOpenUrl.php) `getUrl()` | done | — | [semantics](#a-page-beats-a-modal-for-every-record-action) · [can-open-url.md](can-open-url.md#geturl-falls-back-to-the-hosts-default-url-through-the-nullable-accessor) |
| [Modal mode](../../../packages/actions/src/CreateAction.php) (the `action()` body that persists a new record) | [`CreateAction.php`](../../../vendor/filament/actions/src/CreateAction.php) | done | — | [diverges](#the-modal-arm-persists-through-the-schemas-record-class) · [diverges](#a-key-mutatedatausing-adds-that-no-component-maps-is-refused-by-name) · [semantics](#a-key-the-modal-leaves-blank-is-refused-by-name-after-persist) · [semantics](#the-record-check-reads-the-containers-reader-rebound-the-relationship-arm-keeps-the-actions-own) · [action.md](action.md#a-closure-an-action-stores-on-itself-takes-the-action-as-a-parameter-so-a-clone-runs-on-itself) |
| [`RefusesUnmappedData`](../../../packages/actions/src/Concerns/RefusesUnmappedData.php) (`@internal`, shared with edit and replicate) | — | done | — | [diverges](#a-key-mutatedatausing-adds-that-no-component-maps-is-refused-by-name) |
| [`modalHeading()` / `modalSubmitActionLabel()`](../../../packages/actions/src/CreateAction.php) | [`CreateAction.php`](../../../vendor/filament/actions/src/CreateAction.php) | done | — | [diverges](#the-texts-are-catalogue-messages-under-filaments-keys) |
| [`groupedIcon()`, aliased and defaulting to `heroicons:plus-20-solid`](../../../packages/actions/src/CreateAction.php) | [`CreateAction.php`](../../../vendor/filament/actions/src/CreateAction.php) | done | — | [diverges](#the-default-icons-are-literal-heroicon-names) · [semantics](actions-icon-alias.md#an-action-resolves-its-aliases-when-it-is-built) |
| [Create-another](../../../packages/actions/src/CreateAction.php) (`createAnother()`, `canCreateAnother()`, `createAnotherAction()`, `getCreateAnotherAction()`, `preserveFormDataWhenCreatingAnother()`) | [`CreateAction.php`](../../../vendor/filament/actions/src/CreateAction.php) | done | — | [diverges](#the-modal-arm-persists-through-the-schemas-record-class) · [diverges](#preserveformdatawhencreatinganother-refuses-a-dotted-name) · [diverges](#two-props-widen-filaments-closure-to-the-closures-own-result) |
| [`shouldClearRecordAfter()`](../../../packages/actions/src/CreateAction.php) | [`CreateAction.php`](../../../vendor/filament/actions/src/CreateAction.php) | done | — | [has-actions.md](has-actions.md#clearrecordafter-runs-at-both-of-filaments-sites) |
| [`record(null)`](../../../packages/actions/src/CreateAction.php) in `setUp()` | [`CreateAction.php`](../../../vendor/filament/actions/src/CreateAction.php) | done | — | [semantics](#setups-recordnull-clears-only-a-configureusing-bound-record) |
| `getSchema()` override binding the modal schema to the record class | [`CreateAction.php`](../../../vendor/filament/actions/src/CreateAction.php) | todo | — | [detail](#the-modal-schema-is-bound-to-the-record-class-only-inside-the-action-body) |
| `forceRenderAfterCreateAnother()` / `shouldForceRenderAfterCreateAnother()` | [`CreateAction.php`](../../../vendor/filament/actions/src/CreateAction.php) | skipped | — | [diverges](#two-create-another-members-are-not-ported) |
| `disableCreateAnother()` (`@deprecated` for `createAnother(false)`) | [`CreateAction.php`](../../../vendor/filament/actions/src/CreateAction.php) | skipped | — | [diverges](#two-create-another-members-are-not-ported) |
| [`relationship()` / `getRelationship()`](../../../packages/actions/src/CreateAction.php) | [`CreateAction.php`](../../../vendor/filament/actions/src/CreateAction.php) | done | — | [semantics](#the-created-record-joins-the-relationship-in-the-same-flush) · [semantics](#a-create-whose-form-picks-another-owner-still-lands-under-the-relationship-and-is-probed-on-the-pick) · [semantics](#the-record-check-reads-the-containers-reader-rebound-the-relationship-arm-keeps-the-actions-own) |
| The `BelongsToMany` pivot-column split inside the relationship arm | [`CreateAction.php`](../../../vendor/filament/actions/src/CreateAction.php) | skipped | — | [diverges](#filaments-three-way-relationship-branch-collapses-to-two) |

## Details

### The modal schema is bound to the record class only inside the action body

Filament's `CreateAction::getSchema()` binds the schema to the model class before and after `parent::getSchema()` runs the action's own schema closure ([`CreateAction::getSchema()`](../../../vendor/filament/actions/src/CreateAction.php)), so an inherited or supplied record never backs the create form.
The port's `CreateAction` has no `getSchema()` override, so the host seeds a host-level create modal's schema with `getRecord(withDefault: true)` ([`HasActions::resolveMountedActionSchemaRecord()`](../../../packages/actions/src/Concerns/HasActions.php)), which on a record page answers the page's record, and only the `action()` body re-points the container at the class ([diverges](#the-modal-arm-persists-through-the-schemas-record-class)).
No write reaches the page's record, because `getState()` writes nothing and `getData()` maps onto the class, but between mount and submit the create form's closures receive the page's record as `$record`.
**Next step:** override `getSchema()` to bind the schema to the record class with `record()` before and after `parent::getSchema()`, as Filament does with `model()`.

## Semantics

### A page beats a modal for every record action

The rule is Filament's, and it holds for every record action alike.
[`CanOpenUrl::getUrl()`](can-open-url.md#geturl-falls-back-to-the-hosts-default-url-through-the-nullable-accessor) answers the action's own `url()` and then the host's [`getDefaultActionUrl()`](interacts-with-actions.md#the-panel-level-default-hooks-are-on-the-contract) hook, and an action with a URL renders an anchor that is never mounted, so a modal heading, which this class sets, does not by itself open a modal.
There are three ways in: the host answers no URL (a resource that registers no create page, which is all a "simple (modal) resource" is), `->modal()` forces one (a hard `true` from `hasModal()` short-circuits `getUrl()` to `null` before either arm is read), or the action names a `recordClass()` its host declines to route.

### The created record joins the relationship in the same flush

`getRelationship()` walks three hops, Filament-verbatim: the action's own `relationship()` closure, then [the table's](../tables/has-query.md#the-relationship-query-is-the-base-query-rooted-at-the-target), then the host's [`getDefaultActionRelationship()`](interacts-with-actions.md#the-panel-level-default-hooks-are-on-the-contract).
An action inside a relation-scoped table therefore needs no configuration at all, and one that names its own owner overrides the table it sits in.

The arm runs **before the mapping** in `createRecord()`, and again after it.
The attach before is what the record check needs: `getData()` ends by validating the record and [looking its assigned key up](../schemas/can-be-validated.md#a-taken-assigned-key-is-a-field-error-not-a-unique-violation), and an identifier field the association fills reads **unset** until the join is made.
So the record is constructed first (`PropertyAccessor::constructRecord()`, what `getData()` does for a class-string record, so a constructor that requires arguments is refused by name), attached, and only then mapped, with the schema bound to that record for the mapping alone and back to the class in a `finally`, so a refused create re-renders exactly as it did.
An application's own record constraints see the owner's half too, so a `UniqueEntity` over it answers as a field error rather than as a unique violation at flush.
When the mapping refuses a **many-to-many** create, the record is detached from the owner's collection on the way out, because nothing else takes it out again; a one-to-many attach touches no owner collection.
The attach **after** keeps the relationship winning over a form field that maps the same association.
With no relationship in force the body is one `getData()` call under the class binding, preceded by a check that refuses a class whose constructor requires arguments with the relationship arm's own `constructRecord()` message and advice, *build it in the action's using() closure*, where `getData()` would answer with the schema's *through record()*, which an action cannot follow.
The order also serves `persist()`: Doctrine's `AssignedGenerator` throws `EntityMissingAssignedId` the moment it reads an unset identifier field, so a record whose identifier association *is* the relationship cannot be persisted before it is attached.
[`CreateRecord`](../panels/create-record.md) joins a parent the same way under a nested page.
`persist()` stays explicit because the membership write is not a cascade: the owner's association may declare none, and an unpersisted record that a collection merely holds is not inserted by a mapping that does not cascade.
The attach runs on the object graph rather than as its own write ([`AssociationReader::attach()`](../schemas/association-reader.md) sets the owning collection or the target's mapped-by field through the property accessor), so the single `flush()` writes the record and its membership together, and a failure of either rolls back both.

### A create whose form picks another owner still lands under the relationship, and is probed on the pick

A relation-scoped create whose form maps the relationship's own association (a pantry's kettle created through a schema that also carries a `Select::relationship('pantry')`) and picks another owner is recorded rather than refused.
The attach after the mapping makes the relationship win, so the record lands under the owner the relationship names, which is Filament's outcome too.
But the record check ran while the form's pick still stood, so the taken-key lookup asked about the **picked** owner: a key free under the relationship's owner and taken under the pick is refused as *"This value is already used."*, and the converse, free under the pick and taken under the relationship's owner, passes the check and meets the database's constraint at the flush, which follows from the order and is unpinned.
It is a misconfiguration, because the relationship already supplies the field, and refusing it by name would mean inspecting the form for an association the mapping names.
Pinned by a relationship-arm case.

### A key the modal leaves blank is refused by name after `persist()`

`createRecord()` asks [`AssociationReader::hasBlankAssignedIdentifier()`](../schemas/association-reader.md#a-blank-assigned-identifier-is-read-after-persist-where-a-record-is-created) between `persist()` and `flush()`, in both arms, on the mounted schema's own reader, rebound to the manager the flush writes through (next section).
A record whose assigned key still holds a blank string there has a key field the modal does not map, because the record check refuses a mapped one as a field error ([the rule](../schemas/can-be-validated.md#a-blank-assigned-key-is-refused-before-anything-is-written)), and every `prePersist` callback and listener has had its chance to fill it.
So it is a developer error, and the action throws a `LogicException`: *The [create] action built a [App\Entity\Seat] whose identifier is still blank after persist(), so it was not saved.
Give every identifier field a field in the action's schema() for a value the user may choose, or fill it in a prePersist listener, or take the write over with using(): a user can write every field, a Hidden one included.*
Nothing is flushed.
Before the throw, a many-to-many owner gives the record back through the reader's `detach()`, as the mapping's own refusal does, and the record is detached from the manager, so a later flush in the same request does not insert it.
Without the read, the row would be written with its blank key half.
Pinned by a blank-key case, beside one where a `prePersist` callback filling the key lets the create save and one where a blank key field the modal maps on that class is the field error rather than this refusal; the many-to-many hand-back is pinned by a relationship-arm case.

Doctrine makes one exception to the detach.
A record whose whole key flattens to `''` (a single derived identity whose target's single string key is still `''`) is filed under an identity hash of `''`, which Doctrine can neither detach nor remove, the shape [`ReplicateAction` meets](replicate-action.md#a-replica-keeps-its-parent-and-one-whose-key-is-still-incomplete-is-refused-by-name) too.
There the `detach()` raises Doctrine's *Entity has no identity, therefore remove from identity map cannot be performed* in place of the named refusal; the action catches it and throws the named refusal all the same.
Nothing is written, because nothing flushes after the refusal, but that record stays scheduled for the rest of the request.
Pinned by a blank-key case over a single derived identity whose target's key is still `''`; panels' create page catches the same refusal, pinned by a case of its own.

A key component still **null** never reaches the read: Doctrine's `AssignedGenerator` refuses it inside `persist()` with its own `EntityMissingAssignedId` (*Entity of type … is missing an assigned ID for field '…'*), once every `prePersist` filler has run, and the action lets that refusal through unchanged.
On the relationship arm the record is already in a many-to-many owner's collection by then, and left there it would fail a later flush in the same request on *A new entity was found through the relationship*.
So the hand-back runs in a `finally` around `persist()` and the read, so whatever fails there, Doctrine's refusal or the named one, gives the record back.
Pinned by the relationship-arm hand-back case, Doctrine's refusal let through unchanged.

A schema that switches the key rules off with [`validateRecordKey(false)`](../schemas/can-be-validated.md) skips the blank rule.
A blank key field over a non-nullable property left at the `required()` forms derives for it is still refused under the field, because `required()` trims, so only a field that is not required (one declaring `required(false)`, or one over a nullable property) reaches the save blank, and what happens there depends on what the blank reaches the record as.
A blank that reaches it as a **string** (whitespace, which no text field trims by default) meets this refusal, where the advice to give every identifier field a field would be wrong.
The message then closes with *The schema switches the key rules off with validateRecordKey(false), so a key field it maps is not refused while blank; switch them back on to have the blank field refused under it.*
With the rules on, the message is unchanged.
Pinned by a blank-key case typed as whitespace, beside the plain arm's construction refusal naming `using()`.
An **empty** field dehydrates to `null` instead: over a nullable property it is Doctrine's `EntityMissingAssignedId` above, never this message, and over a non-nullable property, on a field that declares `required(false)`, the save fails earlier, at the mapping, with Symfony's `InvalidTypeException`, because `null` cannot be written there.
The reader's [own section](../schemas/association-reader.md#a-blank-assigned-identifier-is-read-after-persist-where-a-record-is-created) says why a null never reaches its read.

### The record check reads the container's reader, rebound; the relationship arm keeps the action's own

The reader the record check and the blank-key read go through is the mounted schema's own (the container's `sylament_schemas.association_reader` service, or whatever a host set on the schema), rebound to the manager the flush writes through with [`AssociationReader::withEntityManager()`](../schemas/association-reader.md), a clone, and set back on the schema for the mapping.
A `new AssociationReader($manager)` built there instead would never reach a subclassed or decorated reader service.
Pinned for create, edit and replicate on a table whose query runs on a second manager over the same database: a spy reader the schema holds records that it is rebound to that manager, not the registry's.
The relationship arm's `attach()`, `detach()` and `describeRelationship()` go through the action's **own** reader, the container's, on its default manager, and that is recorded rather than changed: they read the owner's mapping and write the object graph through the property accessor, touching no unit of work but the `contains()` an attach's identifier guard asks, and a relation-scoped table's base query was built through that same default reader, so a second manager over the same mapping reads the same answer.
Moving them onto the rebound reader would be a behavior change no case needs.

### `setUp()`'s `record(null)` clears only a `configureUsing()`-bound record

The line is Filament-verbatim and narrower than it reads.
The property starts `null`, and `getRecord()` falls back down its chain whenever it is `null`, so the host default is inherited with or without the line.
What it clears is a record bound by a `configureUsing()` closure registered on `Action` or another ancestor: [`ComponentManager::configure()`](../support/component-manager.md) walks the hierarchy root-first, running each class's registrations at that class's position, so an ancestor's closure has already run when `CreateAction::setUp()` fires.

## Divergences

### The modal arm persists through the schema's record class

Filament builds the record with `new $model` and `$record->fill($data)`, then calls `$schema->model($record)->saveRelationships()` in a second pass.
Doctrine has no `fill()` and no second pass, so the port maps through the schema instead: the body re-points the mounted container at the action's record **class** and calls [`Schema::getData()`](../schemas/belongs-to-record.md) with the validated (and, where `mutateDataUsing()` asked, mutated) array, which constructs the record, writes every declared path onto it, answers the record's own constraints, and hands it back to be persisted and flushed through [`getEntityManagerForRecord()`](can-use-database-transactions.md#the-record-manager-resolver-has-no-filament-counterpart-and-the-table-wins).

**The re-point is load-bearing.**
The host seeds a mounted action's schema with a record ([`HasActions`](has-actions.md#the-per-mount-schema-is-seeded-with-the-actions-record-and-the-dotted-operation)), and for a host-level action, one no schema component owns, that seed reads `getRecord(withDefault: true)`, i.e. [the whole chain](action.md#the-record-chain-reaches-the-schema-the-component-and-the-host) down to the host's [`getDefaultActionRecord()`](has-actions.md#the-getdefaultaction-host-override-hooks-default-to-null-on-the-trait).
On a record page that last hop answers the page's **record**, so the seed is the very object a create modal must not write into: `$schema->record($recordClass)` in the body is what re-points the container at the class, and it is the only thing standing between a create action hosted beside an edit form and the record being edited.

**`saveRelationships()` is not ported, and nothing replaces it.**
Filament needs a second pass because Eloquent must know the parent's key before it can save a `HasMany`; `getData()` writes the associations as part of the mapping and Doctrine orders the inserts itself at flush, so there is nothing left to do after `persist()`.

**The create-another branch sends its own notification.**
`halt()` returns from [`callMountedAction()`](has-actions.md#callmountedaction-runs-filaments-pipeline-in-filaments-order) before that method's own dispatch block, so the branch calls `callAfter()` and `sendSuccessNotification()` itself, clears the record, re-fills the schema from the class, merges back whatever `preserveFormDataWhenCreatingAnother()` kept, re-applies the state casts without re-applying defaults, null-fills and dispatches the client-side state reset.
Filament's trailing `return;` after `halt()` is kept for readers even though `halt()` throws.

**The default persistence step is a typed private method, not an inline closure.**
Filament writes it inline as `function (array $data, …)`, and the port cannot: PHPStan reads no `@param` docblock on a closure (not above the expression, not above the assignment, and not as `@phpstan-param`), so the closure's `array $data` stays `array<mixed, mixed>` and cannot be handed to `getData(array<string, mixed> $state)` at level max without the inline `@var` suppression the repo forbids.
`private createRecord(array $data, Schema $schema, string $recordClass): object` carries those types on a real signature, and the [`Invoker`](../support/component.md) resolves a first-class callable's parameters exactly as it resolves a closure's, so `using()`'s injection contract is unchanged: `data` off the action, `schema` / `form` and `recordClass` off the `process()` parameter map.

### Filament's three-way relationship branch collapses to two

Filament splits `BelongsToMany` (save with pivot data) from `HasOneOrManyThrough` (save the record alone) from everything else (save through the relation), because those arms differ in Eloquent.
Here they do not: a Doctrine association table carrying payload is an entity of its own, so there are no pivot columns to split out of the data ([table.md](../tables/table.md#surface)), `through` relations have no Doctrine equivalent, and the reader already knows from the mapping which of the two shapes the write takes.
So the port branches only on whether a relationship resolved at all.

### A key `mutateDataUsing()` adds that no component maps is refused by name

`Schema::getData()` writes exactly the paths in [`getRecordPathMap()`](../schemas/belongs-to-record.md), the paths the container's own components declare, hidden and non-dehydrated ones included, so `mutateDataUsing()` can *change* a value a component maps but cannot *introduce* one.
Filament's Eloquent `$record->fill($data)` mass-assigns any key the model permits, which is why `mutateFormDataUsing(fn ($data) => [...$data, 'position' => …])` is an idiom upstream.
Dropped in silence, such a key would fail a non-nullable column at flush and let a defaulted one quietly take its default.
So the first statement of the default write asks [`Schema::findUnmappedAdditions()`](../schemas/belongs-to-record.md) for every leaf path the hook's answer adds to the array it was handed (read back through `HasData::getUnmutatedData()`) that no component maps, and refuses a non-empty answer before anything is built:

> `The [%s] action added [%s] in mutateDataUsing(), but no component of its schema maps those paths, so the default write would drop them. Map each with a component for a value the user may choose, with required(false) where the record would otherwise require it, or take the write over with using(): a user can write every field, a Hidden one included.`

The paths are dotted and comma-separated (`body, meta.source`), as Eloquent's *Add fillable property [house, year]* lists them; no value is printed.
Four shapes pass.
A key the hook **overwrites** was in the array it was handed, so it is no addition.
A key a client typed into the mounted action's data bag is not in that array, because `getState()` keeps only the keys a component declares, so it is never written and no client can force the refusal.
A key a hidden or `dehydrated(false)` component maps is covered by the map, so the hook's value is written.
And `using()` replaces the default write wholesale, so it is never guarded; neither is a plain `Action` whose own closure reads a hook's key.
Writing an unmapped path instead is not an option: the data bag is client-writable, so that would be mass assignment.
Filament has no counterpart (`fill()` writes the key, or with `$fillable` declared drops it in silence unless `preventSilentlyDiscardingAttributes()` is on), so this is that strict Eloquent branch, always on and narrowed to what a hook added.
The port's shape for a value the user may choose is a component that owns the path, a `Hidden::make('position')->default(…)` in the create schema, which is what the demo's sections card does.
A client writes a hidden field as it writes any other, so the message sends a value the user must not set to `using()` instead.
The guard is the trait [`RefusesUnmappedData`](../../../packages/actions/src/Concerns/RefusesUnmappedData.php), and the same call opens [`EditAction`](edit-action.md#the-modal-arm-maps-the-validated-state-onto-the-bound-record)'s and the modal arm of [`ReplicateAction`](replicate-action.md#a-key-mutatedatausing-adds-that-no-component-of-the-modal-maps-is-refused-by-name)'s default writes.
Pinned through a create by the trait's own cases.

### `preserveFormDataWhenCreatingAnother()` refuses a dotted name

Filament's `Arr::only()` keeps top-level keys of the form's state, so a dotted path (`address.city`) matches no key and keeps nothing, silently.
The port throws a `LogicException` at the call that names the path and the top-level key to use, because a setting that can never take effect reads as done; naming a group's top-level key keeps the whole group, and the closure form reaches any nested leaf.
Only the array form is checked, since a closure receives data, not names.

### Two create-another members are not ported

`forceRenderAfterCreateAnother()` and its reader defeat a Livewire partial-render optimization: Livewire can skip re-rendering a component whose props did not change, and a create-another run that resets the form back to the values it started with can look unchanged.
UX LiveComponent has no such optimization (every action call re-renders), so the setter would be a no-op that reads as meaningful, which is the shape the repo's rules forbid.
It is **skipped**, not blocked: nothing will make it necessary.

`disableCreateAnother()` is `@deprecated` upstream in favor of `createAnother(false)`, and the port ships no deprecated surface.

### The texts are catalogue messages under Filament's keys

Every user-visible string is a `TranslatableMessage` in the `sylament-actions` domain, from Filament's [`resources/lang/en/create.php`](../../../vendor/filament/actions/resources/lang/en/create.php): the trigger's `create.single.label` (`New {label}`), the heading, the two submit labels and the notification title, which the getters translate.

The two `{label}` arguments are fed by [`Action::getRecordLabel()`](action.md#the-record-chain-reaches-the-schema-the-component-and-the-host) and `getTitleCaseRecordLabel()`, which is why the label and the heading are closures: neither label is known until the action is hosted.
Both carry a fallback Filament does not have: when nothing names a record class the label is `null`, and Filament would render a trailing-space `New ` and `Create `, so the port falls back to the bare verb for each.
That fallback is reachable only by an action with no record class from any source, which is a misconfiguration everywhere except url mode, where the trigger's text is all that renders.
The bare verbs are port-added keys, `create.single.label_bare` and `create.single.modal.heading_bare`, separate from the submit button's `Create`, because a heading and a button translate differently in inflected languages.
Every sibling action follows the shape: `<verb>.single.label`, `<verb>.single.modal.heading`, `<verb>.single.modal.heading_bare` and the notification title, with the bulk classes under `<verb>.multiple.…`.

### The default icons are literal heroicon names

Filament resolves every prebuilt action's icon through `FilamentIcon::resolve(ActionsIconAlias::CREATE_ACTION_GROUPED) ?? Heroicon::Plus`, so an app can re-skin all create actions at once.
The port resolves the same [alias](actions-icon-alias.md) and falls back to a literal name, `groupedIcon($this->resolveIcon(ActionsIconAlias::CREATE_ACTION_GROUPED, 'heroicons:plus-20-solid'))`, because no `Heroicon` enum is ported: the default is the literal name the enum case resolves to.

The `-20-solid` suffix is that resolved set: an unprefixed `Heroicon` case renders at an action's default `IconSize::Medium` as the mini 20px solid set (`heroicon-m-plus`), which a literal has to spell ([semantics](../support/icon-manager.md#an-unprefixed-heroicon-case-is-the-mini-20px-set-and-our-literals-must-spell-it)).
An `Outlined*` case stays outline at every size and keeps the bare name, which is why `getModalIcon()`'s confirmation fallback is `heroicons:exclamation-triangle`, matching `Heroicon::OutlinedExclamationTriangle`.

The *placement* is Filament's: a create action carries a **grouped** icon only, so it shows a plus inside a dropdown and none as a header button.
The port keeps that split because it can: [`HasGroupedIcon`](../../../packages/actions/src/Concerns/HasGroupedIcon.php) is ported, and the grouped trigger reads `component.getIcon(component.getGroupedIcon)`, i.e. the plain icon wins and the grouped one is its fallback.
Setting `icon()` instead would put a plus on every trigger Filament leaves bare.

### Two props widen Filament's `?Closure` to the closure's own result

`$modifyCreateAnotherActionUsing` is `Action|Closure|null` here and `$preserveFormDataWhenCreatingAnotherUsing` is `array|Closure|null`, where vendor [`CreateAction`](../../../vendor/filament/actions/src/CreateAction.php) types both `?Closure`.
Their setters keep Filament's signatures, `createAnotherAction(Closure $callback)` and `preserveFormDataWhenCreatingAnother(array|Closure|null $fields)`, which turns an array into a closure, so only the property type widens and what a consumer passes is unchanged.

The reason is [`evaluate()`'s generic](../../internals/php.md#evaluates-generic): it infers `T` by subtracting `Closure` from the property's declared union, so a `?Closure` prop evaluates to `?Closure`, and the read then has to be narrowed by hand at every call site, which is the shape an inline `@phpstan-ignore` grows out of.
Declaring the union the closure *results in* states the contract instead: the property holds either that value or a closure producing it, and `evaluate()` answers the value.
[`HasWizard`](../../../packages/actions/src/Concerns/HasWizard.php)'s `Wizard|Closure|null $modifyWizardUsing` has the same shape.
