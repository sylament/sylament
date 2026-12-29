---
description: 'The resource index page: a live component hosting the table the resource configures, with its table template variant.'
ports:
  - vendor/filament/filament/src/Resources/Pages/ListRecords.php
owns:
  - packages/panels/src/Resources/Pages/ListRecords.php
  - packages/panels/templates/partials/Page/table.html.twig
---
# ListRecords (panels)

`Sylament\Panels\Resources\Pages\ListRecords` extends the resource-page base [`Resources\Pages\Page`](resource-pages.md) and implements tables' `InteractsWithTable`.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`use HasTable`](../../../packages/panels/src/Resources/Pages/ListRecords.php), aliasing `makeTable` as `makeBaseTable` | `use InteractsWithTable { makeTable as makeBaseTable; }` | done | — | [semantics](#the-page-composes-one-host-trait-and-inherits-the-other-two) |
| [`use HasTabs`](../../../packages/panels/src/Resources/Concerns/HasTabs.php) | the same insert | done | — | [has-tabs.md](has-tabs.md) |
| [`$template`](../../../packages/panels/src/Resources/Pages/ListRecords.php) and [`partials/Page/table.html.twig`](../../../packages/panels/templates/partials/Page/table.html.twig) | `ListRecords::content()`'s schema, with no view of its own | done | — | [semantics](#the-template-is-required-and-extends-the-chrome) · [semantics](#sy_render_table-reads-this-so-the-variant-extends-the-chrome-rather-than-wrapping-it) |
| [`mount()`](../../../packages/panels/src/Resources/Pages/ListRecords.php), taking `$parentRecords` | [`ListRecords::mount()`](../../../vendor/filament/filament/src/Resources/Pages/ListRecords.php) | done | — | [nested-resources.md](nested-resources.md) |
| [`authorizeAccess()`](../../../packages/panels/src/Resources/Pages/Page.php), the resource page's empty hook | `ListRecords::authorizeAccess()` | done | — | [resource-pages.md](resource-pages.md#a-resource-pages-check-asks-the-404s-the-resource-the-parents-the-gate-and-the-hook-in-one-order) |
| [`table()`](../../../packages/panels/src/Resources/Pages/ListRecords.php) | `ListRecords::table()`, `makeTable()`'s query and label stamps, `Resource::configureTable()` | done | — | [diverges](#the-list-pages-table-is-stamped-query-first-and-resource-last) |
| [`makeTable()`](../../../packages/panels/src/Resources/Pages/ListRecords.php), the row-click seeding | `makeTable()`'s `recordAction()` / `recordUrl()` closures | done | — | [diverges](#the-row-click-falls-through-to-the-resources-own-view-or-edit-page) |
| [`getTableUrlMapping()`](../../../packages/panels/src/Resources/Pages/ListRecords.php) | the page's `#[Url]` properties | done | — | [diverges](#the-query-string-binding-is-one-hook-and-reordering-stays-unbound) |
| [`getTitle()`](../../../packages/panels/src/Resources/Pages/ListRecords.php) | `ListRecords::getTitle()` | done | — | [semantics](#gettitle-runs-before-the-page-mounts) |
| [`getBreadcrumb()`](../../../packages/panels/src/Resources/Pages/ListRecords.php) | `ListRecords::getBreadcrumb()` | done | — | [diverges](#getbreadcrumb-narrows-to-string-because-its-fallback-is-never-null) |
| [`form()` / `infolist()`](../../../packages/panels/src/Resources/Pages/ListRecords.php) | the same two | done | — | [semantics](#a-page-with-only-an-index-still-gets-every-record-action-as-a-modal) · [diverges](#a-client-cannot-name-the-pages-form-or-infolist) |
| [`getDefaultActionSchemaResolver()`](../../../packages/panels/src/Resources/Pages/ListRecords.php) | `ListRecords::getDefaultActionSchemaResolver()` | done | — | [diverges](#a-modals-schema-keeps-the-resource-forms-own-column-count) |
| [`getMountedActionSchemaRecord()`](../../../packages/panels/src/Resources/Pages/ListRecords.php) | `ListRecords::getMountedActionSchemaModel()` | done | — | [renames.md](../renames.md#renames) |
| [`getDefaultActionRecordTitle()`](../../../packages/panels/src/Resources/Pages/ListRecords.php) | `InteractsWithActions::getDefaultActionRecordTitle()`, which `ListRecords` leaves at `null` | done | — | [diverges](#a-header-actions-record-title-comes-from-the-resource) |
| [`getPageClasses()`](../../../packages/panels/src/Resources/Pages/ListRecords.php) | `ListRecords::getPageClasses()` | done | — | [custom-pages.md](custom-pages.md#getpageclasses-is-the-only-source-of-a-per-page-root-class) |
| `getSubNavigation()`, the cluster arm | `ListRecords::getSubNavigation()` | skipped | — | [diverges](has-sub-navigation.md#the-cluster-arms-are-not-ported-so-the-resource-page-hard-override-is-moot) |
| `content()`: the tabs and the `EmbeddedTable` | `ListRecords::content()` | blocked | schemas' `EmbeddedTable` | [detail](#content-waits-on-embeddedtable) |
| The table's render-hook positions (`RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE`, `_AFTER`) | the `RenderHook` pair in `ListRecords::content()` | done | — | [semantics](#the-table-variant-renders-its-pages-table-positions-around-the-table) |
| `getTableQuery()` / `getPluralModelLabel()` | the two deprecated seeding hooks | skipped | — | [diverges](#the-deprecated-seeding-hooks-are-not-ported) |

## Blocks

[`partials/Page/table.html.twig`](../../../packages/panels/templates/partials/Page/table.html.twig) fills the chrome's `page_content` ([custom-pages.md](custom-pages.md)) and declares two blocks inside it, for the list page and the related-records page alike.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `page_tabs` | [`partials/Page/table.html.twig`](../../../packages/panels/templates/partials/Page/table.html.twig) | the tabs strip | `sy_render_component(this.getTabsSchema)` inside `{% if tabs is not empty %}` | no |
| `page_table` | [`partials/Page/table.html.twig`](../../../packages/panels/templates/partials/Page/table.html.twig) | the table | `sy_render_table()` | no |

## Details

### `content()` waits on `EmbeddedTable`

Filament's `content()` places the tabs component, the `RESOURCE_PAGES_LIST_RECORDS_TABLE_BEFORE` and `_AFTER` render hooks and an `EmbeddedTable` in one schema.
Schemas has no `EmbeddedTable`, so the [table variant](#the-template-is-required-and-extends-the-chrome) renders the strip, the [two render-hook positions](#the-table-variant-renders-its-pages-table-positions-around-the-table) and the table directly.

## Semantics

### The page composes one host trait and inherits the other two

`ListRecords` composes tables' `HasTable` and its own `HasTabs`; actions' `HasActions` and schemas' `HasSchemas` sit on the plain [`Pages\Page`](page.md) base and are inherited, as is `DefaultActionTrait`.
Re-`use`ing either host trait here would not merely be redundant, because a trait on the leaf outranks an inherited method: the actions one would shadow the resource base's `getDefaultActionUrl()` with the trait's null default, and the schemas one would shadow the page base's empty `schemas()` with the trait's `['schema']` and [500 on the first dehydrate](custom-pages.md#the-empty-discovery-list-is-mandatory-and-so-is-its-removal-from-every-leaf).
The page is a schema host only so [`getTableFiltersForm()`](../tables/has-table.md) has somewhere to live.
The `makeTable` alias is Filament's, and it is what lets the page's `makeTable()` override call the original.

### The template is required, and extends the chrome

`$template` points at [`@SylamentPanels/partials/Page/table.html.twig`](../../../packages/panels/templates/partials/Page/table.html.twig), which `ManageRelatedRecords` names too.
It is **required**: `Page::getTemplate()` otherwise falls back to the base chrome, whose `page_content` block renders `sy_render_schema('content')` — empty on a list page — so the page would render a heading with no table and no error anywhere.
The variant `{% extends %}` the chrome and fills only `{% block page_content %}`, with the tabs strip and `{{ sy_render_table() }}` in [their own blocks](#blocks), so the page root, the header and the actions outlet are [the chrome's](custom-pages.md#the-block-contract-is-the-page-bodys-public-api).
It [presumes a tabs host and a table host](form-actions.md#the-table-variant-presumes-two-things-of-its-page-and-guards-neither).

### `sy_render_table()` reads `this`, so the variant extends the chrome rather than wrapping it

`sy_render_table()` takes no arguments and reads `this` out of the Twig context, requiring it to be an `InteractsWithTable`.
A page template has `this`, but a `<twig:>` component nested inside one has its *own*, so a table wrapped in another component must be captured with `{% set table %}…{% endset %}` where `this` is still the page.
A template that `{% extends %}` the chrome is still the page's own frame, so `this` is the page inside an overridden block.
The same holds for the `Modals` outlet the chrome places, which resolves its host by walking ux-twig-component's `ComponentStack`, and is why [a child template must never add a second](../actions/modals.md#there-is-no-single-render-guard).
The template is a `partials/` file, not a `components/` one: it is rendered from PHP through `template_from_method`, and a `<twig:>` invocation would find no `this`.

### The table variant renders its page's table positions around the table

The table variant renders `panels::resource.pages.list-records.table.before` and `.after` around the `page_table` block on a list page, and `panels::resource.pages.manage-related-records.table.before` and `.after` on a [related-records page](manage-related-records.md), after the tabs strip, each passing `this.getRenderHookScopes`, where Filament's two pages place their `RenderHook` pairs in `content()`.
Both pages render the one variant, and the scan of render-hook names reads only string literals, so the variant holds all four names and picks the pair through [`HasTabs`](has-tabs.md)' `managesRelatedRecords()`, which answers `false` and which `ManageRelatedRecords` overrides to answer `true`.
A custom page pointing `$template` at the variant [is a tabs host](form-actions.md#the-table-variant-presumes-two-things-of-its-page-and-guards-neither), so it renders the list page's pair unless it overrides the getter.

### `getTitle()` runs before the page mounts

`getTitle()` is `static::$title ?? $resource->getTitleCasePluralRecordLabel()`, Filament's with the static hop replaced by the instance one.
[`PageController`](routing.md) reads it off the un-mounted locator instance for the document `<title>`, so it must not depend on mounted state; the plural label does not.

### A page with only an index still gets every record action as a modal

A resource that registers only an `index` page still gets every prebuilt record action — that *is* what Filament calls a simple resource, the absence of registered pages rather than a feature.
The URL hook answers null, the action mounts, and the schema inside the modal comes from `getDefaultActionSchemaResolver(Action)`: a `CreateAction` or `EditAction` takes `$this->form(...)`, a `ViewAction` `$this->infolist($this->form($schema))`, each over the seeded schema untouched ([the column count](#a-modals-schema-keeps-the-resource-forms-own-column-count)).
`form(Schema)` and `infolist(Schema)` are public delegations to the resource that exist **for that resolver** and are deliberately not added to `schemas()`, which stays `[]`: `getHydratedSchemaNames()` (`schemas()` plus `content` on a page) is the de/hydration walk, and a modal's schema is built per mount by [the actions host](../actions/has-actions.md#the-per-mount-schema-is-seeded-with-the-actions-record-and-the-dotted-operation), never persisted with the page.
A header action's modal is seeded with the resource's record class by the resource-page base's `getDefaultActionRecordClass()`, and a row action's with the row from the table frame, so no frame a list page builds asks `getMountedActionSchemaRecord()`.
The override answers the resource's record **class**, as Filament's `getMountedActionSchemaModel()` answers its model, for the one frame [the seed chain](create-record.md#the-mounted-schemas-record-answers-for-the-top-frame-and-depends-on-the-seeds-laziness) hands it: an action a schema component owns that carries neither a record nor a class, which no list page's schema holds.

### A list page has no Create button until it declares one

`getHeaderActions()` is empty by default, and that is parity: Filament has no framework-level Create button either — its `make:filament-resource` generator writes `CreateAction::make()` into the generated list page.
`make:sylament-resource` does the same ([makers.md](makers.md#a-resource-embeds-its-form-and-table-and-its-pages-are-live-components)), and a list page written by hand lists `CreateAction::make()` in its own `getHeaderActions()`.

## Divergences

### The list page's table is stamped query-first and resource-last

Filament's `ListRecords::makeTable()` is one chain (base table, query, parent scoping, active tab, labels, `recordAction`, `recordUrl`, then `static::getResource()::configureTable($table)`), and its own `table()` is a no-op passthrough that `makeTable()` never calls.
Ours stamps the query and the labels in `table()` and hands the table to the resource in the same statement:

```php
$resource = $this->getResourceInstance();
$parentRecord = $this->getParentRecord();

return $resource->table($table
    ->query($parentRecord === null
        ? $resource->getRecordQuery(...)
        : fn (): QueryBuilder => $resource->getParentScopedRecordQuery($parentRecord))
    ->recordLabel($resource->getRecordLabel(...))
    ->pluralRecordLabel($resource->getPluralRecordLabel(...))
    ->recordTitleAttribute($resource->getRecordTitleAttribute(...))
    ->recordTitle($resource->getRecordTitle(...))
    ->authorizeReorder(static fn(): bool => $resource->getReorderAuthorizationResponse()->isGranted));
```

The **ordering** is what carries over: the query and the labels are stamped before the resource sees the table, so `Resource::table()` can override any of them (`->query()` again, `->modifyQueryUsing()`, `->recordLabel()`), and the resource's configuration is applied last so it wins.
A list page hanging under a parent record is seeded with [the resource's own record query narrowed to that parent](nested-resources.md) under the same root alias, so nothing else in the stamp changes.
The four label setters are Filament's `configureTable()` stamp, arriving here rather than on `Resource` because ours is an instance seam and Filament's is a static one; they are passed as first-class callables, so the table evaluates each only if it reads it.
`recordTitle()` is the one that looks redundant beside the attribute already stamped and is not: `Resource::getRecordTitle()` is overridable, and without the stamp the table would read the raw attribute through its own accessor and the override would never reach a row action.
What they buy is the whole [record-title chain](../actions/action.md#a-table-bound-action-titles-and-labels-through-its-table) for row actions — a `ViewAction`'s heading reads the record, and the empty state reads *"No articles"* rather than *"No records"*.
The rest of `configureTable()`'s stamp, `authorizeReorder()`, takes a closure over the resource's reorder response, [where Filament's calls `canReorder()`](resource.md#every-can-override-denies-on-the-response-methods-path), so the table asks `reorder` only when it is reorderable, and a resource whose `table()` calls `authorizeReorder()` replaces it, as Filament's does.

The query is a `Closure` rather than the builder, so `getRecordQuery()` runs at the table's first `getBaseQuery()` — after configuration, memoized for the request — instead of at page construction.

The consequence for a subclass: a `ListRecords` that overrides `table()` **must** call `parent::table($table)`, because that statement is the only place the query stamp and the resource's own `table()` are applied.
Filament's `table()` is a passthrough its `makeTable()` ignores, so overriding it there costs nothing; overriding it here without the `parent::` call yields a table with no data source and none of the resource's columns or actions.
It fails loudly rather than subtly — tables refuses a table with neither `records()`, `query()` nor `relationship()` — so this is a note about *where* the failure comes from, not a trap that ships a broken page.

### The row click falls through to the resource's own view or edit page

The seeding sits in `makeTable()` rather than in `table()`: `getTable()` runs `table()` over what `makeTable()` built, so seeding first means the resource's own `recordUrl()` still wins, which is the same precedence as the stamp above read from the other end.
Both closures walk `['view', 'edit']` against the table's own action set: `recordAction()` returns the first action that is visible and carries **no** URL (a URL'd action is a link, not a click target), and `recordUrl()` returns the first visible action's URL.
Where neither answers — the usual case, since a resource declares its row actions as page links — `recordUrl()` falls through to `$resource->getUrl('view' | 'edit', [...$this->parentRecords, 'record' => $record])` for the first of the two pages the resource registers and the user may open, which is what makes a plain list's rows clickable with nothing declared at all.
That hop is Filament's, its `canView()` and `canEdit()` gates included: a page links the row only when its own question allows the row's record, so a row the user may neither view nor edit links nowhere, and each such row asks up to two questions of the voters on every render.
It is the list page's alone: the [relationship-table tier](interacts-with-relationship-table.md#both-seeding-probes-clone-the-action-where-vendor-clones-in-one-of-four) shares the two action probes and stops there, because a related record's page is reached through its `getDefaultActionUrl()` instead.

`recordUrl()` is stamped only `if (! $table->hasCustomRecordUrl())`, Filament's own guard, so a resource that sets one keeps it; `recordAction()` is stamped unconditionally, because Filament has no such predicate for it either.

### The query-string binding is one hook, and `reordering` stays unbound

Filament binds seven names on this page: six `#[Url]` properties (`reordering`, `filters`, `grouping`, `search`, `sort`, `tab`) plus `page`, which rides Livewire's pagination binding rather than that attribute.
Ours overrides [`getTableUrlMapping()`](../tables/has-table.md#the-url-binding-is-a-per-prop-liveprop-modifier-opted-into-by-the-page) to map six of them — `page` (prefixed by the host's query-string identifier), `sort`, `search`, `filters`, [`grouping`](../tables/grouping.md) and `tab` — in one method.
`reordering` is [deliberately unbound](../tables/has-table.md#the-url-binding-is-a-per-prop-liveprop-modifier-opted-into-by-the-page).

### `getBreadcrumb()` narrows to `string`, because its fallback is never null

Filament types the return `?string`; ours is `string`, because the fallback, the `List` message [read from the catalogue](create-record.md#the-pages-texts-are-read-from-the-sylament-panels-catalogue-under-filaments-key-paths), is never null.

### A header action's record title comes from the resource

Filament's `ListRecords` leaves `getDefaultActionRecordTitle()` at `InteractsWithActions`' `null`, so an action without a table falls back to its record label.
Ours answers `Resource::getRecordTitle($record)` when the action holds an object record and the resource declares a `$recordTitleAttribute`, and `null` otherwise, handing `Action::getRecordTitle()` back its record-label fallback.
A **row** action never reaches the hook: `table()` stamps the resource's title onto the table, and `Action::getRecordTitle()` asks the table before the host, so the hook serves only the page's own header actions, which carry no table.
The record pages' overrides are the sibling shape: they read their own record.

### The deprecated seeding hooks are not ported

Filament deprecates `getTableQuery()` and `getPluralModelLabel()` on this page, pointing to an override of `table()` instead, which is the seam the port's stamp already runs through.

### A client cannot name the page's form or infolist

`form()` and `infolist()` exist here for the modals, so the page answers `isSchemaReachable()` with `false` for both ([the gate](../schemas/interacts-with-schemas.md#a-client-can-name-only-the-schemas-a-host-shows)).
A subclass that draws the form itself lists `form` in `schemas()`, and its actions run again.
The testing helpers follow: [a page tests its `form` schema when it resolves one](page.md#a-page-tests-its-form-schema-by-default-else-its-content-whatever-it-declares), so a list page tests its `content`, where Filament's tests `form`.

### A modal's schema keeps the resource form's own column count

Filament's resource pages force a two-column grid onto every modal schema they resolve: `ListRecords`, `EditRecord` and `ViewRecord` each build `$schema->hasCustomColumns() ? $schema : $schema->columns(2)` before handing it to the resource's `form()`, and the full-page `defaultForm()` does the same with an inline-labels arm (`ListRecords::infolist()`, `EditRecord` and `ViewRecord` in `vendor/filament/filament/src/Resources/Pages/`; the inline-labels arm in `CreateRecord` and `EditRecord`).
The port's resolvers pass the seeded schema through untouched — the list page's, which carries both actions on one arm, reads:

```php
// ListRecords::getDefaultActionSchemaResolver()
$action instanceof CreateAction, $action instanceof EditAction => $this->form(...),
```

(the arrow function collapses to a first-class callable once the wrapper is gone — the schema still arrives by name, `HasSchema::getSchema()` injecting `$schema` along with `form` and `infolist`).
The edit page's own `EditAction` does not take this arm: it embeds [the page's own form](edit-record.md#the-edit-pages-own-edit-modal-is-the-page-form-itself), already configured, leaving the create and view arms to it.

The `hasCustomColumns()` guard reads as "the *action* may override it", but the schema it guards is the blank one the host seeds per mount — a resource form is configured **inside** `Resource::form()`, one call later, so the guard can never see what the resource itself set.
The result is that a resource whose `form()` declares a single-column layout renders one way on its own create/edit page and two-up in a modal, for no reason a reader of that form can find.
Dropping the default makes the resource form the only thing that decides, and a page or action that wants the two-column grid still says `$schema->columns(2)` — the same call Filament makes, moved to where its intent is visible.

The full-page arms need no equivalent decision: `defaultForm()` is not ported — `CreateRecord::form()` and `EditRecord::form()` stamp a state path, a record and an operation and hand the schema to the resource — so a page form already renders exactly what the resource declared, and this only aligns the modal with it.
