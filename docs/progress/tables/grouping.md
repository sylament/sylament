---
description: 'Record grouping: the `Group` value object, the table and host grouping settings and state, and the selector and group header row that render them.'
ports:
  - vendor/filament/tables/src/Grouping/Group.php
  - vendor/filament/tables/src/Grouping/Concerns/BelongsToTable.php
  - vendor/filament/tables/src/Table/Concerns/CanGroupRecords.php
  - vendor/filament/tables/src/Concerns/CanGroupRecords.php
  - vendor/filament/tables/src/Concerns/InteractsWithTable.php
  - vendor/filament/tables/src/Concerns/CanSortRecords.php
  - vendor/filament/tables/src/Concerns/HasRecords.php
  - vendor/filament/tables/src/Table/Concerns/CanPaginateRecords.php
  - vendor/filament/filament/src/Resources/Pages/ListRecords.php
  - vendor/filament/filament/src/Resources/Pages/ManageRelatedRecords.php
  - vendor/filament/tables/src/Table/Concerns/HasRecords.php
  - vendor/filament/tables/resources/js/components/table.js
  - vendor/filament/tables/resources/js/components/sort-and-grouping.js
  - vendor/filament/tables/resources/css/row.css
  - vendor/filament/tables/resources/css/cell.css
  - vendor/filament/tables/resources/css/container.css
  - vendor/filament/tables/resources/css/group-header.css
owns:
  - packages/tables/assets/src/styles/components/grouping.css
  - packages/tables/src/Concerns/CanGroupRecords.php
  - packages/tables/src/Grouping/
  - packages/tables/src/Table/Concerns/CanGroupRecords.php
---
# Grouping (tables)

Records gathered under headings: which value a row is keyed by, how that key reads as a heading, how the query is ordered and narrowed by it, and the chrome that lets a user choose between the ways a table offers.
Like the [column manager](column-manager.md) it spans every layer of the package: [`Sylament\Tables\Grouping\Group`](../../../packages/tables/src/Grouping/Group.php) is the value object (with `Grouping\Concerns\BelongsToTable` folded in), [`Table\Concerns\CanGroupRecords`](../../../packages/tables/src/Table/Concerns/CanGroupRecords.php) carries the settings and the toolbar trigger, [`Concerns\CanGroupRecords`](../../../packages/tables/src/Concerns/CanGroupRecords.php) carries the state on the host and the query pipeline, [`Concerns\HasBulkActions`](../../../packages/tables/src/Concerns/HasBulkActions.php) enumerates one group's selectable keys, the [table partial](../../../packages/tables/templates/partials/Table/index.html.twig) renders the selector, the group header row and its checkbox, the [`table` controller](../../../packages/tables/assets/src/controllers/table_controller.ts) owns collapse and the group tick, and [`grouping.css`](../../../packages/tables/assets/src/styles/components/grouping.css) skins all of it.

