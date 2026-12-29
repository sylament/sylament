---
description: 'The relationship-table tier: one owner record''s association as a table, plus what a related resource answers for it.'
ports:
  - vendor/filament/filament/src/Resources/Concerns/InteractsWithRelationshipTable.php
  - vendor/filament/filament/src/Resources/Pages/ManageRelatedRecords.php
  - vendor/filament/filament/src/Resources/RelationManagers/RelationManager.php
owns:
  - packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php
---
# InteractsWithRelationshipTable (panels)

[`Sylament\Panels\Resources\Concerns\InteractsWithRelationshipTable`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php) is one owner record's association as a table, and everything that follows from the records also having a **resource** of their own: the association the table is seeded with, the title the tier carries, the abilities its actions ask, and — with `$relatedResource` set — the form, infolist, labels, columns, page URLs and authorization answers that resource gives.
It ports [`Resources/Concerns/InteractsWithRelationshipTable.php`](../../../vendor/filament/filament/src/Resources/Concerns/InteractsWithRelationshipTable.php), plus the `getDefaultActionUrl()` both of Filament's hosts write and the table arm of their default action authorization.

Both hosts of the tier compose it: the embedded [`RelationManager`](relation-manager.md) and the routed [`ManageRelatedRecords`](manage-related-records.md) page.
The extraction is Filament's own factoring, under Filament's own name.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`$relationship` / `getRelationshipName()`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php) | the same static and getter | done | — | [diverges](#getrelationshipname-stays-two-arm-a-related-resource-is-not-a-fallback) |
| [`getRelationship()`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php) | `getRelationship(): Relation \| Builder` | done | — | [semantics](#the-relationship-is-a-value-object-built-per-call-not-a-query) |
| [`$relationshipTitle` / `getRelationshipTitle()`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php) | the same static and getter | done | — | [diverges](#the-title-is-an-instance-method-and-the-static-title-chain-never-reaches-the-related-resource) |
| [`getHumanizedRelationshipName()`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php) | the inline `str()->kebab()->replace()->ucwords()` chain in `getRelationshipTitle()` | done | — | [semantics](#the-humanized-name-is-named-because-three-callers-read-it) · [translations.md](../translations.md#symfonys-kebab-and-title-differ-from-laravels-on-acronyms-a-leading-separator-and-hyphens) |
| [`$relatedResource` / `getRelatedResource()`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php) | the same static and getter | done | — | — |
| [`form()` / `infolist()`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php), the related arms | the same two | done | — | [semantics](#the-related-arms-delegate-and-the-no-related-arm-is-the-identity) · [diverges](#a-client-cannot-name-a-hosts-form-or-infolist) |
| [`makeTable()`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php), the relationship seed | `makeTable()`'s `->relationship(...)` | done | — | [semantics](relation-manager.md#the-relationship-is-seeded-in-maketable-and-table-is-never-redeclared) |
| [`makeTable()`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php), the active-tab query stamp | `->modifyQueryUsing($this->modifyQueryWithActiveTab(...))` | done | — | — |
| [`makeTable()`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php), the related-resource stamp | `makeTable()`'s `$relatedResource` block and `Resource::configureTable()` | done | — | [diverges](#the-related-stamp-is-configuretables-four-labels-not-filaments-double-set) |
| [`makeTable()`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php), the `recordAction()` / `recordUrl()` row-click seeding | the two closures walking `view` / `edit` | done | — | [diverges](#both-seeding-probes-clone-the-action-where-vendor-clones-in-one-of-four) |
| [`getTableQueryStringIdentifier()`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php) | `makeTable()`'s `->queryStringIdentifier(Str::lcfirst(class_basename(static::class)))` | done | — | [diverges](#the-table-side-querystringidentifier-is-deliberately-not-stamped) |
| [`getDefaultActionUrl()`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php), the related create / edit / view arms | the identical copies on `RelationManager` and `ManageRelatedRecords` | done | — | [diverges](#the-url-arms-are-hoisted-once-and-carry-the-owner-explicitly) |
| [`use HasTabs`](../../../packages/panels/src/Resources/Concerns/HasTabs.php) | the same insert | done | — | [has-tabs.md](has-tabs.md) · [diverges](#the-composition-clauses-are-ungrouped-and-asymmetric-between-the-hosts) |
| `defaultForm()` / `defaultInfolist()`, the two-column wrappers | the same two | skipped | — | [diverges](relation-manager.md#the-defaultform-two-column-wrapper-does-not-port) |
| [`getAuthorizationResponse()`, `can()`, the eighteen `get*AuthorizationResponse()` and their `can*()`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php) | the same cluster | done | — | [semantics](#a-related-resource-answers-for-its-own-records-and-the-table-for-the-rest) · [diverges](#a-hosts-can-override-denies-as-a-resources-does) · [diverges](#the-forward-names-the-twelve-abilities-a-resource-answers-by-method) |
| [`checkPolicyExistence()` / `skipAuthorization()` / `shouldCheckPolicyExistence()` / `shouldSkipAuthorization()`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php) | the same four | done | — | [semantics](#a-related-resource-answers-for-its-own-records-and-the-table-for-the-rest) · [diverges](page.md#a-navigation-setter-refuses-a-page-that-does-not-declare-its-static) |
| [`getOverriddenAuthorizationResponse()`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php) | the same | done | — | [semantics](#the-relation-actions-ask-nothing-unless-the-host-overrides-their-method) |
| [`getRelationshipTableActionAuthorizationResponse()` / `getRelationshipTableIndividualRecordAuthorizationResponseResolver()`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php) (`@internal`), the table arm of the hosts' default action authorization | the table arms of `RelationManager` and `ManageRelatedRecords`' `getDefaultActionAuthorizationResponse()` and `getDefaultActionIndividualRecordAuthorizationResponseResolver()` | done | — | [diverges](#the-relation-map-is-hoisted-once-and-judges-an-action-holding-no-record-on-its-class) · [diverges](#a-create-action-of-another-record-class-asks-create-under-the-tables-switches) · [semantics](#the-relation-actions-ask-nothing-unless-the-host-overrides-their-method) |
| [`getRelationshipTableSubjectAuthorizationResponse()`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php) (`@internal`) and the two `#[Required]` setters | `get_authorization_response()` as the trait calls it | done | — | [semantics](#the-tables-own-questions-reach-the-checker-through-its-own-setter) |
| [`authorizeReorder()` in `makeTable()`](../../../packages/panels/src/Resources/Concerns/InteractsWithRelationshipTable.php) | `makeTable()`'s `authorizeReorder(fn (): bool => $this->canReorder() && …)` | done | — | [semantics](#the-reorder-gate-joins-the-condition-the-table-already-holds) |

## Semantics

### The relationship is a value object built per call, not a query

`getRelationship()` answers `new Relationship($this->getOwnerRecord(), static::getRelationshipName())` — the owner and the association name, nothing else — where Filament's answers an Eloquent `Relation` object, which is already a query.
Everything the mapping says about the association (target, side, `mappedBy`, order) is read on demand by [`AssociationReader`](../schemas/association-reader.md), so the value object stays metadata-free and cheap enough to rebuild per call.
The table seeds itself with a **closure** returning it, so the owner is resolved when the table reads rather than when it is built.

### The humanized name is named because three callers read it

`getHumanizedRelationshipName()` — the relationship name kebab-cased, dashes spaced, title-cased word by word — is a `protected static` of its own, where Filament writes the chain once, inline in its static `getRelationshipTitle()`, and reaches it from `RelationManager::getTitle()` and `ManageRelatedRecords::getNavigationLabel()` through that method.
Here `getRelationshipTitle()` is an instance method, so the two static callers cannot reach it: `getRelationshipTitle()`, [`RelationManager::getTitle()`](relation-manager.md) and [`ManageRelatedRecords::getNavigationLabel()`](manage-related-records.md) each read the named helper.
Naming it once is what keeps a tab label and a band label from drifting apart; the expression takes Filament's steps, its casing differing only on an acronym and a hyphen ([translations.md](../translations.md#symfonys-kebab-and-title-differ-from-laravels-on-acronyms-a-leading-separator-and-hyphens)), [pluralizing nothing](relation-manager.md#the-title-fallback-humanizes-the-relationship-name-without-pluralizing-it).

### A related resource answers for its own records, and the table for the rest

`getAuthorizationResponse()` asks the application's voters each ability the table's actions ask, after the host's `skipAuthorization()`, which allows everything first.
With a `$relatedResource` set and no record, or a record of that resource's class (an `instanceof` test, so a proxy or a subclassed entity counts), it hands the question to the related resource's own method for the ability (`getEditAuthorizationResponse()` for `update`), so that resource's switches, its [abstain default](resource.md#a-resource-allows-an-ability-no-voter-has-an-opinion-on-unless-it-asks-to-be-answered) and its [deny-only `can*()` override](resource.md#every-can-override-denies-on-the-response-methods-path) answer for it; a record ability asked with no record is asked of the resource's record class.
A record of another class, and every question of a table with no related resource, is asked on the record, else on the table's record class, under the table's own `checkPolicyExistence()` and its panel's `strictAuthorization()`, read off the votes as a resource reads them.
The table reads its switches off the host class, as Filament's do, so a manager or a page declares `protected static bool $shouldSkipAuthorization = true;` or `$shouldCheckPolicyExistence = false;` for itself; the setters refuse a host that does not declare the static, as a page's navigation setters do.

### The table's own questions reach the checker through its own setter

Filament's tier asks the gate through `get_authorization_response()`, a free function behind a facade; here the tier takes the checker through a `#[Required]` setter of its own, `null` without SecurityBundle, and the current panel, else the default one, through another, so both hosts ask with no service of theirs.
`getRelationshipTableSubjectAuthorizationResponse()` asks an ability on any subject, a record or a class, under those switches, and reads injected services alone, so a host's own gate can ask it of an instance the container built and nothing mounted.
A host built with `new` holds no checker either, and throws before it asks rather than reading as a kernel without SecurityBundle and allowing.

### The relation actions ask nothing unless the host overrides their method

The associate, attach, detach and dissociate actions and their bulk forms ask no ability by default, as in Filament: `getOverriddenAuthorizationResponse()` answers through `getAttachAuthorizationResponse()` and its siblings only where a subclass of the host overrides the method or its `can*()` method, read by reflection against the host class that composes the tier, and answers `null` otherwise, which the action reads as allowed.
An override's answer is read as a decision, and anything else throws, as an action's authorization closure does.
A detach or dissociate action holding no record cannot reach an override that takes one, so on a host that overrides it the action asks its ability of the record class, where Filament's would call the override with no record and fail.

### The reorder gate joins the condition the table already holds

`makeTable()` closes on `authorizeReorder()`, wrapping the condition the table held, from a `Table::configureUsing()` or the related resource's `table()`, so reordering needs both that condition and the `reorder` ability, which a `canReorder()` override may refuse.
A host's own `table()` runs after `makeTable()` and may replace the condition, as in Filament.
The table asks the condition only once it names a reorder column, so a table that never reorders asks no voter for it.

### The related arms delegate, and the no-related arm is the identity

`form()` and `infolist()` hand the schema to the related resource's own method when one is named, and otherwise **return the schema untouched**, which is the identity a subclass override replaces.
A host with no related resource therefore mounts an action modal on the host's own `form()` override, or on an empty schema when it declares none: it does not error, and the empty-schema arm is pinned because no shipped page reaches it.

## Divergences

### A client cannot name a host's form or infolist

Both hosts of the tier declare `form()` and `infolist()` for their modals, so the trait answers `isSchemaReachable()` with `false` for the two names ([the gate](../schemas/interacts-with-schemas.md#a-client-can-name-only-the-schemas-a-host-shows)).
`RelationManager` composes the answer beside `HasSchemas`' own and names the winner with `insteadof`, so a new host of both traits cannot leave it out: PHP refuses to compile it.
A host that draws either schema itself lists it in `schemas()`.

### A host's `can*()` override denies as a resource's does

Filament's host asks its own `can*()` methods for reordering alone, so a manager's `canEdit()` or `canDelete()` that refuses leaves the action working.
Here each of the eighteen response methods asks the override after a granted answer, through [the path a resource takes](resource.md#every-can-override-denies-on-the-response-methods-path), so one rule holds for both classes an application overrides `can*()` on.
An overridden `canAttach()`, `canAssociate()`, `canDetach()` or `canDissociate()`, or one of their `*Any()` forms, makes its action ask as an overridden response method does: the ability of the voters first, under the table's switches and default, then the override.
An action holding no record asks the ability of the record class, and an override that takes the record is asked once the action holds one.
Reordering asks the response too, where Filament's `makeTable()` calls `canReorder()`, so an override that answers `true` reorders nothing the voters deny.
`canViewAny()` is asked by the host's own gate, [`canViewForRecord()`](relation-manager.md#canviewforrecord-asks-filaments-three-arms-reading-the-related-class-off-the-owners-association) or [`canAccess()`](manage-related-records.md#the-pages-gate-adds-the-owners-record-ladder-to-filaments-arms-and-refuses-without-an-owner), after the answer of its arms, on an instance nothing mounted, so an override of it reads no owner and no table, neither through `can()` nor through another `can*()` method: such a read fails, a manager's as a 404 of the owner's page and a page's as a `LogicException`.
An override that asks the very gate asking it gets that gate's own answer, as one that calls its parent does.

### The forward names the twelve abilities a resource answers by method

Filament forwards a question to the related resource by building a method name from the ability (`'get' . lcfirst($action) . 'AuthorizationResponse'`), so any such method the resource declares answers, `edit` reaching `getEditAuthorizationResponse()` beside `update`.
Here the forward names the twelve abilities a resource answers by a method of its own (`viewAny`, `create`, `update`, `view`, `delete`, `deleteAny`, `forceDelete`, `forceDeleteAny`, `reorder`, `replicate`, `restore`, `restoreAny`) and asks any other through the resource's `getAuthorizationResponse()`, because a built method name is a call PHPStan cannot follow; an application's own `get*AuthorizationResponse()` for another ability is therefore not reached, and its voter answers instead.
A record ability asked with no record goes to the record class, where Filament's forward would hand the resource's method a `null` and fail.

### The relation map is hoisted once, and judges an action holding no record on its class

Filament writes the map from a prebuilt action to its ability twice: the whole of `RelationManager::getDefaultActionAuthorizationResponse()`, and the table arm of `ManageRelatedRecords`'.
Here the tier holds it once, as `getRelationshipTableActionAuthorizationResponse()` and `getRelationshipTableIndividualRecordAuthorizationResponseResolver()`, which the hosts' [default action hooks](relation-manager.md) read: `ViewAction` asks `view`, `EditAction` `update`, `DeleteAction` `delete`, `ReplicateAction` `replicate`, `DeleteBulkAction` `deleteAny` and each selected record's `delete`, `CreateAction` `create`, a relation action nothing [unless the host overrides its method](#the-relation-actions-ask-nothing-unless-the-host-overrides-their-method), and anything else nothing.
The `isReadOnly()` arm that denies every write on a view page stays with [`isReadOnly()`](relation-manager.md), and the force-delete, restore and import arms wait for their actions, which the port does not ship.
An edit, view, delete or replicate action holding no record, a header action or one whose `record()` closure waits for its arguments, asks its ability of the table's record class, where Filament's would hand a `null` to a method that takes a record.

### A create action of another record class asks `create` under the table's switches

Filament asks a `CreateAction` whose record class is not the table's the gate as it is, `Gate::inspect('create', $model)`, which denies where no policy answers.
Here it asks `create` on that class under the table's own switches and its panel's strictness, so a create action of another record class no voter answers stays offered, as the [abstain default](resource.md#a-resource-allows-an-ability-no-voter-has-an-opinion-on-unless-it-asks-to-be-answered) promises a resource with no voter.

### The title is an instance method, and the static title chain never reaches the related resource

`getRelationshipTitle()` is an **instance** method here where Filament's is static, because its middle arm reads the related resource's `getTitleCasePluralRecordLabel()` — and a resource is a [service reached through the registry](resource.md#resource-is-a-service-not-a-static-class-string-registry), which no static can reach.
The three sources are Filament's: `static::$relationshipTitle`, else the related resource's title-case plural label, else the humanized relationship name.

The consequence is that the **static** title chain does not gain the related arm.
`RelationManager::getTitle(object $ownerRecord, string $pageClass)` is static (the tab bar reads it off the class before any instance exists) and `ManageRelatedRecords::getNavigationLabel()` is static; both read `$relationshipTitle` and then fall back to the humanized name, so they lack only the related arm: a manager or page with a related resource and no `$title`, `$navigationLabel` or `$relationshipTitle` shows the humanized relationship name where Filament would show the related resource's plural label.
Every **instance** path — the MRR page's title and its breadcrumb — does use the related arm; the page's table carries no heading, as Filament's carries none, and the manager heads its table with the static title above.
Making the static chain instance-side would ripple through the tab component and the whole `getRelations()` read; the narrow divergence is the cheaper half, and it disappears if that chain ever moves.

### `getRelationshipName()` stays two-arm: a related resource is not a fallback

Filament's falls back from the static to `getRelatedResource()::getParentResourceRegistration()->getRelationshipName()`.
That fallback reads the related resource's registration **statically**, which our instance-side registration cannot answer, and the method is itself static because the static title chain above calls it.
So the port keeps two arms: the static, else a `LogicException` — **`$relationship` stays mandatory even with a related resource set**, which is the manager's own divergence widened rather than reversed.

The affordance lost is narrow: Filament's own generators write `$relationship` into every generated manager and page whether or not a related resource is named, so the fallback exists for a hand-written host that declares one and not the other.
The refusal names the class and the property, and the message is host-neutral ("The relationship table [%s] names no relationship") because the trait serves an embedded manager and a routed page equally.
The alternative, PHP's "typed static property must not be accessed before initialization" `Error`, is the same failure with none of the diagnosis.

### The related stamp is `configureTable()`'s four labels, not Filament's double set

With `$relatedResource` set, `makeTable()` stamps `recordLabel`, `pluralRecordLabel`, `recordTitleAttribute` and `recordTitle` as callables and then hands the table to the resource's `table()` — which is `Resource::configureTable()`'s body, its `authorizeReorder()` seed made by the tier itself afterwards ([semantics](#the-reorder-gate-joins-the-condition-the-table-already-holds)), and the same stamp [`ListRecords::table()`](list-records.md#the-list-pages-table-is-stamped-query-first-and-resource-last) makes.
Filament sets `modelLabel` and `pluralModelLabel` *and then* calls `configureTable()`, which sets both again along with the other three: a dead double set, not ported.

One consequence is shared with the list page: because `recordTitle` is stamped **unconditionally** as a callable, the table's own `recordTitleAttribute` branch is reached only when that closure answers blank — the title read finds a `recordTitle` closure first.
It is inert (the closure the resource hands over reads the attribute anyway), but it means a table-level `recordTitleAttribute()` set by the host's own `table()` hook decides nothing on a resource-stamped table.

### The URL arms are hoisted once and carry the owner explicitly

Filament writes `getDefaultActionUrl()` **twice**, identically, on `RelationManager` and on `ManageRelatedRecords`.
Ours lives on the trait, once — Create → the related resource's `create` page, Edit and View → its `edit` / `view` page with the action's record when the action carries one, each gated on `hasPage()` and on the action's record class being the related resource's (or null).

Two differences beyond the hoist.
Ours passes the **owner record explicitly** as the related resource's parent parameter, where Filament passes nothing and leans on `shouldGuessMissingParameters` reading the current request — a mechanism [that cannot exist here](nested-resources.md#guessing-walks-the-records-own-associations-never-the-request).
The guess flag is passed too (Filament-exact), which only helps a deeper chain.
And the owner is matched against the related resource's parent record class with `instanceof`, not a class-name compare, so a Doctrine proxy or a subclassed entity still matches; an exact compare would drop the parameter silently and turn the URL into a missing-parameter exception.

The owner is merged only when the related resource actually nests under a resource speaking for the owner.
A related resource nesting under **nothing** is handed no owner at all (its URLs are flat, which is pinned), and a related resource nesting under a **different** parent than the owner gets none either — so its create URL raises Symfony's `MissingMandatoryParametersException` rather than answering null.
Filament has the identical hole (it passes no owner anywhere), so this is inventoried rather than fixed: the honest answer needs the caller to say which record fills the foreign parameter, which nothing in the tier knows.

### Both seeding probes clone the action, where vendor clones in one of four

`makeTable()` seeds `recordAction()` and `recordUrl()` by walking the table's `view` and `edit` actions, as [`ListRecords`](list-records.md#the-row-click-falls-through-to-the-resources-own-view-or-edit-page) does, so a row's whole body opens the related record, not only its Edit button.
The two closures are Filament's, member for member, with one deliberate correction.

Both probes have to bind the record before they can ask an action whether it is hidden or where it points, and both walk the action's **group chain** doing it, because a hidden-or-URL arm reading the record through its group would otherwise answer for whatever row the chain last carried.
Filament writes that record onto the action the table caches.
Across its four probes — two here, two on `ListRecords` — it does so on a **clone** exactly once, in `ListRecords`' `recordUrl()`; the other three mutate the shared action, so a probe run for row 7 leaves the cached `edit` action carrying row 7's record for whatever reads it next.
Ours clones in all four, through one `stampRecordOnActionChain(Action $action, object $record): Action` per tier that returns a `getClone()` carrying the record.
`Action::getClone()` is a shallow `clone`, so the groups on the chain are the cached action's own and still take the probed row's record, as the chain of Filament's one cloned probe does.

This is a **fix over upstream rather than a divergence for its own sake**, and it is recorded so nobody symmetrises it back to Filament's shape: the probes run once per rendered row, so the shared-mutation version leaves a per-request action object whose record is the last row's — invisible until something downstream reads `getRecord()` off the cached action, which the record-title chain does.

### The Table-side `queryStringIdentifier()` is deliberately not stamped

Filament's `makeTable()` calls `->queryStringIdentifier(Str::lcfirst(class_basename(static::class)))` on the table object, so the `?page=` parameter of a relation-managed listing is prefixed by the manager's class name and two listings on one page never share a page number.
The port answers the same question from the **host** instead: it overrides `getTableQueryStringIdentifier()` with the host class's own basename, lower-cased at the first letter, and leaves the `Table` setter alone.
Both hosts take the trait's override over `HasTable`'s with an `insteadof` clause.

That is forced rather than preferred.
Both hosts read the prefix while composing the `page` URL mapping, and a mapping is composed inside a `LiveProp` **modifier** — which UX runs inside the prop loop, before the props after it are set and before any `onUpdated` hook or `#[PostHydrate]`.
A modifier that built the table to read `getQueryStringIdentifier()` off it would memoize that table before the request has finished hydrating.
So the identifier has to be readable without a table, and a host method answering from its own class name is.

The `Table` setter still ships as parity surface, and the consequence of the two halves swapping roles is [recorded on the tables side](../tables/has-table.md#the-query-string-identifier-is-live-on-the-table-and-dead-in-the-modifiers): calling `->queryStringIdentifier('foo')` inside a `table()` body changes what `getIdentifiedTableQueryStringPropertyNameFor()` answers and does **not** change the query-string parameter, because the mapping was resolved before the table existed.
A tier wanting a different prefix overrides the host hook.

### The composition clauses are ungrouped, and asymmetric between the hosts

Both hosts also compose traits that already declare `makeTable()` and `getTableQueryStringIdentifier()` (tables' `HasTable`) and `getDefaultActionUrl()` (actions' `HasActions`), and PHP refuses trait-vs-trait same-name composition outright, so each host needs `insteadof` clauses.
The two are **not** the same block, and neither may be written in the grouped form:

```php
// RelationManager — HasActions is a trait here, so every collision is trait-vs-trait
use HasTable;
use InteractsWithRelationshipTable {
    InteractsWithRelationshipTable::makeTable insteadof HasTable;
    InteractsWithRelationshipTable::makeTable as makeBaseRelationshipTable;
    InteractsWithRelationshipTable::getTableQueryStringIdentifier insteadof HasTable;
    InteractsWithRelationshipTable::getDefaultActionUrl insteadof HasActions;
}

// ManageRelatedRecords — HasActions arrives through the parent class
use HasTable;
use InteractsWithRelationshipTable {
    InteractsWithRelationshipTable::makeTable insteadof HasTable;
    InteractsWithRelationshipTable::getTableQueryStringIdentifier insteadof HasTable;
}
```

`ManageRelatedRecords` needs no URL exclusion because [the actions host sits on the page base](page.md#the-actions-host-sits-on-the-base-because-a-trait-outranks-an-inherited-method): a trait on the leaf class outranks an inherited method by ordinary precedence, so the trait's `getDefaultActionUrl()` wins with no clause at all.
The manager composes `HasActions` itself, so there it is a genuine collision.

**The grouped form (`use HasTable, InteractsWithRelationshipTable { … }`) does not survive `composer format`, and the failure is a fatal error rather than a lint complaint.**
Rector's `SeparateMultiUseImportsRector` splits a multi-trait `use` into one statement per trait and keeps only the `Alias` adaptations whose trait matches the one being split — every `Precedence` (`insteadof`) clause is dropped silently.
The next run then dies with *"Trait method … has not been applied … because of collision with …"*.
PHP accepts an `insteadof` naming a trait inserted by a **different** `use` statement in the same class, which is the only reason the ungrouped form works at all.
Both hosts carry a short comment saying so, the trait's own `use HasTabs` insert stays ungrouped for the same reason, and this is the shape any future `insteadof` in this repo has to take.