The summaries that hang off a group boundary are tracked in [`summarizer.md`](summarizer.md); the per-group summary row is the only thing the [boundary map](#the-group-boundaries-are-one-php-map-rather-than-loop-carried-template-state) computes a trailing answer for.
The grouped selection, `getGroupedSelectableTableRecordKeys()` and the group checkbox, has its row in [`host-has-bulk-actions.md`](host-has-bulk-actions.md#surface), and `selectGroupsOnly()` has its row in [`has-actions.md`](has-actions.md#surface).

Two traits named `CanGroupRecords` are in play, one per tier, and two classes named `Group`: this one and [`Sylament\Schemas\Components\Group`](../schemas/group.md), the layout component.
Read the **import**, never the bare `use`.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Group::make()` / `id()` / `getId()` / `column()` / `getColumn()`](../../../packages/tables/src/Grouping/Group.php) | [`Grouping\Group`](../../../vendor/filament/tables/src/Grouping/Group.php) | done | — | [diverges](#a-blank-id-and-an-id-carrying-a-colon-are-both-refused-by-name) |
| [`label()` / `getLabel()`](../../../packages/tables/src/Grouping/Group.php) | [`Grouping\Group::getLabel()`](../../../vendor/filament/tables/src/Grouping/Group.php) | done | — | [semantics](column.md#the-default-label-reads-the-second-to-last-dotted-segment) · [diverges](#a-groups-label-title-and-description-may-be-messages-and-the-boundaries-compare-the-translated-titles) · [translations.md](../translations.md#symfonys-kebab-and-title-differ-from-laravels-on-acronyms-a-leading-separator-and-hyphens) |
| [`collapsible()` / `isCollapsible()`, `date()` / `isDate()`, `titlePrefixedWithLabel()` / `isTitlePrefixedWithLabel()`](../../../packages/tables/src/Grouping/Group.php) | [`Grouping\Group`](../../../vendor/filament/tables/src/Grouping/Group.php) | done | — | [semantics](#the-groups-three-flags-are-plain-bools-where-the-tables-are-closure-evaluable) |
| [`getKeyFromRecordUsing()` / `getKey()` / `getStringKey()`](../../../packages/tables/src/Grouping/Group.php) | [`Grouping\Group`](../../../vendor/filament/tables/src/Grouping/Group.php) | done | — | [diverges](#a-value-that-cannot-name-a-group-answers-null-rather-than-failing) |
| [`getTitleFromRecordUsing()` / `getTitle()`](../../../packages/tables/src/Grouping/Group.php) | [`Grouping\Group::getTitle()`](../../../vendor/filament/tables/src/Grouping/Group.php) | done | — | [semantics](#the-title-cache-is-keyed-by-string-key-and-bypassed-under-a-title-closure) · [diverges](#a-groups-label-title-and-description-may-be-messages-and-the-boundaries-compare-the-translated-titles) |
| [`getDescriptionFromRecordUsing()` / `getDescription()`](../../../packages/tables/src/Grouping/Group.php) | [`Grouping\Group::getDescription()`](../../../vendor/filament/tables/src/Grouping/Group.php) | done | — | [diverges](#a-groups-label-title-and-description-may-be-messages-and-the-boundaries-compare-the-translated-titles) |
| `getDescriptionUsing()` | [`Grouping\Group`](../../../vendor/filament/tables/src/Grouping/Group.php) | skipped | — | [deprecated for `getDescriptionFromRecordUsing()`](../renames.md#a-deprecated-filament-member-is-not-ported) |
| [`orderQuery()` / `orderQueryUsing()`](../../../packages/tables/src/Grouping/Group.php) | [`Grouping\Group`](../../../vendor/filament/tables/src/Grouping/Group.php) | done | — | [semantics](#the-group-order-is-appended-first-so-every-later-sort-breaks-ties-inside-a-group) · [semantics](#a-to-many-group-path-is-refused-when-the-groups-are-ordered) · [has-query.md](has-query.md#a-relation-sort-joins-where-filaments-orders-by-a-correlated-subquery) |
| [`scopeQuery()` / `scopeQueryUsing()` / `scopeQueryByKey()` / `scopeQueryByKeyUsing()`](../../../packages/tables/src/Grouping/Group.php) | [`Grouping\Group`](../../../vendor/filament/tables/src/Grouping/Group.php) | done | — | [semantics](#the-blank-key-is-one-is-null-over-the-left-join-the-set-filaments-orwheredoesnthave-pair-selects) · [semantics](#a-blank-string-groups-with-null-and-the-groups-query-selects-only-the-nulls) · [diverges](#a-scopequerybykeyusing-return-is-honored-on-both-paths-where-filament-drops-it-through-scopequery) · [diverges](#a-computed-key-the-default-scope-cannot-find-is-refused-where-the-scope-runs) · [semantics](#a-date-group-is-a-half-open-day-range-bound-with-the-fields-own-type) |
| [`applyEagerLoading()`](../../../packages/tables/src/Grouping/Group.php) | [`Grouping\Group::applyEagerLoading()`](../../../vendor/filament/tables/src/Grouping/Group.php) | done | — | [interacts-with-table-query.md](interacts-with-table-query.md#surface) |
| `groupQuery()` / `groupQueryUsing()` | [`Grouping\Group::groupQuery()`](../../../vendor/filament/tables/src/Grouping/Group.php) | skipped | — | [diverges](#groupquery-is-superseded-by-the-per-group-scoped-query) |
| `getRelationship()` / `getRelationshipName()` / `getRelationshipAttribute()` | [`Grouping\Group`](../../../vendor/filament/tables/src/Grouping/Group.php) | skipped | — | [diverges](column.md#relationship-traversal-ships-as-a-value-walk-a-side-store-and-one-kept-member) |
| [`Grouping\Concerns\BelongsToTable`: `table()` / `getTable()` / `getLiveComponent()`](../../../packages/tables/src/Grouping/Concerns/BelongsToTable.php) | [`Grouping/Concerns/BelongsToTable.php`](../../../vendor/filament/tables/src/Grouping/Concerns/BelongsToTable.php) | done | — | [diverges](#an-unmounted-group-names-itself-in-a-logicexception) |
| [`groups()` / `getGroups()` / `getGroup()`](../../../packages/tables/src/Table/Concerns/CanGroupRecords.php) | [`Table\Concerns\CanGroupRecords`](../../../vendor/filament/tables/src/Table/Concerns/CanGroupRecords.php) | done | — | — |
| [`defaultGroup()` / `getDefaultGroup()` / `isDefaultGroupSelectable()`](../../../packages/tables/src/Table/Concerns/CanGroupRecords.php) | [`Table\Concerns\CanGroupRecords`](../../../vendor/filament/tables/src/Table/Concerns/CanGroupRecords.php) | done | — | [semantics](#a-selectable-default-is-seeded-into-the-property-and-a-non-selectable-one-is-resolved-on-every-read) · [diverges](#a-default-group-instance-that-groups-also-offers-is-refused-unless-it-is-the-offered-instance) |
| `defaultGroup()`'s `$direction` + `getDefaultGroupDirection()` | [`Table\Concerns\CanGroupRecords::getDefaultGroupDirection()`](../../../vendor/filament/tables/src/Table/Concerns/CanGroupRecords.php) | todo | — | [detail](#a-default-group-has-no-declared-direction) |
| `persistGroupInSession()` / `persistsGroupInSession()` + `getTableGroupingSessionKey()` and the session arms of the write and the mount | [`Table\Concerns\CanGroupRecords::persistGroupInSession()`](../../../vendor/filament/tables/src/Table/Concerns/CanGroupRecords.php), [`Concerns\CanGroupRecords::getTableGroupingSessionKey()`](../../../vendor/filament/tables/src/Concerns/CanGroupRecords.php) | todo | — | [detail](#a-grouping-persists-in-no-session) |
| [`getGrouping()` / `groupsOnly()` / `isGroupsOnly()`](../../../packages/tables/src/Table/Concerns/CanGroupRecords.php) | [`Table\Concerns\CanGroupRecords`](../../../vendor/filament/tables/src/Table/Concerns/CanGroupRecords.php) | done | — | [semantics](#three-php-gates-of-groupsonly-are-unconditional-where-the-templates-are-not) |
| [`groupingSettingsInDropdownOnDesktop()` / `groupingSettingsHidden()` / `groupingDirectionSettingHidden()` / `collapsedGroupsByDefault()` and their four getters](../../../packages/tables/src/Table/Concerns/CanGroupRecords.php) | [`Table\Concerns\CanGroupRecords`](../../../vendor/filament/tables/src/Table/Concerns/CanGroupRecords.php) | done | — | — |
| `groupsInDropdownOnDesktop()` | [`Table\Concerns\CanGroupRecords`](../../../vendor/filament/tables/src/Table/Concerns/CanGroupRecords.php) | skipped | — | [deprecated for `groupingSettingsInDropdownOnDesktop()`](../renames.md#a-deprecated-filament-member-is-not-ported) |
| [`groupRecordsTriggerAction()` / `getGroupRecordsTriggerAction()` + `resolveIcon()` and `ACTIONS_GROUP`](../../../packages/tables/src/Table/Concerns/CanGroupRecords.php) | [`Table\Concerns\CanGroupRecords::getGroupRecordsTriggerAction()`](../../../vendor/filament/tables/src/Table/Concerns/CanGroupRecords.php) | done | — | [diverges](#the-trigger-drops-vendors-force-enabled-stamp) · [semantics](column-manager.md#a-tables-own-actions-answer-authorizetrue-whatever-the-hosts-default) · [tables-bundle.md](tables-bundle.md#an-alias-lands-with-the-component-that-reads-it) |
| [`$tableGrouping` + `dehydrateTableGrouping()` + `modifyTableGroupingProp()`](../../../packages/tables/src/Concerns/CanGroupRecords.php) | [`Concerns\CanGroupRecords::$tableGrouping`](../../../vendor/filament/tables/src/Concerns/CanGroupRecords.php) | done | — | [host-can-paginate-records.md](host-can-paginate-records.md#the-writable-props-dehydrate-in-their-elements-wire-vocabulary) · [semantics](#the-state-is-one-non-writable-scalar-and-its-getter-is-what-forces-dehydratewith) |
| [`groupTable()`, the live action both selects write through](../../../packages/tables/src/Concerns/CanGroupRecords.php) | [`Concerns\CanGroupRecords::updatedTableGrouping()`](../../../vendor/filament/tables/src/Concerns/CanGroupRecords.php) | done | — | [diverges](#a-grouping-change-resets-the-page-and-flushes-the-record-cache) |
| `updatedTableGroupColumn()` | [`Concerns\CanGroupRecords`](../../../vendor/filament/tables/src/Concerns/CanGroupRecords.php) | skipped | — | [deprecated for `updatedTableGrouping()`](../renames.md#a-deprecated-filament-member-is-not-ported) |
| [`mountTableGrouping()`, the `#[PostMount(priority: 2)]` heal and seed](../../../packages/tables/src/Concerns/CanGroupRecords.php) | [`InteractsWithTable::bootedInteractsWithTable()`](../../../vendor/filament/tables/src/Concerns/InteractsWithTable.php) | done | — | [diverges](#the-mount-clears-a-grouping-the-table-does-not-offer-before-it-seeds-the-default) |
| [`getTableGrouping()` / `getTableGroupingColumn()` / `getTableGroupingDirection()`](../../../packages/tables/src/Concerns/CanGroupRecords.php) | [`Concerns\CanGroupRecords`](../../../vendor/filament/tables/src/Concerns/CanGroupRecords.php) | done | — | [semantics](#a-null-direction-is-not-ungrouped) · [interacts-with-table.md](interacts-with-table.md#a-member-is-on-the-contract-when-something-outside-the-host-trait-calls-it) |
| [`applyGroupingToTableQuery()`, the eager load and the order, ahead of every sort](../../../packages/tables/src/Concerns/CanGroupRecords.php) | [`Concerns\CanGroupRecords::applyGroupingToTableQuery()`](../../../vendor/filament/tables/src/Concerns/CanGroupRecords.php), [`Concerns\HasRecords::getFilteredSortedTableQuery()`](../../../vendor/filament/tables/src/Concerns/HasRecords.php) | done | — | [semantics](#the-group-order-is-appended-first-so-every-later-sort-breaks-ties-inside-a-group) · [semantics](#a-records-table-groups-in-php-and-is-re-ordered-by-nobody) |
| [`getTableRecordGroupBoundaries()`, the per-record map the partial reads](../../../packages/tables/src/Concerns/CanGroupRecords.php) | [`HasRecords.php`'s `$previousRecordGroup*` trackers](../../../vendor/filament/tables/src/Table/Concerns/HasRecords.php) | done | — | [diverges](#the-group-boundaries-are-one-php-map-rather-than-loop-carried-template-state) · [semantics](#the-boundary-map-is-keyed-the-way-the-record-array-is) |
| The four `groupsOnly()` PHP gates: the sort, the eager-load loop, the aggregate batch and `isPaginated()` | [`Concerns\CanSortRecords`](../../../vendor/filament/tables/src/Concerns/CanSortRecords.php), [`Concerns\HasRecords`](../../../vendor/filament/tables/src/Concerns/HasRecords.php), [`Table\Concerns\CanPaginateRecords`](../../../vendor/filament/tables/src/Table/Concerns/CanPaginateRecords.php) | done | — | [diverges](#the-aggregate-batch-is-skipped-under-groupsonly-where-filament-still-fires-it) · [semantics](#groupsonly-hydrates-every-record-to-find-its-groups) · [has-table.md](has-table.md#eager-loading-runs-over-the-visible-columns-on-the-page-clone-alone) |
| [The `grouping` URL bind, one `UrlMapping` arm on each routed page](../../../packages/panels/src/Resources/Pages/ListRecords.php) | [`#[Url(as: 'grouping')]` on `ListRecords`](../../../vendor/filament/filament/src/Resources/Pages/ListRecords.php) and on [`ManageRelatedRecords`](../../../vendor/filament/filament/src/Resources/Pages/ManageRelatedRecords.php) | done | — | [has-table.md](has-table.md#the-url-binding-is-a-per-prop-liveprop-modifier-opted-into-by-the-page) · [manage-related-records.md](../panels/manage-related-records.md) |
| [The toolbar selector: the trigger, its dropdown copy and the inline one](../../../packages/tables/templates/partials/Table/index.html.twig) + [`grouping.css`](../../../packages/tables/assets/src/styles/components/grouping.css) | [`CanGroupRecords.php`'s `fi-ta-grouping-settings`](../../../vendor/filament/tables/src/Table/Concerns/CanGroupRecords.php), [`container.css`](../../../vendor/filament/tables/resources/css/container.css) | done | — | [diverges](#the-selectors-two-copies-swap-in-css-rather-than-with-a-utility-class) · [semantics](#the-direction-field-hides-on-the-raw-property-not-on-the-resolved-group) |
| [The group header row: its id, its colspan, the heading, the description and the collapse button](../../../packages/tables/templates/partials/Table/index.html.twig) | [`CanGroupRecords.php`'s `fi-ta-group-header-row`](../../../vendor/filament/tables/src/Table/Concerns/CanGroupRecords.php), [`row.css`](../../../vendor/filament/tables/resources/css/row.css), [`group-header.css`](../../../vendor/filament/tables/resources/css/group-header.css) | in progress | — | [detail](#an-empty-group-header-row-is-not-hidden-from-assistive-technology) · [diverges](#the-collapse-button-is-a-real-button-with-a-handler-of-its-own) · [diverges](#the-key-segment-of-every-id-this-row-mints-is-percent-encoded) · [diverges](#the-header-rows-colspan-is-read-off-the-thead-and-corrects-vendors-trailing-one-off) · [diverges](#a-groups-label-title-and-description-may-be-messages-and-the-boundaries-compare-the-translated-titles) |
| A date group's title in the request's locale | [`Group.php`](../../../vendor/filament/tables/src/Grouping/Group.php) (`translatedFormat()`) | blocked | locale-aware formatting | [can-format-state.md](../support/can-format-state.md#dates-and-relative-times-read-in-english-only) |
| [The collapse state and the group tick: `toggleGroup()`, `group()`, `toggleGroupRecords()` and the two repaint blocks](../../../packages/tables/assets/src/controllers/table_controller.ts) | [`table.js`'s `toggleCollapseGroup()` / `isGroupCollapsed()` / `resetCollapsedGroups()`](../../../vendor/filament/tables/resources/js/components/table.js) | done | — | [diverges](#the-server-paints-the-collapsed-state-where-vendors-alpine-flashes-it-open) · [semantics](#three-client-guards-are-load-bearing) · [semantics](#collapse-is-keyed-by-title-and-so-is-the-group-break) |
| [The stripe restart at each group](../../../packages/tables/templates/partials/Table/index.html.twig) | [`HasRecords.php`'s stripe reset](../../../vendor/filament/tables/src/Table/Concerns/HasRecords.php) | done | — | [diverges](#the-group-boundaries-are-one-php-map-rather-than-loop-carried-template-state) · [table.md](table.md#surface) |

## Details

### A default group has no declared direction

Filament's `defaultGroup()` takes a second argument, `$direction = 'asc'`, read back through `getDefaultGroupDirection()`: the mount seeds a selectable default as `"{$id}:{$direction}"`, and `applyGroupingToTableQuery()` falls back to that direction where the property names none ([`Concerns\CanGroupRecords`](../../../vendor/filament/tables/src/Concerns/CanGroupRecords.php), in `applyGroupingToTableQuery()`).
The port's [`defaultGroup()`](../../../packages/tables/src/Table/Concerns/CanGroupRecords.php) takes the group alone, `mountTableGrouping()` seeds the bare id, and [`applyGroupingToTableQuery()`](../../../packages/tables/src/Concerns/CanGroupRecords.php) falls back to `'asc'`, so a default group always orders ascending.

### A grouping persists in no session

Filament's `persistGroupInSession()` makes `updatedTableGrouping()` write `$tableGrouping` under `getTableGroupingSessionKey()`, and the mount reads it back into a blank property ahead of the default seed ([`InteractsWithTable`](../../../vendor/filament/tables/src/Concerns/InteractsWithTable.php), in `bootedInteractsWithTable()`).
The port has neither the setter nor the arms: `groupTable()` writes no session key, `mountTableGrouping()` reads none, and [`CanPersistTableState`](can-persist-table-state.md) carries no grouping bag, so the URL bind a routed page opts into is the only place a grouping is kept.

### An empty group header row is not hidden from assistive technology

Filament's group header `<tr>` carries `aria-hidden="true"` when it has nothing to show, meaning no title, no label prefix, no description, no collapse button and no group checkbox, and `fi-ta-group-header-row-with-selection` when it carries a group checkbox ([`CanGroupRecords.php`](../../../vendor/filament/tables/src/Table/Concerns/CanGroupRecords.php), in `generateTableGroupHeaderHtml()`), the class the stacked-on-mobile layout lays the row out by ([`table.css`](../../../vendor/filament/tables/resources/css/table.css), under `.fi-ta-group-header-row-with-selection`).
The port's row carries only `sy-ta-row sy-ta-group-header-row`, its id and its `data-sy-group` ([table partial](../../../packages/tables/templates/partials/Table/index.html.twig), its group-header row), so a screen reader walks an empty group header as a blank row, and no hook marks a header holding a checkbox.
Next step: compute the header's has-content flag in the partial, add `aria-hidden` from it and the `sy-ta-group-header-row-with-selection` class from the checkbox gate, and assert both in the grouping render test.

## Semantics

### The group's three flags are plain bools where the table's are closure-evaluable

`collapsible()`, `date()` and `titlePrefixedWithLabel()` take `bool` and are read without `evaluate()`, while every flag one tier up (`groupsOnly()`, `collapsedGroupsByDefault()`, the three settings ones) takes `bool|Closure`.
That asymmetry is Filament's published API shape rather than an oversight here, so it is preserved: a migrating call that passes a closure to `collapsible()` is a type error in both codebases.

### The title cache is keyed by string key and bypassed under a title closure

`getTitle()` memoizes per string key, the blank key sharing the `''` slot (`array_key_exists(null, …)` coerces the same way upstream), because a page renders one heading per group and the read behind it can be a relation hop.
The memo is skipped entirely when `getTitleFromRecordUsing()` is set: that closure is handed the record and is free to answer differently for two records of one group, so caching its first answer would be wrong.
Both halves are Filament's.

### The group order is appended first, so every later sort breaks ties inside a group

`getFilteredSortedTableQuery()` is `applySortingToTableQuery($this->applyGroupingToTableQuery($query))`, Filament's own order.
The group's `addOrderBy` therefore lands ahead of the user's sort, the table's default sort and the identifier tiebreaker, all of which append after it, so the grouping is the outermost ordering and everything else orders rows *within* a group.
Nothing replaces it: the only builder `orderBy()` in `packages/tables/src` is the reorder branch, and reordering nulls the grouping anyway; the tiebreaker's `IdentifierConstraint::orderBy()` appends.

### A to-many group path is refused when the groups are ordered

Filament orders a group through `RelationshipOrderer`, whose `validateRelationshipType()` refuses a to-many relationship, and the port refuses it the same way: [`ColumnPathResolver::resolveOrderable()`](../../../packages/tables/src/Query/ColumnPathResolver.php) throws on a to-many hop, because a to-many path has no single row to order or key by.
The `getStringKey()` Collection arm keys no group for such a path, so the refusal comes while the groups are ordered, at the first render, and again from `scopeQueryByKey()` where the ordering is the group's own.
The message is the column's with the group's remedy, which names the closures that key and order a group: `getKeyFromRecordUsing()`, `scopeQueryByKeyUsing()` and `orderQueryUsing()`.

### The blank key is one `IS NULL` over the left join, the set Filament's `orWhereDoesntHave` pair selects

For a blank key on a relation path, Filament nests `whereHas($relationship, fn ($q) => $q->where($attribute, null))->orWhereDoesntHave($relationship)` inside one `where()` closure ([`Group::scopeQueryByKey()`](../../../vendor/filament/tables/src/Grouping/Group.php)), so the pair is parenthesized and stays inside the query's other predicates.
The port narrows with a single `andWhere("{$path} IS NULL")` over the left join the relation path mints, which selects the same rows: a row with no related row has a null there too.
Every scope this class adds is `andWhere`, and every parameter is `sylament_group_<n>`, counter-suffixed, because `setParameter()` overwrites a same-named parameter in silence.

### A blank string groups with null, and the group's query selects only the nulls

`getStringKey()` answers `null` for `''` as for a null value, as Filament's `filled()` check does, so a `''` row and a null row carry the one blank group key.
That group's checkbox takes its keys from the query arm unless the table selects the current page only.
The query arm narrows by `IS NULL`, as Filament's `where($column, null)` does, so it selects the null rows and leaves the `''` rows out, while the page-only arm filters the page's records by string key, as Filament's does, and selects both.

### A `date()` group is a half-open day range bound with the field's own type

`scopeQueryByKey()` under `date()` parses the key with `DateTimeImmutable::createFromFormat('!Y-m-d', $key)` and narrows with `>= :from AND < :to` over that day: no `DATE()`, which DQL does not have, and no native SQL.
The two parameters are bound **with the resolved field's DBAL type**, read off `ClassMetadata::getTypeOfField()`: an untyped `DateTimeImmutable` bound against a `date_immutable` column compares as text on SQLite and answers the neighboring day.
An unparsable key scopes to `1 = 0` rather than to everything.
Ordering under `date()` is by the raw column, so ties inside a day resolve by time.

### A selectable default is seeded into the property and a non-selectable one is resolved on every read

`getTableGrouping()` returns `null` when the default group is also one of the offered ones, which reads backwards until the seed is in view.
[`mountTableGrouping()`](#the-mount-clears-a-grouping-the-table-does-not-offer-before-it-seeds-the-default) writes a *selectable* default into `$tableGrouping` at mount, so the selector shows it and can offer "no grouping" beside it; from then on the property is the answer and `null` means the user chose nothing.
A **non**-selectable default, `defaultGroup('status')` on a table whose `groups()` never lists `status`, is never written anywhere and is resolved fresh on every read, which is how a table groups by something the user cannot change.
Both are Filament's arms.

### The state is one non-writable scalar, and its getter is what forces `dehydrateWith`

`$tableGrouping` is `<id>` or `<id>:desc`, the `$tableSort` shape, non-writable so the only client path to it is the `groupTable()` action: one validation point instead of one per read.
`dehydrateWith: 'dehydrateTableGrouping'` is mandatory rather than tidy: UX's dehydration pass reads through Symfony's `PropertyAccessor`, which prefers a same-named **getter** over the property, and `getTableGrouping()` returns a `Group` object with no property type to hydrate back into, so without the method the first grouped render throws `LogicException: The "tableGrouping" property … is missing its property-type`.
`fieldName:` does not escape it, because that renames the wire key rather than the accessor read.
The method also publishes a blank property as `null`, so a page reached with a bare `?grouping=` does not carry `grouping=` back onto every URL it rebuilds.

### A null direction is not "ungrouped"

`getTableGroupingDirection()` answers `null` for a blank property *and* for a suffix that is neither `asc` nor `desc`, but a group resolved from a non-selectable default carries no property at all, so `null` there means "the group resolved, the direction did not", and `applyGroupingToTableQuery()` falls back to `'asc'`.
The two readers are deliberately separate: `mountTableGrouping()` treats a `null` direction beside a non-blank property as damage and clears the whole value, which is the only place the two meanings have to be told apart.

### The boundary map is keyed the way the record array is

`getTableRecordGroupBoundaries()` returns `array<array-key, …>`, not `array<string, …>`, because PHP coerces a numeric-string array key to an `int`, so a table whose record keys are database ids hands back int keys, exactly as `getTableRecords()` does.
A Twig lookup by string key resolves either way; `array_keys()` does not, which is the thing a reader is likely to assume.

### The whole-universe arm costs one query per group on the page

`getGroupedSelectableTableRecordKeys()` has two arms, both keyed through `Group::getStringKey()`.
Where selection is page-only, which includes every `records()` table, since `selectsCurrentPageOnly()` is true without a query, it filters the page collection in PHP and costs nothing.
Otherwise it scopes the filtered query by the group's key and plucks (or hydrates and filters, when a selectability callback is set), which is **one statement per group header on the page**, memoized per group for the length of the request.
That is the same trade the ungrouped enumeration makes, no limit and no chunking, and it is what buys a zero-request group tick on the client, since the keys are written into the checkbox's `data-sy-group-keys` before the page is sent.

### Collapse is keyed by title, and so is the group break

The controller's `#toggledGroups` set holds *titles*, and `#isGroupCollapsed()` is `has(title) !== groupsCollapsedByDefault`, one XOR standing in for Filament's four-branch pair of methods.
Keying by title rather than by key is Filament's, and it agrees with the other half of the design: the [boundary](#the-group-boundaries-are-one-php-map-rather-than-loop-carried-template-state) break is on the title too, string-cast on both sides.
So two groups whose keys differ but whose titles match are one heading *and* collapse together, consistently rather than by coincidence.
The checkbox and the summary scope key by **key** instead, because those two ask a database a question.

The state lives on the controller instance, so it survives every morph and dies on navigation, Filament's Alpine lifetime exactly.
A polling table repaints N rows per interval, the same cost `sy-selected` carries.

### Three client guards are load-bearing

Three guards inside the controller's grouping arm each ship a visible regression if they go.
`toggleGroup()`'s `event.stopPropagation()`: without it a collapsible group toggles twice per button click, which looks like nothing happening.
`group()`'s `#toggledGroups.clear()`, Filament's `resetCollapsedGroups()`: without it a collapse set from the previous grouping survives the change and collapses whatever now happens to share a title.
The repaint's `collapsed && header === null`: without it the header row hides itself along with its own expand control.
The markup they bind to is pinned (the targets, the actions, `data-sy-group-keys`, the server-rendered `checked` and `sy-collapsed`), so a renamed action or target fails a render test.
An app that leaves `@sylament/tables` out of its `controllers.json` [loses all of it](tables-bundle.md#leaving-sylamenttables-out-of-controllersjson-disables-every-controller-without-an-error), and under `collapsedGroupsByDefault()` its rows stay `sy-collapsed` with nothing to expand them.

### The direction field hides on the raw property, not on the resolved group

The direction `<label>` is server-rendered `hidden` while `getTableGroupingColumn()` is null (the **property**, which is what vendor's Alpine splits too) rather than while the resolved group is null.
The two differ in exactly one configuration, and it is the one a [non-selectable default](#a-selectable-default-is-seeded-into-the-property-and-a-non-selectable-one-is-resolved-on-every-read) creates: the table is grouped, the group select shows `-` because the group in force is not one it offers, and the direction field stays hidden.
Reading the resolved group there would show a direction select whose change is inert, because the group select would still send `""`.

### Three PHP gates of `groupsOnly()` are unconditional where the template's are not

`Table::isGroupsOnly()` is read five times on the PHP side (the sort returns untouched, the eager-load loop is skipped, the aggregate batch early-returns, `isPaginated()` answers false and the boundary map asks no description), and only the aggregate batch and the boundary map ask whether a grouping resolved: the batch because the record rows it fills render while nothing is grouped, the map because it returns empty before its read when nothing is.
The template's `isGroupsOnly` does: `component.isGroupsOnly and group is not null`, so the mode is inert in the markup until something is grouped.
A table that calls `groupsOnly()` and has no grouping in force therefore renders its record rows **and** loses its pagination footer.
Both halves are vendor-faithful (`Table\Concerns\CanPaginateRecords` against `Table\Concerns\HasRecords::generateRecordsHtml()`, `$isGroupsOnly = $this->isGroupsOnly() && $group`), the asymmetry is vendor's own, and it is only reachable by declaring `groupsOnly()` with nothing to group by.

The per-group summary rows are gated on the table having a summary, as vendor's are, so `groupsOnly()` with no summarizer anywhere renders an **empty `<tbody>`** rather than a list of headings.
That is parity: a groups-only table exists to show figures per group.

### `groupsOnly()` hydrates every record to find its groups

Under `groupsOnly()` the port renders one summary row per group and no record rows, and it finds the groups by loading the records and walking their boundaries, as Filament does.
The page is unpaginated (the [`isPaginated()` gate](#three-php-gates-of-groupsonly-are-unconditional-where-the-templates-are-not) sees to that), so a groups-only table over ten thousand rows hydrates ten thousand records whose only product is one boundary and one summary query per group.

### A `records()` table groups in PHP and is re-ordered by nobody

Grouping works off the query lane too: every key, title and description is read off the row, the boundary map is built the same way, and the group header rows render.
What does **not** happen is the ordering: `applyGroupingToTableQuery()` has no query to order, and the [`records()` injections](has-table.md#the-records-closure-gets-filaments-eight-injections-three-of-them-typed-differently) carry no grouping value, here or upstream.
So a `records()` closure that groups must return its rows already in group order, or the same group opens a heading every time the value comes round again.

## Divergences

### A blank id and an id carrying a colon are both refused by name

`Group::make()` guards `blank($id)` with a `LogicException` naming the class, where Filament's `id(string)` lets PHP raise a `TypeError` on `make(null)`; it is the guard and the wording `Column::make()` carries here.

The second refusal has no Filament counterpart, because the port's own shape creates it: the grouping state is **one** scalar, `<id>:<direction>`, read back by splitting on the first colon.
So an id holding a colon would resolve to the fragment before it, a group the table does not offer, which [the mount clears](#the-mount-clears-a-grouping-the-table-does-not-offer-before-it-seeds-the-default) in silence.
`id()` throws instead, so `make()` does too, which is the same call [a column name containing a colon](host-can-sort-records.md#a-column-name-containing-a-colon-cannot-be-cycled) gets one feature over, except that one is documented rather than refused, because a sort token is composed from a name the developer did not choose.

### An unmounted group names itself in a `LogicException`

Filament's `Grouping\Concerns\BelongsToTable` declares `protected Table $table;` and reads it bare, so a group read before `table()` raises PHP's uninitialized-property `Error`.
The port's [`getTable()`](../../../packages/tables/src/Grouping/Concerns/BelongsToTable.php) throws a `LogicException` naming the group id instead, for the reason the [column twin](column.md#gettable-refuses-without-filaments-three-source-chain) gives: a closure reaching the table on an unmounted group is a real path, and the `Error` names nothing useful.

### A value that cannot name a group answers null rather than failing

`getStringKey()` unwraps a `BackedEnum` to its backing value, formats a `DateTimeInterface` as `Y-m-d` under `date()`, and otherwise applies the scalar-or-`Stringable` guard `HasTable::toRecordKey()` uses for record keys, copied rather than shared, because that helper is `private static` on the host trait.
Everything else answers `null`, which is a real group (the blank one) rather than an error, where Filament's `strval()` throws on an array and on a pure enum.
`getTitle()` unwraps a `BackedEnum` that is not `HasLabel` the same way, where Filament's `resolveTitle()` returns it raw and its `string | Htmlable | null` return type refuses it, so the group is headed by the value it is keyed by rather than every value folding into one blank heading the break on the title cannot tell apart.
A `HasLabel` title that is a message is translated through the group's translator before the `Markup` and date arms read it ([contracts](../support/contracts.md#text-a-contract-answers-may-be-a-message-which-its-reader-translates)).

One arm of that guard is load-bearing rather than defensive.
A Doctrine `Collection` **is** `Stringable`, and what `ArrayCollection::__toString()` prints is `Class@hash`, a different string per instance, so without the explicit collection arm a to-many column would put every row in a group of its own, silently and plausibly.
It is refused ahead of the `Stringable` test for that reason, and a to-many column names no group at all instead.

The second arm exists because the language differs rather than the design.
Filament's `strval($key)` works on a datetime because an Eloquent date attribute is a `Carbon`, which is `Stringable`; a Doctrine `DateTimeImmutable` is neither scalar nor `Stringable`, so the bare guard would answer `null` for every row of a datetime column declared **without** `date()` and collapse the whole page into one blank-headed group.
The arm formats it as `Y-m-d H:i:s`, the same string Carbon prints, so the key, the heading and the literal [the equality scope binds](#a-date-group-is-a-half-open-day-range-bound-with-the-fields-own-type) all agree with upstream, and such a column groups per instant as it does there.
`date()` is what collapses those instants to a day.

Under `date()` the strictness runs the other way: a string read raw off the column answers `null`, where Filament runs `Carbon::parse()` over whatever it finds.
A `date()` group is declared over a mapped date or datetime field, which is what makes [the range scope](#a-date-group-is-a-half-open-day-range-bound-with-the-fields-own-type) and the raw-column ordering work, so a string column under `date()` reads as one blank group rather than as a parse of something that was never a date.
A string a key or title closure returns is parsed, as Filament parses it, and a blank one stays the blank group; a string that is no date throws a `LogicException` naming the group and the string, since answering null there would merge every day under one blank key and heading.

### A default group instance that `groups()` also offers is refused unless it is the offered instance

Filament resolves `defaultGroup()` by id as well: where `groups()` offers the id, the table uses the offered group and the instance's own label, title and scope are never read.
The port refuses that, in [`getDefaultGroup()`](../../../packages/tables/src/Table/Concerns/CanGroupRecords.php), because the instance's configuration would be dropped in silence: it throws a `LogicException` naming the group and telling the developer to pass the name and configure the group in `groups()`.
An instance `groups()` holds itself (`->groups([$status])->defaultGroup($status)`) passes, and so does an instance whose id `groups()` does not offer.
A bare `Group::make('status')` whose id `groups()` offers is refused too, and the fix is one word: `defaultGroup('status')`.

### A computed key the default scope cannot find is refused where the scope runs

A group with `getKeyFromRecordUsing()` and no `scopeQueryByKeyUsing()` is narrowed by the default scope, which binds the key against the grouped column.
Filament does the same and finds nothing, or another group's rows, when the key is not the column's value, so the group's summary row and its cross-page checkbox answer wrongly.
The port reads one record where the default scope is about to run, in [`scopeQuery()`](../../../packages/tables/src/Grouping/Group.php) and in the cross-page arm of the [group checkbox](host-has-bulk-actions.md#surface), and throws a `LogicException` naming the group, the key and the column where the key is not the column's value for it.
The check is data-dependent and reads one record, so a key that merges records is caught only where the record it reads differs from its group's key; a table whose first record of the group happens to carry the key as its value passes.
Where `scopeQueryByKeyUsing()` answers for the scope, nothing is checked, `scopeQueryUsing()` exempts the summary row alone, and a page-only selection never runs the scope.

### The mount clears a grouping the table does not offer before it seeds the default

Filament's boot hook seeds a blank `$tableGrouping` from the session or, for a selectable default, as `"{$id}:{$direction}"`, and leaves a non-blank one alone, so a bookmarked `?grouping=` wins there as it does here ([`InteractsWithTable`](../../../vendor/filament/tables/src/Concerns/InteractsWithTable.php), in `bootedInteractsWithTable()`).
What it never does is check the seeded value: a query string naming a group the table does not offer stands in the property, and `getTableGrouping()` quietly ignores it on every read.

The port's `mountTableGrouping()` does two things in one pass, in this order.
First the **heal**: a non-blank property whose id is not one the table offers, or whose direction reads as neither `asc` nor `desc`, is cleared to `null`, the mount edge of the check `groupTable()` runs at the other writer, since the query string is the one path that bypasses the action.
Then the **seed**, of the bare id, into a blank property only.
It runs at `#[PostMount(priority: 2)]`, after UX's URL seeding (which finishes before any component hook, whatever the priority) and after the session hook at 10, which has no grouping arm to run; the slot is its own because two hooks on one priority would resolve by reflection order over the flattened traits, and the ladder is pinned where its order shows, a URL-seeded value winning over a remembered one; the grouping slot's place in it shows nowhere, since the session hook has no grouping arm.

### A grouping change resets the page and flushes the record cache

Filament's `$tableGrouping` is a writable Livewire property, and its `updatedTableGrouping()` hook writes the session and resets the page after the client writes it.
The port's property is non-writable, so `groupTable()`, a `#[LiveAction]`, is the writer: it validates the group and the direction, writes the property, sets `$tablePage = 1` and flushes the cached records, the shape `sortTable()` has.
The flush is the port's own, because the record cache here lives for the whole request rather than starting null on each Livewire request; the session write is the [missing persistence](#a-grouping-persists-in-no-session).

### The group boundaries are one PHP map rather than loop-carried template state

Filament tracks `$previousRecordGroupKey` / `$previousRecordGroupTitle` across its Blade loop and compares each row against the last one it drew.
The port builds `getTableRecordGroupBoundaries()` once per render (key, title, description, `isFirstOfGroup`, `isLastOfGroup` and `indexInGroup` per record key) and the partial does one lookup per row; the stripe restarts off `indexInGroup` rather than off a flag reset after each header.
The description is asked only at a group's first record, and never under `groupsOnly()`, because Filament asks it only as it draws a group's heading; a description closure therefore runs once per group, and the map holds `null` at every other record.

The Twig tracker pattern would have worked (a `{% set %}` before the loop survives `strict_variables`; only an unguarded first read of an uninitialized variable throws), so the map is chosen for what it buys rather than for what it avoids: it is asserted in Unit without rendering anything, it is where the [trailing-summary probe](summarizer.md#the-trailing-group-is-followed-past-the-page-break-with-a-record-not-a-scalar) folds in, and it is the shape `recordActionsByKey` hands the same loop.
It is memoized for the request and invalidated with `cachedTableRecords`, because on a summarized table building it costs a statement, and a caller beyond the partial's one read would pay it again.

### The trigger drops vendor's force-enabled stamp

Vendor stamps `extraAttributes(['class' => 'fi-force-enabled'], merge: true)` onto the grouping trigger after the modifier closure.
No trigger in this package does, for the reason [the column manager's records](column-manager.md#the-trigger-drops-vendors-modal-footer-machinery-because-the-chrome-is-the-partials): nothing here disables an action from the outside, so there is nothing for the class to re-enable.
The trigger's `authorize(true)` is Filament's ([semantics](column-manager.md#a-tables-own-actions-answer-authorizetrue-whatever-the-hosts-default)).

The icon is resolved through the table's `resolveIcon()`, which `Table` composes once from support's [`HasIconManager`](../support/icon-manager.md#a-component-resolves-its-icons-through-one-trait-and-fails-loudly-without-the-manager) trait for every concern that builds a trigger, as the [column manager's trigger](column-manager.md#the-tables-icon-manager-arrives-through-the-shared-icon-trait) does.
A table built outside the container throws a `LogicException` naming the setter when it builds the trigger.

### `groupQuery()` is superseded by the per-group scoped query

`groupQuery()` and `groupQueryUsing()` have exactly one caller upstream: `Table\Concerns\CanSummarizeRecords.php`, in its grouped-summary query, where the grouped summary is computed as a single `GROUP BY` batch and the hook re-roots that batch's query.
The port [runs one scoped query per group instead](summarizer.md#the-per-group-figure-is-one-scoped-query-per-group-not-one-group-by), because DQL has no `DATE()` and no `FROM`-subquery and the string equality a `GROUP BY` key needs cannot be made to agree with `getStringKey()` for five of the group kinds, so the hook has nothing left to hook into.
`scopeQueryUsing()` is the seam that survives, and it answers on the same path the fallback does.

### A `scopeQueryByKeyUsing()` return is honored on both paths, where Filament drops it through `scopeQuery()`

All three closure seams, `orderQueryUsing()`, `scopeQueryUsing()` and `scopeQueryByKeyUsing()`, hand the closure the builder in `namedInjections` and then **coalesce**: the builder the closure returned wins, and the one it was handed stands where it returned nothing, which is what a closure that mutates in place does.
That is Filament's `return $this->evaluate(…) ?? $query;` ([`Group::orderQuery()`](../../../vendor/filament/tables/src/Grouping/Group.php), `scopeQuery()` and `scopeQueryByKey()`), typed rather than loose: the coalesce is `instanceof QueryBuilder`, so a closure answering something that is not a builder is treated as one that answered nothing.

Vendor is not consistent about it, and the port is.
`scopeQuery()`'s **no-closure** arm upstream calls `$this->scopeQueryByKey($query, …)` and then returns `$query`, so a `scopeQueryByKeyUsing()` closure's returned builder is honored when the method is called directly and dropped when it is reached through `scopeQuery()`, the per-group summary path.
The port returns what `scopeQueryByKey()` answered, so one closure behaves the same way on both paths.

### Both selection lanes key through `getStringKey()` where Filament's records lane reads the column raw

Filament's grouped key enumeration has two implementations of *which group is this record in*: the query lane asks the `Group`, and the records lane reads `$record[$groupColumn]` straight out of the row, which loses `date()`, `getKeyFromRecordUsing()` and every enum unwrap, and whose closure is typed `array $record`, so an object record fatals there.
Both lanes here ask `Group::getStringKey()`, so the checkbox and the heading above it cannot disagree about which rows belong to the group.

### The aggregate batch is skipped under `groupsOnly()` where Filament still fires it

`fillTableAggregateValues()` early-returns under `groupsOnly()` while a grouping is in force, because no record row renders then and nothing reads a per-record aggregate; with nothing grouped the record rows render, and the batch fills their cells.
Filament fires its aggregate selects regardless, for cells it will not draw.
The port's batch is keyed by the page's record keys, and under `groupsOnly()` the page is the whole table, so the skip is worth more here than the same skip would be upstream.

### The header row's colspan is read off the thead, and corrects vendor's trailing one-off

`columnsCount` is computed once before `<table>` (one per visible column, one for the record actions wherever they sit, one for the checkbox in whichever position it takes) and the header row subtracts the cells it lays out itself: the group selection cell, and the empty placeholder each of the two two-cell cases needs beside it.
There are two, one per side, `actionsBeforeCells` with `checkboxLeading` and `actionsAfterCells` with `checkboxTrailing`, and vendor subtracts only the leading one ([`CanGroupRecords.php`](../../../vendor/filament/tables/src/Table/Concerns/CanGroupRecords.php), in `generateTableGroupHeaderHtml()`).
Its trailing arm therefore emits a row of the right *width* whose checkbox cell lands in the last slot, under the actions header, one column right of every record checkbox above it.
That is the same one-column-off vendor has in the summary rows' placeholder order, corrected the same way and for the same reason: [the summary side](summarizer.md#the-placeholder-cells-follow-the-record-rows-order-not-vendors) names `AfterCells` + `AfterCells` as its case too, so a table fixing one and inheriting the other would misalign its group checkbox under exactly the configuration whose summary placeholders it aligns.
The reorder header cell is not counted: a drag nulls the grouping, so the two never coexist.

### The collapse button is a real button with a handler of its own

Filament's chevron is decorative: the click handler lives on the wrapping `div`, so a keyboard user who tabs to the button and presses Enter gets nothing.
The port keeps the whole header clickable **and** binds `toggleGroup` to the button itself, with `event.stopPropagation()` so one click toggles once, the repeater's `toggleItemFromButton()` precedent.
`aria-expanded` is server-rendered on the button and rewritten by the repaint.

### The key segment of every id this row mints is percent-encoded

The group header row's id is `<hostId>.table.groups.<key>`, its checkbox's is that plus `.checkbox`, and the per-group summary row's is `<hostId>.table.group-summary.<key>`, with the key `url_encode`d in all three.
A group key is user data: an artist named `Zero 7` would mint an id containing a space, which HTML forbids and `document.querySelector('#…')` cannot address unescaped.
Encoding keeps the ids stable and unique per key (two keys that differ only in a space still differ after encoding, where a slug would collapse them into one id on two rows and break the morph), which is what these ids exist for: idiomorph pairs by `id`, and a header row whose id changed would have its whole `innerHTML` replaced.
The collapse key is `data-sy-group`, the title, and is never encoded.

### The server paints the collapsed state where vendor's Alpine flashes it open

Under `collapsedGroupsByDefault()` on a collapsible group the partial emits `sy-collapsed` itself, on the header's inner `div` and on every record row, rather than leaving the first paint to the controller.
Vendor's `x-bind:class` evaluates at Alpine init, so its rows render expanded and collapse a frame later.
The controller agrees with the server on that first paint (the toggled set is empty, so the XOR answers the default for every title) and the two never fight.

The class lands on the record `<tr>`s and on the header's **inner** element, never on the header `<tr>`, which would hide the group and the one control that could expand it again.
The client repaint carries the same rule as a `header === null` test.

### The selector's two copies swap in CSS rather than with a utility class

The two selects are captured once and composed into two copies, a dropdown copy for the narrow viewport and an inline one for the wide, each with vendor's own markup for that copy: the dropdown labels each select above it, the inline copy passes *Group by* as the [`InputWrapper`](../support/input-wrapper.md)'s `prefix` and names the direction with a `sy-sr-only` span, as vendor's `fi-ta-grouping-settings` block in [`CanGroupRecords.php`](../../../vendor/filament/tables/src/Table/Concerns/CanGroupRecords.php) does.
The divergence is only how the dropdown copy hides at `sm`: vendor puts a conditional `sm:fi-hidden` utility class on it, and here the same switch is a [`grouping.css`](../../../packages/tables/assets/src/styles/components/grouping.css) rule keyed off the `sy-ta-grouping-settings-dropdown-on-desktop` modifier class the wrapper carries under `groupingSettingsInDropdownOnDesktop()`, a stylesheet rule rather than a page-wide utility only this one caller would ever want, which is [the toolkit's standing rule for exactly this](../../internals/styling.md#where-does-a-utility-class-live).
The inline copy is rendered only when the dropdown is not forced, and hides below `sm` through a stylesheet rule, in both codebases.

One more delta rides inside both copies: the direction field's visibility is a server attribute rather than an Alpine binding, `hidden` when the property names no group, where vendor writes `x-cloak x-show="group"`.
The controller keeps it in step from there.

### A group's label, title and description may be messages, and the boundaries compare the translated titles

`label()` takes a message, and a title or description closure may answer one, as may a group column holding an enum that implements `TranslatableInterface` (an enum with a `HasLabel` keeps its label); `getLabel()`, `getTitle()` and `getDescription()` translate it through the group's translator, so a message's id never becomes a heading.
A title or description closure may also answer a `Template`, which the group renders before it reads the answer, so the heading and the description show its markup.
The group boundaries compare the translated titles, so two keys whose titles translate to one text open one group, as [collapse and the group break](#collapse-is-keyed-by-title-and-so-is-the-group-break) do for any two equal titles.
Under `titlePrefixedWithLabel()` the header prefixes the title with the port-added `table.grouping.label_prefix` message, `{label}: `, so a locale can place or space the colon, where Filament joins the label and the colon in its template.
