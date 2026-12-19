---
description: 'The tables root object: the record data source, labels and keys, the columns, the row and header settings, and the partial that renders the table'
ports:
  - vendor/filament/tables/src/Table.php
  - vendor/filament/tables/src/Table/Concerns/BelongsToLivewire.php
  - vendor/filament/tables/src/Table/Concerns/HasRecords.php
  - vendor/filament/tables/src/Table/Concerns/HasColumns.php
  - vendor/filament/tables/src/Table/Concerns/CanBeStriped.php
  - vendor/filament/tables/src/Table/Concerns/CanReorderRecords.php
  - vendor/filament/tables/src/Table/Concerns/HasQueryStringIdentifier.php
  - vendor/filament/tables/src/Table/Concerns/HasRecordAction.php
  - vendor/filament/tables/src/Table/Concerns/HasRecordClasses.php
  - vendor/filament/tables/src/Table/Concerns/HasRecordUrl.php
  - vendor/filament/tables/src/Table/Concerns/HasHeader.php
  - vendor/filament/tables/src/Table/Concerns/HasHeadings.php
  - vendor/filament/tables/src/Table/Concerns/CanBeRendered.php
  - vendor/filament/tables/src/Table/Concerns/HasContent.php
  - vendor/filament/tables/src/Table/Concerns/HasLoadingSkeleton.php
  - vendor/filament/tables/src/Columns/Column.php
  - vendor/filament/tables/resources/js/components/table.js
  - vendor/filament/tables/resources/css/container.css
  - vendor/filament/tables/resources/css/table.css
  - vendor/filament/tables/resources/css/header-cell.css
  - vendor/filament/tables/resources/css/cell.css
  - vendor/filament/tables/resources/css/row.css
  - vendor/filament/tables/resources/css/actions.css
owns:
  - packages/tables/assets/src/controllers/table_controller.ts
  - packages/tables/assets/src/styles/components/header.css
  - packages/tables/assets/src/styles/components/table.css
  - packages/tables/src/Table.php
  - packages/tables/src/Table/Concerns/BelongsToLiveComponent.php
  - packages/tables/src/Table/Concerns/CanBeStriped.php
  - packages/tables/src/Table/Concerns/CanReorderRecords.php
  - packages/tables/src/Table/Concerns/HasColumns.php
  - packages/tables/src/Table/Concerns/HasContent.php
  - packages/tables/src/Table/Concerns/HasHeader.php
  - packages/tables/src/Table/Concerns/HasHeadings.php
  - packages/tables/src/Table/Concerns/HasQueryStringIdentifier.php
  - packages/tables/src/Table/Concerns/HasRecordAction.php
  - packages/tables/src/Table/Concerns/HasRecordClasses.php
  - packages/tables/src/Table/Concerns/HasRecordUrl.php
  - packages/tables/src/Table/Concerns/HasRecords.php
  - packages/tables/templates/partials/Table/
---
# Table (tables)

[`Sylament\Tables\Table`](../../../packages/tables/src/Table.php) is the counterpart to schemas' [`Schema`](../schemas/schema.md): a [`ViewComponent`](../../../packages/support/src/Components/ViewComponent.php) a host builds through [`HasTable`](has-table.md).
Grouping, the column manager and the summaries it composes are [grouping.md](grouping.md), [column-manager.md](column-manager.md) and [summarizer.md](summarizer.md).

The `Table` fetches nothing itself.
It declares *how* records are reached — a `records()` closure, or a Doctrine `query()` — and the host resolves and caches them; see [`has-table.md`](has-table.md) for that half of the axis.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`make(InteractsWithTable $liveComponent)`](../../../packages/tables/src/Table.php) | [`Table::make()`](../../../vendor/filament/tables/src/Table.php) | done | — | [diverges](../support/component.md#make-arguments-move-from-constructors-to-setters) |
| [`liveComponent()` / `getLiveComponent()`](../../../packages/tables/src/Table/Concerns/BelongsToLiveComponent.php) | [`BelongsToLivewire`](../../../vendor/filament/tables/src/Table/Concerns/BelongsToLivewire.php) | done | — | [semantics](#the-host-binding-is-required-where-the-schemas-one-is-optional) |
| [`records()` / `getDataSource()`](../../../packages/tables/src/Table/Concerns/HasRecords.php) | [`HasRecords::records()`](../../../vendor/filament/tables/src/Table/Concerns/HasRecords.php) | done | — | [has-table.md](has-table.md#the-records-closure-gets-filaments-eight-injections-three-of-them-typed-differently) |
| [`getRecords()` — always the current page's keyed array](../../../packages/tables/src/Table/Concerns/HasRecords.php) | [`HasRecords::getRecords()`](../../../vendor/filament/tables/src/Table/Concerns/HasRecords.php) | done | — | [semantics](#getrecords-delegates-to-the-host-and-fetches-nothing) · [semantics](#getrecords-unwraps-the-paginator-and-getpaginator-is-the-only-seam-to-it) |
| [`getPaginator(): ?Paginator`](../../../packages/tables/src/Table/Concerns/HasRecords.php) | — (Sylament-only) | done | — | [pagination.md](../support/pagination.md) · [semantics](#getrecords-unwraps-the-paginator-and-getpaginator-is-the-only-seam-to-it) |
| [`$evaluationIdentifier = 'table'` + the `$liveComponent` name injection](../../../packages/tables/src/Table.php) | [`Table::resolveDefaultClosureDependencyForEvaluationByName()`](../../../vendor/filament/tables/src/Table.php) | done | — | — |
| `$viewIdentifier = 'table'` | [`Table.php`](../../../vendor/filament/tables/src/Table.php) | skipped | — | [view-component.md](../support/view-component.md#the-instance-is-always-exposed-as-component) |
| [`$template`](../../../packages/tables/src/Table.php) + [the partial it names](../../../packages/tables/templates/partials/Table/index.html.twig) | [`Table implements HasEmbeddedView`](../../../vendor/filament/tables/src/Table.php), [`toEmbeddedHtml()` / `generateTableHtml()`](../../../vendor/filament/tables/src/Table/Concerns/CanBeRendered.php) | in progress | — | [detail](#the-lazy-loaded-loading-block-renders-a-large-indicator-in-a-fixed-height-box) · [diverges](#the-partial-emits-no-header-scaffolding-and-only-its-content-wrapper-scrolls) · [diverges](#every-rule-in-tablecss-is-scoped-under-the-sy-ta-root-one-class-above-vendors) · [semantics](#a-markup-header-label-swaps-the-sort-control-for-a-span-that-names-its-three-events) · [semantics](#aria-sort-is-dropped-with-null-because-false-would-render-as-a-string) · [has-actions.md](has-actions.md#the-selection-cells-carry-no-header-cell-class-and-their-checkbox-skin-is-supports) |
| `LOADING_TARGETS` — the live actions a loading affordance waits on | [`Table::LOADING_TARGETS`](../../../vendor/filament/tables/src/Table.php) | todo | — | [detail](#the-table-partial-renders-no-in-flight-loading-indicator) |
| The in-flight loading indicators: the reorder banner's, the sort header's, the selection banner's, the search field's and the empty state's | [`CanReorderRecords.php`](../../../vendor/filament/tables/src/Table/Concerns/CanReorderRecords.php), [`HasColumns.php`](../../../vendor/filament/tables/src/Table/Concerns/HasColumns.php), [`HasBulkActions.php`](../../../vendor/filament/tables/src/Table/Concerns/HasBulkActions.php), [`CanSearchRecords.php`](../../../vendor/filament/tables/src/Table/Concerns/CanSearchRecords.php), [`HasEmptyState.php`](../../../vendor/filament/tables/src/Table/Concerns/HasEmptyState.php) | todo | — | [detail](#the-table-partial-renders-no-in-flight-loading-indicator) |
| `loadingPlaceholder()` / `getLoadingPlaceholder()` — the lazy-loaded window's placeholder | [`Table.php`'s composed `Support\Concerns\HasLoadingPlaceholder`](../../../vendor/filament/support/src/Concerns/HasLoadingPlaceholder.php), [`HasContent.php`'s `fi-ta-table-loading-ctn`](../../../vendor/filament/tables/src/Table/Concerns/HasContent.php) | todo | — | [detail](#the-lazy-loaded-loading-block-renders-a-large-indicator-in-a-fixed-height-box) |
| `loadingSkeleton()` / `hasLoadingSkeleton()` — the in-flight skeleton over the records | [`Table\Concerns\HasLoadingSkeleton`](../../../vendor/filament/tables/src/Table/Concerns/HasLoadingSkeleton.php), [`content.css`](../../../vendor/filament/tables/resources/css/content.css)'s `fi-ta-content-loading` | todo | — | [detail](#the-loading-skeleton-waits-for-a-loading-state) |
| [`recordLabel()` / `pluralRecordLabel()` / `recordTitle()` / `recordTitleAttribute()` and their getters, `hasCustomRecordTitle()`](../../../packages/tables/src/Table/Concerns/HasRecords.php) | [`HasRecords`](../../../vendor/filament/tables/src/Table/Concerns/HasRecords.php) | done | — | [renames.md](../renames.md#the-model-vocabulary-collapses-onto-record) · [semantics](#the-record-title-reads-the-attribute-through-the-accessor-and-falls-back-to-the-label) · [has-empty-state.md](has-empty-state.md#the-empty-state-texts-read-the-record-labels) · [semantics](#the-header-and-the-record-labels-may-be-messages-translated-in-the-getter) |
| A `Markup` record title read as its text by the readers that print text | [`Resource/Concerns/HasLabels.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasLabels.php)'s `getRecordTitle()`, which keeps the `Htmlable` | todo | — | [detail](#a-markup-record-title-reaches-its-readers-as-its-markup) |
| [`getRecordKey()`](../../../packages/tables/src/Table/Concerns/HasRecords.php) | [`HasRecords::getRecordKey()`](../../../vendor/filament/tables/src/Table/Concerns/HasRecords.php) | done | — | [semantics](#getrecords-delegates-to-the-host-and-fetches-nothing) |
| [Morph-stable row and cell keys](../../../packages/tables/templates/partials/Table/index.html.twig) | [`HasRecords.php`'s `wire:key` stamps](../../../vendor/filament/tables/src/Table/Concerns/HasRecords.php), [`Column.php`'s `wire:key` stamps](../../../vendor/filament/tables/src/Columns/Column.php) | done | — | [diverges](#the-morph-key-is-an-id-attribute-not-wirekey) · [semantics](#the-row-and-cell-morph-keys-disagree-on-record-vs-records) |
| The pivot surface — `hasPivotRecordKeys()`, `allowDuplicates()` / `allowsDuplicates()`, `selectPivotDataInQuery()` | [`HasRecords`](../../../vendor/filament/tables/src/Table/Concerns/HasRecords.php), [`Table\Concerns\HasQuery`](../../../vendor/filament/tables/src/Table/Concerns/HasQuery.php) | skipped | — | [diverges](#the-pivot-surface-is-skipped-because-a-doctrine-association-table-with-payload-is-an-entity) |
| `resolveSelectedRecordsUsing()` / `getResolveSelectedRecordsCallback()` | [`HasRecords`](../../../vendor/filament/tables/src/Table/Concerns/HasRecords.php) | todo | — | — |
| [`columns()` / `getColumns()` / `getColumn()` / `getVisibleColumns()` / `flushCachedVisibleColumns()`](../../../packages/tables/src/Table/Concerns/HasColumns.php) | [`Table\Concerns\HasColumns`](../../../vendor/filament/tables/src/Table/Concerns/HasColumns.php) | in progress | — | [column.md](column.md) · [detail](#columns-takes-columns-only-and-does-not-push) · [semantics](#the-visible-set-asks-each-column-twice-and-is-memoized-until-columns-is-called-again) · [diverges](#columns-refuses-two-columns-of-one-name-where-filaments-keyed-write-keeps-the-last) |
| Column groups and layouts — `pushColumns()`, `getColumnGroups()` / `getColumnGroup()` / `hasColumnGroups()`, `getColumnsLayout()` / `getCollapsibleColumnsLayout()` / `hasColumnsLayout()` | [`Table\Concerns\HasColumns`](../../../vendor/filament/tables/src/Table/Concerns/HasColumns.php) | todo | — | [detail](#columns-takes-columns-only-and-does-not-push) |
| [`queryStringIdentifier()` / `getQueryStringIdentifier()`](../../../packages/tables/src/Table/Concerns/HasQueryStringIdentifier.php) | [`HasQueryStringIdentifier`](../../../vendor/filament/tables/src/Table/Concerns/HasQueryStringIdentifier.php) | done | — | [has-table.md](has-table.md#the-url-binding-is-a-per-prop-liveprop-modifier-opted-into-by-the-page) |
| [`recordUrl()` / `openRecordUrlInNewTab()` / `hasCustomRecordUrl()` / `getRecordUrl()` / `shouldOpenRecordUrlInNewTab()` / `extraRecordLinkAttributes()` / `getExtraRecordLinkAttributes()`](../../../packages/tables/src/Table/Concerns/HasRecordUrl.php) | [`HasRecordUrl`](../../../vendor/filament/tables/src/Table/Concerns/HasRecordUrl.php) | in progress | — | [detail](#the-record-link-attribute-setter-registers-a-repeated-array-twice) · [semantics](#the-record-anchor-spreads-its-extra-attributes-first-so-the-derived-pair-wins) · [diverges](#the-record-link-attributes-are-read-once-per-record-where-filament-reads-them-per-cell) |
| `getExtraRecordLinkAttributeBag()` | [`HasRecordUrl`](../../../vendor/filament/tables/src/Table/Concerns/HasRecordUrl.php) | skipped | — | [renames.md](../renames.md#getextrarecordlinkattributebag-has-no-consumer) · [semantics](#the-record-anchor-spreads-its-extra-attributes-first-so-the-derived-pair-wins) |
| [`recordAction()` / `getRecordAction()`](../../../packages/tables/src/Table/Concerns/HasRecordAction.php) | [`HasRecordAction`](../../../vendor/filament/tables/src/Table/Concerns/HasRecordAction.php) | done | — | — |
| [The row chrome — the clickable marker, the stripe and the selected tint](../../../packages/tables/templates/partials/Table/index.html.twig) + [`table.css`](../../../packages/tables/assets/src/styles/components/table.css), [`table_controller.ts`](../../../packages/tables/assets/src/controllers/table_controller.ts) | [`HasRecords.php`'s `<tr>` class list](../../../vendor/filament/tables/src/Table/Concerns/HasRecords.php), [`row.css`](../../../vendor/filament/tables/resources/css/row.css) | done | — | [diverges](#the-table-controller-absorbs-four-jobs-livewire-does-with-attributes) |
| [The cell wrapper — `<a>` / `<button>` / `<div>` chosen per record and per column](../../../packages/tables/templates/partials/Table/index.html.twig) | [`Column.php`'s `$wrapperTag` match](../../../vendor/filament/tables/src/Columns/Column.php) | done | — | [semantics](#the-cell-wrapper-interleaves-the-column-arms-with-the-record-ones) |
| [The selection controller — record, page and select-all ticks and the selection banner](../../../packages/tables/assets/src/controllers/table_controller.ts) | [`table.js`](../../../vendor/filament/tables/resources/js/components/table.js) | done | — | [diverges](#the-selection-controller-diverges-from-tablejs-in-four-places) · [diverges](#the-table-controller-absorbs-four-jobs-livewire-does-with-attributes) |
| [The reorder chrome — the toolbar trigger, the drag handle column with its screen-reader description and move buttons, the reorder status, the sortable mount, the row markers and the indicator](../../../packages/tables/templates/partials/Table/index.html.twig) + [`table.css`](../../../packages/tables/assets/src/styles/components/table.css), [`table_controller.ts`](../../../packages/tables/assets/src/controllers/table_controller.ts), [`reorder_announcer.ts`](../../../packages/support/assets/src/utils/reorder_announcer.ts) | [`CanReorderRecords.php`'s `fi-ta-reorder-*` and reorder controls](../../../vendor/filament/tables/src/Table/Concerns/CanReorderRecords.php), [`CanBeRendered.php`'s reorder status](../../../vendor/filament/tables/src/Table/Concerns/CanBeRendered.php), [`HasRecords.php`'s sortable mount and row markers](../../../vendor/filament/tables/src/Table/Concerns/HasRecords.php), [`table.js`'s reorder operation](../../../vendor/filament/tables/resources/js/components/table.js), [`sortable.js`](../../../vendor/filament/support/resources/js/sortable.js) | in progress | — | [detail](#sorting-stays-live-through-a-reorder-request-and-a-failed-drag-keeps-its-order) · [diverges](#the-reorder-cell-names-its-hooks-for-any-list-and-ids-its-description-by-the-encoded-key) · [diverges](#a-move-is-announced-once-its-own-request-lands-from-a-token-message) · [diverges](#the-drag-control-mounts-per-mode-where-vendors-instance-outlives-every-render) · [diverges](#the-table-controller-absorbs-four-jobs-livewire-does-with-attributes) |
| [`reorderable()` / `isReorderable()` / `isReordering()` / `getReorderColumn()` / `getReorderDirection()` / `authorizeReorder()` / `isReorderAuthorized()` / `getReorderAuthorization()` / the trigger action / `beforeReordering()` / `afterReordering()` and their callers](../../../packages/tables/src/Table/Concerns/CanReorderRecords.php) + [`HasReorderAnimationDuration`](../../../packages/support/src/Components/Concerns/HasReorderAnimationDuration.php) | [`CanReorderRecords`](../../../vendor/filament/tables/src/Table/Concerns/CanReorderRecords.php), [`Support\Concerns\HasReorderAnimationDuration`](../../../vendor/filament/support/src/Concerns/HasReorderAnimationDuration.php) | done | — | [semantics](#reorderable-without-a-column-turns-reordering-off) · [semantics](#a-reorderable-call-without-a-condition-keeps-the-one-set-before) · [semantics](column-manager.md#a-tables-own-actions-answer-authorizetrue-whatever-the-hosts-default) · [diverges](#the-drag-control-mounts-per-mode-where-vendors-instance-outlives-every-render) · [host-can-reorder-records.md](host-can-reorder-records.md#the-reorder-write-is-a-unit-of-work-flush-not-one-mass-case-update) · [sortable.md](../support/sortable.md) |
| [`heading()` / `description()` and their getters](../../../packages/tables/src/Table/Concerns/HasHeader.php) + [`rootHeadingLevel()` / `getRootHeadingLevel()` / `getHeadingLevel()` / `getHeadingTag()`](../../../packages/tables/src/Table/Concerns/HasHeadings.php) + [`header.css`](../../../packages/tables/assets/src/styles/components/header.css) | [`Table\Concerns\HasHeader`](../../../vendor/filament/tables/src/Table/Concerns/HasHeader.php), [`Table\Concerns\HasHeadings`](../../../vendor/filament/tables/src/Table/Concerns/HasHeadings.php) | done | — | [diverges](#the-partial-emits-no-header-scaffolding-and-only-its-content-wrapper-scrolls) · [has-empty-state.md](has-empty-state.md#the-empty-states-heading-tag-demotes-itself-when-the-table-has-no-heading) · [semantics](#the-header-and-the-record-labels-may-be-messages-translated-in-the-getter) · [diverges](#a-markup-that-goes-into-a-message-reads-as-its-text) |
| [`header()` / `getHeader()` — the custom header block](../../../packages/tables/src/Table/Concerns/HasHeader.php) | [`Table\Concerns\HasHeader`](../../../vendor/filament/tables/src/Table/Concerns/HasHeader.php) | done | — | [semantics](#a-header-template-replaces-the-header-band-and-a-content-template-the-records-table) |
| [`content()` / `contentFooter()` and their getters](../../../packages/tables/src/Table/Concerns/HasContent.php) | [`Table\Concerns\HasContent`](../../../vendor/filament/tables/src/Table/Concerns/HasContent.php) | done | — | [semantics](#a-header-template-replaces-the-header-band-and-a-content-template-the-records-table) · [diverges](#the-card-layout-settings-wait-on-the-layout-columns) |
| `contentGrid()` / `getContentGrid()` | [`Table\Concerns\HasContent`](../../../vendor/filament/tables/src/Table/Concerns/HasContent.php) | blocked | the layout columns (`Columns\Layout`) | [diverges](#the-card-layout-settings-wait-on-the-layout-columns) |
| [`striped()` / `isStriped()`](../../../packages/tables/src/Table/Concerns/CanBeStriped.php) | [`CanBeStriped`](../../../vendor/filament/tables/src/Table/Concerns/CanBeStriped.php) | done | — | — |
| [`recordClasses()` / `getRecordClasses()`](../../../packages/tables/src/Table/Concerns/HasRecordClasses.php) | [`HasRecordClasses`](../../../vendor/filament/tables/src/Table/Concerns/HasRecordClasses.php) | done | — | — |
| [`HasDefaultDataFormattingSettings`, composed here](../../../packages/tables/src/Table.php) | [`Table.php`'s composed `Support\Concerns\HasDefaultDataFormattingSettings`](../../../vendor/filament/tables/src/Table.php) | done | — | [has-default-data-formatting-settings.md](../support/has-default-data-formatting-settings.md) |
| [`HasExtraAttributes`, composed here, its attributes on the table root before the table controller](../../../packages/tables/src/Table.php) + [`Table/index.html.twig`'s root](../../../packages/tables/templates/partials/Table/index.html.twig) | [`Table.php`'s composed `Support\Concerns\HasExtraAttributes`](../../../vendor/filament/tables/src/Table.php) | done | — | [has-extra-attributes.md](../support/has-extra-attributes.md) · [component-attribute-bag.md](../support/component-attribute-bag.md) |
| [`HasIconManager`, composed here once for every concern that builds a trigger](../../../packages/tables/src/Table.php) | [`FilamentIcon::resolve()` at each Filament call site](../../../vendor/filament/tables/src/Table/Concerns/CanReorderRecords.php) | done | — | [diverges](../support/icon-manager.md#a-component-resolves-its-icons-through-one-trait-and-fails-loudly-without-the-manager) · [column-manager.md](column-manager.md#the-tables-icon-manager-arrives-through-the-shared-icon-trait) |

## Blocks

Each block wraps its region inside the region's condition, and a render-hook pair a row names sits outside the block it brackets.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `table_header` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The header band: the heading, the description and the header actions, or the `header()` template once set, while `headerVisible`; bracketed by `tables::header.before` and `tables::header.after` | `<div class="sy-ta-header">` | no |
| `table_toolbar` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The toolbar, while `toolbarVisible`; bracketed by `tables::toolbar.before` and `tables::toolbar.after`, with `tables::toolbar.start` and `tables::toolbar.end` inside the block at its edges | `<div class="sy-ta-header-toolbar">` | no |
| `table_toolbar_actions` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The reorder trigger, the visible toolbar actions and the grouping settings, while any of them renders or a hook at the reorder trigger's or the grouping selector's edges is registered | `<div class="sy-ta-header-toolbar-actions">` | no |
| `table_reorder_trigger` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The reorder trigger, while `isReorderable`; bracketed by `tables::toolbar.reorder-trigger.before` and `tables::toolbar.reorder-trigger.after` | the trigger action's render | no |
| `table_grouping_settings` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The grouping settings with their dropdown and inline fields, while `groupingVisible`; bracketed by `tables::toolbar.grouping-selector.before` and `tables::toolbar.grouping-selector.after` | `<div class="sy-ta-grouping-settings">` | no |
| `table_search` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The search field, while `isSearchable`; bracketed by `tables::toolbar.search.before` and `tables::toolbar.search.after` | `<twig:SylamentTables:SearchField>` | no |
| `table_filters_trigger` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The filters trigger, while `filtersDropdownVisible` or `filtersModalVisible`: the dropdown holding the trigger and the filters panel in the dropdown layout, the bare trigger in the modal layout; the block wraps both arms of that condition | `<twig:SylamentSupport:Dropdown class="sy-ta-filters-dropdown">`, or `<span class="sy-ta-filters-trigger">` | no |
| `table_column_manager_trigger` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The column manager trigger, while `columnManagerDropdownVisible` or `columnManagerModalVisible`: the dropdown holding the trigger and the manager in the dropdown layout, the bare trigger in the modal layout; the block wraps both arms of that condition; bracketed by `tables::toolbar.toggle-column-trigger.before` and `tables::toolbar.toggle-column-trigger.after` | `<twig:SylamentSupport:Dropdown class="sy-ta-col-manager-dropdown">`, or the trigger action's render | no |
| `table_filters_modal` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The filters modal with its form, apply action and reset button, while `filtersModalVisible` | `<twig:SylamentSupport:Modal>` | no |
| `table_column_manager_modal` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The column manager modal with its items, apply action and reset button, while `columnManagerModalVisible` | `<twig:SylamentSupport:Modal>` | no |
| `table_filter_indicators` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The active filters' indicators and the remove-all action, while any indicator exists; Filament's `tables::filter.indicators`, which replaces this region, waits for indicator data in Filament's shape | `<div class="sy-ta-filter-indicators">` | no |
| `table_filters_above_content` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The filters panel above the content, collapsible or not, while `filtersAboveContent` | `<details class="sy-ta-filters-above-content-ctn">` or `<div class="sy-ta-filters-above-content-ctn">` | no |
| `table_reorder_indicator` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The reorder banner, while `isReordering` | `<div class="sy-ta-reorder-indicator">` | no |
| `table_selection_indicator` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The selection banner, while selection is enabled, the records are loaded and no reorder runs | `<div class="sy-ta-selection-indicator">` | no |
| `table_selection_indicator_actions` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The banner's select-all and deselect-all links; bracketed by `tables::selection.indicator.actions.before` and `tables::selection.indicator.actions.after` inside the wrapper Filament gives them | `<div class="sy-ta-selection-indicator-actions-ctn">` | no |
| `table_content` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The content: the loading state until the records load, then the result count and the records table or the `content()` template with its `contentFooter()`, then the empty state; bracketed by `tables::content.before` and `tables::content.after` | no single element: `<div class="sy-ta-content-ctn">`, then the empty state's condition after it | no |
| `table_loading` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The loading state, while the records are not loaded | `<div class="sy-ta-table-loading-ctn">` | no |
| `table_records_table` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The records table, while no `content()` template is set and records exist or a column is searchable individually | `<table class="sy-ta-table">` | no |
| `table_header_cell` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | One visible column's header cell with its sort control; a `tables::header.cell` hook replaces it | `<th class="sy-ta-header-cell">` | no |
| `table_column_searches` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The individual column searches' row, while `isSearchableByColumn` | `<tr class="sy-ta-column-search-row">` | no |
| `table_group_header` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | A group's header row with its title, description, collapse button and group checkbox, at the group's first record unless only groups render | `<tr class="sy-ta-group-header-row">` | no |
| `table_record` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | One record's row with its reorder handle, actions, checkbox and cells, unless only groups render | `<tr class="sy-ta-row">` | no |
| `table_record_cell` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | One column's cell in a record's row, with the link or action wrapper the column and the record configure | `<td class="sy-ta-cell">` | no |
| `table_record_actions` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | One record's actions cell, while any record has actions | `<td class="sy-ta-cell">` holding `<div class="sy-ta-actions">` | yes; inside the `actionsCell` set, which each actions position prints |
| `table_record_checkbox` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | One record's selection cell with its checkbox, while selection is enabled | `<td class="sy-ta-cell sy-ta-selection-cell">` | yes; inside the `selectionCell` set, which each checkbox position prints |
| `table_group_summary` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | A group's summary row, at the group's last record while the table summarizes | `<twig:SylamentTables:SummaryRow>` | no |
| `table_summary` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The page and all-records summary rows, while the table summarizes | `<twig:SylamentTables:Summary>` | no |
| `table_empty_state` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The empty state, the `emptyState()` template or the default one, while no record exists | the custom empty state, or `<div class="sy-ta-empty-state">` | no |
| `table_filters_below_content` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The filters panel below the content, while `filtersBelowContent` | `<div class="sy-ta-filters-below-content-ctn">` | no |
| `table_pagination` | [`partials/Table/index.html.twig`](../../../packages/tables/templates/partials/Table/index.html.twig) | The pagination, while `footerVisible` | `<twig:SylamentSupport:Pagination>` | no |

## Details

### A `Markup` record title reaches its readers as its markup

A title attribute that reads a `Markup` is cast to its markup string by both record-title getters ([`Table::getRecordTitle()`](../../../packages/tables/src/Table/Concerns/HasRecords.php), panels' [`Resource::getRecordTitle()`](../../../packages/panels/src/Resources/Resource.php)), so a heading message such as `Edit {label}` shows its tags escaped; Filament's panel `getRecordTitle()` returns the `Htmlable` itself (`HasLabels::getRecordTitle()`).
Decoding it to text at the cast is not safe: `AttachAction`'s and `AssociateAction`'s record select take the title as an option label, which the select writes with `innerHTML` once `allowHtml()` is on, so a decoded title would turn its escaped user text into live markup.
**Next step:** read the title as its text at the readers that print text (the message arguments, the reorder description), or escape the option labels when the record select allows HTML, then decode at the cast and pin a `Markup` title with an entity.

### `columns()` takes columns only, and does not push

Filament's `columns()` accepts three kinds of member — `Column`, `ColumnGroup` and a `Columns\Layout\Component` — resets the column, group and layout properties, and delegates to `pushColumns()`, which sorts each member into the flat `$columns` map, the `$columnsLayout` list and the `$columnGroups` map, then walks the result to cache each column's action.
Sylament's takes `array<Column>`, evicts the replaced set's column actions, resets the column map and the visible-column memo, keys the map by [`getName()`](column.md), binds itself to each member, and then walks the set to cache every column action that is an `Action`.

What is missing is the group and layout tier: `ColumnGroup` and the layout columns are unported ([README](README.md#unported)), so there is no member for `pushColumns()` or the group and layout getters to sort.
What is kept is the shape that matters — `columns()` **resets** rather than appends, so a second call replaces the set and every column can reach the table and, through it, the host.
`pushColumns()` is the public append seam that arrives with the column groups and layouts, not with record grouping, which appends no column at all.

### The table partial renders no in-flight loading indicator

Filament renders `generate_loading_indicator_html()` wherever a control waits on a request: under `wire:loading` / `wire:target` in the reorder banner while `reorderTable` runs and in a sort header while its `sortTable()` runs, beside the selection banner's count while its Alpine `isLoading` flag is set, and in the search field's prefix through the input wrapper's `wire:target`.
The port renders support's [`LoadingIndicator`](../support/loading-indicator.md) only in the lazy-loaded window's loading block, beside the screen-reader `table.loading` text, whose English is `Loading` against Filament's `Loading...`, so a polling table repaints on arrival with no interim state, the search field's prefix holds its icon alone, and the selection banner has no spinner beside its count.
Filament's empty state also swaps its icon for a large loading indicator while a `LOADING_TARGETS` request runs, through a `wire:loading.remove` / `wire:loading` pair on the two ([`HasEmptyState.php`](../../../vendor/filament/tables/src/Table/Concerns/HasEmptyState.php), in `generateEmptyStateHtml()`); the port's empty state renders its icon alone ([table partial](../../../packages/tables/templates/partials/Table/index.html.twig), its empty-state block).
UX LiveComponent's `data-loading` is the counterpart of `wire:loading`, and the partial uses it only to disable a column action's button; no indicator is wired to it.

### The lazy-loaded loading block renders a large indicator in a fixed-height box

Filament's lazy-loaded window is a `div.fi-ta-table-loading-ctn` carrying `role="status"`, `aria-busy` and `aria-live="polite"`, holding the screen-reader `table.loading` text and then an `aria-hidden` `fi-loading-placeholder-content` wrapper ([`HasContent.php`](../../../vendor/filament/tables/src/Table/Concerns/HasContent.php), in `generateContentHtml()`).
The wrapper prints `getLoadingPlaceholder()` when the table sets one through support's [`HasLoadingPlaceholder`](../../../vendor/filament/support/src/Concerns/HasLoadingPlaceholder.php), which `Table` composes, and otherwise support's [`loading-placeholder`](../../../vendor/filament/support/resources/views/components/loading-placeholder.blade.php) view, a small loading indicator beside a visible loading label.
[`container.css`](../../../vendor/filament/tables/resources/css/container.css) sizes the block `min-h-32` in its `.fi-ta-table-loading-ctn` rule, so a taller placeholder grows it.
The port's block renders a `2xl` [`LoadingIndicator`](../support/loading-indicator.md) beside the screen-reader text, with no visible label and no `aria-live` ([table partial](../../../packages/tables/templates/partials/Table/index.html.twig), its loading block), [`table.css`](../../../packages/tables/assets/src/styles/components/table.css) fixes its height at `h-32` in `.sy-ta-table-loading-ctn`, and `Table` has no `loadingPlaceholder()`.
Next step: port support's `loading-placeholder` view as a Twig component and `HasLoadingPlaceholder` as a support trait `Table` composes, render the custom or the default placeholder in an `aria-hidden` wrapper after the screen-reader text, add `aria-live="polite"`, relax the height to `min-h-32`, and assert the block in the lazy-loaded render test.

### The loading skeleton waits for a loading state

Filament's `loadingSkeleton()` sets a flag (`HasLoadingSkeleton.php`), and a table that has it puts `fi-ta-content-loading` on `fi-ta-content-ctn` through `wire:loading.class.delay` while a `LOADING_TARGETS` request runs (`generateContentHtml()` in `HasContent.php`), and the record checkbox and each column's content render over a skeleton block while the class is on (`generateRecordsHtml()` in `HasRecords.php`, and `generateGridRecordsHtml()`).
[`content.css`](../../../vendor/filament/tables/resources/css/content.css) gives the class three variables a theme sets, `--loading-skeleton-animation` (a pulse, `none` under `prefers-reduced-motion`), `--loading-skeleton-bg` and `--loading-skeleton-border-radius`, and turns pointer events off on the records while it is on.
The port's table renders no in-flight state at all ([above](#the-table-partial-renders-no-in-flight-loading-indicator)), so its content wrapper, `sy-ta-content-ctn` ([divergence](#the-partial-emits-no-header-scaffolding-and-only-its-content-wrapper-scrolls)), never carries the class and the skeleton has nothing to hang on.
**Next step:** once the table has an in-flight state, port `loadingSkeleton()` with Filament's signature, toggle a `sy-ta-content-loading` class from UX's `data-loading` on `sy-ta-content-ctn`, and define the three variables as `--sy-loading-skeleton-*` tokens, Filament's contract under the `--sy-` prefix.

### Sorting stays live through a reorder request, and a failed drag keeps its order

Filament's `finishTableReorder()` disables the Sortable instance until the request settles, and after a failed request `$refresh()`es the component to recover the server's order, falling back to sorting the rows back into the order the move began from ([`table.js`](../../../vendor/filament/tables/resources/js/components/table.js), in `finishTableReorder()`).
Support's [sortable controller](../support/sortable.md) exposes neither a pause nor a sort, so the port's rows stay draggable while a write is in flight, UX queueing a second drag's write after the first, and a failed drag leaves the rows in the dragged order until the next render; neither is announced.
Next step: give support's sortable controller a way to pause and to restore an order, and have the table controller pause it for the request and restore the order after a failure.

### The record-link attribute setter registers a repeated array twice

Filament's `extraRecordLinkAttributes($attributes, merge: true)` returns early when `$attributes` is an array strictly equal to one already in the list ([`HasRecordUrl.php`](../../../vendor/filament/tables/src/Table/Concerns/HasRecordUrl.php), in `extraRecordLinkAttributes()`), and appends every closure registration.
The port's [`extraRecordLinkAttributes()`](../../../packages/tables/src/Table/Concerns/HasRecordUrl.php) appends unconditionally, the same gap support's trait carries ([has-extra-attributes.md](../support/has-extra-attributes.md#merging-the-same-array-twice-registers-it-twice)), so an array merged twice is registered twice.
Next step: add the `is_array($attributes) && in_array($attributes, …, true)` early return and pin a repeated-array merge.

### A table identifier also keys the session state and the query string

Porting `identifier()` and `getIdentifier()` adds Filament's `'.' . hash('sha256', $identifier)` segment to `getTableSessionKey()`, and `getQueryStringIdentifier()`'s `?? $this->getIdentifier()` fallback.
Delete this entry when the row lands.

## Semantics

### The visible set asks each column twice, and is memoized until `columns()` is called again

`getVisibleColumns()` filters on `getCloneForRecord(null)->isVisible() && !isToggledHidden()`, the first half asking [a copy of the column with no record bound](column.md#a-table-wide-read-asks-a-copy-of-the-column-with-no-record-bound), and the second half reaches `isToggleable()`, which asks `isHidden()` again — so one walk evaluates a column's `visible()` closure **twice**, as Filament's does.
A closure with a side effect (a counter, a log line, a query) therefore fires twice per walk, which is the reason to keep such closures pure.

The walk itself is memoized on `$cachedVisibleColumns`, because the header, the row loop and the eager-loading pass each read it and the toggle half hops Column → Table → host → the applied column state on every column.
Two things clear it: `flushCachedVisibleColumns()`, the seam a host takes after writing new column state within one request, and `columns()` itself, because re-declaring the columns mid-request is how a reorder lands.
Nothing else invalidates it — a column mutated in place after the first read keeps its old verdict for the rest of the request.

### A `Markup` header label swaps the sort control for a `<span>` that names its three events

A column label is `string|Markup|Closure|null`, and a `Markup` label may contain interactive markup, which is invalid inside a `<button>`.
The header cell follows vendor and swaps the sortable trigger to a `<span role="button" tabindex="0">` when the label [is `Markup`](../../../packages/support/src/Twig/Extension/MarkupExtension.php); a plain string keeps the `<button>`.

The swap costs three bindings rather than one.
A `<button>` gets Stimulus's default event for free, so `data-action="live#action"` is enough; a `<span>` has no default event, and Stimulus **skips a bare action on it silently** — no error, no console warning, a header that simply does not sort.
So the span names `click`, `keydown.enter` and `keydown.space` explicitly, chained through the `|stimulus_action` filter into the one source the sort control's [`sy_attrs()`](../../../packages/support/src/Twig/Extension/AttributeExtension.php) call takes beside its plain attributes.

### The cell wrapper interleaves the column arms with the record ones

Every cell renders inside a wrapper element chosen from **both** tiers at once: an `<a>`, a `<button>` or a `<div>`, decided by one match in which the record and column conditions are interleaved rather than layered — vendor's, ported verbatim:

- the `'a'` arm is `(columnUrl or (recordUrl is not null and columnAction is null)) and not columnHasStateBasedUrls and not isColumnClickDisabled`,
- the `'button'` arm is `(columnAction or recordAction is not null) and not columnHasStateBasedUrls and not isColumnClickDisabled`,
- everything else is a `'div'`, including every cell while [reordering](#the-drag-control-mounts-per-mode-where-vendors-instance-outlives-every-render), which is vendor's `$isColumnClickDisabled` reached through its `|| $isReordering` half.

Four consequences a layered reading gets wrong.
The column arms **override** the record ones rather than sitting above them: a column URL wins the `href` (`columnUrl ?: recordUrl`), and a column *action* suppresses the record URL's anchor entirely — that is what `recordUrl is not null and columnAction is null` says.
The **new-tab** read is per arm with it — `columnUrl ? column.shouldOpenUrlInNewTab : openRecordUrlInNewTab` — so `shouldOpenRecordUrlInNewTab()` is not the only source.
`getExtraRecordLinkAttributes()` spreads only under `columnUrl is null and recordUrl is not null`, because the record's link attributes belong to the record's link, and it spreads [under the derived pair](#the-record-anchor-spreads-its-extra-attributes-first-so-the-derived-pair-wins).
And a column whose URL is a function of its own state ([`hasStateBasedUrls()`](column.md#geturl-answers-by-argument-count-so-a-closures-parameter-name-changes-the-dom)) renders a `div` and lets its own partial draw one anchor per item — that negation has no record-level twin at all.

The `<button>` arm's live wiring branches three ways, and Twig cannot type-sniff a closure against an `Action`, so the choice is made in PHP by [`Column::getActionKind()`](column.md): `action` mounts through the record-action wiring under the **action's** own name (`columnAction.getName`, not the column's — the two coincide only when the column happens to name its action after itself), `closure` calls the host's [`callTableColumnAction()`](has-columns.md), and `null` falls through to the record action unchanged.
Each arm builds its whole attribute map **before** the single `sy_attrs()` call, so one arm's wiring is the element's only `data-action`, because two wiring sources meeting there would [append](../support/component-attribute-bag.md#merge-also-appends-data-controller-and-data-action-each-token-once) and bind both.

The `action` arm only resolves because the table-tier `columns()` caches the instance: after binding each column it walks the set again and `cacheAction()`s every `action()` that is an `Action` rather than a closure, so `Table::getAction()` — the map actions' `resolveTableAction()` reads — knows the name the wrapper mounts.
Without it the mount unmounts silently, because `cacheMountedActions()` swallows the `ActionNotResolvableException`.
Vendor's loop is ported as it stands, so none of the `defaultSize`/`defaultTemplate` the record arm applies is applied here: a column action is mounted from the cell, never rendered as a trigger.

A second `columns()` call evicts the replaced set's actions through `removeCachedActions()`, as Filament's does, and keeps any action another list or a column still holds.

### `getRecords()` delegates to the host and fetches nothing

`Table::getRecords()` reads `$this->getLiveComponent()->getTableRecords()`, and that is Filament's shape too, not a stub.
The `Table` owns the *declaration* (`records()` stores a closure) while the host owns the *resolution*: it evaluates the closure, normalizes the result, and caches it for the request.
Reading `getRecords()` as the fetch point and adding caching or evaluation here would duplicate — and diverge from — the host's copy in [`HasTable::getTableRecords()`](has-table.md).
The direction of the call is the thing to keep: table → host, never the reverse.

`getRecordKey($record)` is the same one line against [`getTableRecordKey()`](has-table.md#object-records-are-keyed-by-a-readable-id-rather-than-an-eloquent-key), and reads the same way: the *convention* for identifying a record is the host's for **rendering** — the key a row renders, is ticked and mounts an action under — and the table is the seam a template or a column reaches it through.
Reading a key back is not the host's on the query lane, where every read decodes through `RecordKey`, which is why an override answering another key is refused there ([has-table.md](has-table.md#an-overridden-gettablerecordkey-keys-the-rows-and-the-query-lane-reads-keys-back-through-the-codec)).
That is why the contract carries `getTableRecordKey()` rather than the table carrying a resolver of its own — a second implementation of the `id` read would be one more place to keep in step with [`InteractsWithRecord::resolveRecordKey()`](../actions/action.md).

### `getRecords()` unwraps the paginator, and `getPaginator()` is the only seam to it

`Table::getRecords()` returns `array` — never a `Paginator` — even when the host's `getTableRecords()` returned one: it unwraps with `$records instanceof Paginator ? $records->getRecords() : $records`.
So the row loop is written once and reads the same shape on a paginated and an unpaginated table, and `records is empty` in the partial means *this page is empty*, which is what the empty state should say.

Filament has no such method because its `getRecords()` **is** the paginator — Laravel's implements `IteratorAggregate`, so `@foreach ($records as $record)` walks the page while `$records->links()` renders the footer off the same object.
Sylament's [`Paginator`](../support/pagination.md) is iterable too, so that shape was available; splitting it is what keeps the template's two readers honest about what they need.
The counts a footer wants are reached through `getPaginator()`, which returns null on an unpaginated table — so the partial's `footerVisible` is the carrier's presence plus a gate on what it counts, and it needs no second `isPaginated()` read.
With a known total the gate is `getTotalRecordCount > 0`, suppressing the chrome for a table with no records at all, and the total is what it tests rather than the page: a page **past the end** is empty and still renders the footer, which is the only way back for a user who paged past the data.
A [simple carrier](../support/pagination.md#one-carrier-expresses-both-shapes-rather-than-a-length-aware-and-a-simple-sibling) has no total to gate on, so the null arm asks what it does know — `count > 0 or not onFirstPage or hasMorePages` — which suppresses exactly one shape, the first page of an empty simple table, and keeps the past-the-end footer for the same reason the total arm does.
Treating a null total as visible on its own would put an empty footer under every empty simple table.

The trap to avoid when extending either: `getRecords()` must not start returning the carrier "when there is one", and `getPaginator()` must not start building one when there is not.
Both would put the same information behind two shapes.

### `aria-sort` is dropped with null, because `false` would render as a string

The header cell's `aria-sort` is computed as `isColumnSortable ? (… 'ascending' : 'descending' : 'none') : null` — the unsortable arm is `null` and not `false`, which reads like an arbitrary choice between two falsy values and is not.
`false` drops an attribute in [`ComponentAttributeBag::toScalarAttributes()`](../support/component-attribute-bag.md) *except* for an `aria-` name, which the bag converts to the **string** `"false"` first — ARIA states being string-valued, where `aria-hidden="false"` genuinely differs from an absent attribute.
So the `false` arm would emit `aria-sort="false"` on every unsortable column: an invalid token for that particular attribute, whose vocabulary is `ascending`/`descending`/`other`/`none`.

The general rule the rest of the partial relies on holds — `null` and `false` both drop — and this is the one family where they differ.
Reach for `null` whenever the intent is *no attribute*, and keep `false` for a genuine boolean attribute (`disabled`) outside the `aria-` namespace.

### The row and cell morph keys disagree on `record` vs `records`

A row's key is `{hostId}.table.**records**.{recordKey}` and a cell's is `{hostId}.table.**record**.{recordKey}.column.{columnName}` — plural on the row, singular on the cell, for the same record and the same host.
It reads like a typo in one of the two.

It is Filament's, copied deliberately: [`HasRecords.php`](../../../vendor/filament/tables/src/Table/Concerns/HasRecords.php) writes `.table.records.` on the `<tr>` and [`Column.php`](../../../vendor/filament/tables/src/Columns/Column.php) writes `.table.record.` on the `<td>`.
The strings are opaque — nothing parses them, they only have to be *stable* and *distinct* — so the asymmetry costs nothing, and "correcting" it would silently break any consumer that matched Filament's shape, which is the one thing porting the value verbatim buys.
Keep both spellings if this template is ever restructured; they are not two spellings of one constant.

### The host binding is required, where the schemas one is optional

`Table::make()` takes a non-optional `InteractsWithTable`, and `BelongsToLiveComponent::$liveComponent` here is a plain non-nullable property with no `getLiveComponentOrNull()` peek — deliberately unlike the same-named schemas trait ([`belongs-to-live-component.md`](../schemas/belongs-to-live-component.md)), whose property is nullable because a `Schema` can be built standalone for a preview render.
A table cannot: it reaches its records only through the host, so an unbound table has nothing to render and the binding is a constructor-time requirement rather than a later optional attachment.
Both packages ship a trait called `BelongsToLiveComponent` with different nullability — check the namespace before assuming which one you have.
This matches Filament, whose `Table\Concerns\BelongsToLivewire` is likewise non-nullable against schemas' nullable one.

### The record anchor spreads its extra attributes first, so the derived pair wins

`extraRecordLinkAttributes()` lets a caller put arbitrary attributes on the record's `<a>`, which is the [cell wrapper's](#the-cell-wrapper-interleaves-the-column-arms-with-the-record-ones) `'a'` arm.
That arm builds its hash as `{...recordLinkAttributes, href: columnUrl ?: recordUrl, ...(newTab ? {target: '_blank'} : {})}` — the caller's bag **first**, the derived pair after it.
A Twig hash literal is last-wins, so that ordering is what makes `href` and the new-tab `target` unoverridable from the bag.

The order reads backwards and is vendor's outcome exactly.
Blade emits `generate_href_html($recordUrl, …)` *before* `{{ $getExtraRecordLinkAttributeBag($record) }}`, and duplicate attributes in HTML are **first**-wins — so vendor's first-emitted `href` is the one the browser keeps.
Ours reaches the same place through the opposite spelling, because `sy_attrs()` merges a hash where the last writer wins.
Get it the other way round and it is not a cosmetic difference: `getRecordUrl()` pushes its answer through [`sanitize_url()`](../support/helpers.md), and a bag-supplied `href` would be a documented way around that sanitizer.

`target` is the one key that behaves differently from `href`, and deliberately: it is only in the literal when the new-tab flag is true, so a caller *can* set a `target` of their own on a table that opens no new tab, and cannot contradict one that does.
Everything else in the bag lands untouched, escaped like any other attribute — the values carry no markup risk, which is why the concern the setter's docblock names is the URL rather than the escaping.

### The record title reads the attribute through the accessor and falls back to the label

`getRecordTitle()` tries the `recordTitle()` closure first — the record injected by name and by type — then `recordTitleAttribute()` read through schemas' [`PropertyAccessor::getFromRecord()`](../schemas/property-accessor.md), then the record label.
The attribute arm swallows an `AccessException` and treats a blank or non-scalar value as absent, so a missing property, a null column and an object column all answer the label rather than throwing or rendering an empty title — the same fallback panels' `Resource::getRecordTitle()` uses.

The return type is therefore `string`, never null: the label always answers.
That is what makes actions' unconditional table hop ([action.md](../actions/action.md#a-table-bound-action-titles-and-labels-through-its-table)) terminal — a table-bound action never reaches its host's title hook, because the table's answer is always filled.

### A header template replaces the header band, and a content template the records table

`header()` takes a `Markup` or a `Template` as Filament's takes a view, and its getter renders it; once set, it renders inside `table_header` in place of the heading, the description and the header actions, as `generateHeaderContentHtml()` does, and its `tables::header.before` and `.after` hooks stay around it.
`content()` and `contentFooter()` take the same values and their getters return them unrendered, as Filament's return the view: the partial renders the content with `records` and the footer with `records` and `columns` merged over the template's own context (`HasContent::generateCustomContentHtml()`, Filament's `@internal` name, public here because the partial calls it), so each render with that data renders afresh.
An override of `table_content` replaces the `content()` layout along with the rest of the region; the partial renders that layout through `generateCustomContentHtml()`, which is `@internal` as Filament's is, so an override that keeps a `content()` layout overrides a narrower block instead.
A content template renders only once the records have loaded and one exists, in place of the records table, with its footer below it, and the footer renders only beside a content template, as Filament's does; with no record, the empty state renders instead, and a table with a content template renders no records table even with a column searchable individually.
Filament's content header (the page checkbox and the sorting selects) and its summary table under the content are not rendered beside a content template, since both belong to the card layout that [waits on the layout columns](#the-card-layout-settings-wait-on-the-layout-columns).

### The header and the record labels may be messages, translated in the getter

`heading()`, `description()`, `recordLabel()`, `pluralRecordLabel()` and `recordTitle()` take a message, and each getter translates it through the table's translator before anything tests, casts or pluralizes it, so `getRecordLabel()` and `getPluralRecordLabel()` still answer plain strings.
With no record label and no record class, `getRecordLabel()` answers the translated `table.default_model_label` message.
`plural()` stays English, so a translated singular `recordLabel()` needs its own `pluralRecordLabel()`: without one, the plural is derived from the translated singular by English rules.

### `reorderable()` without a column turns reordering off

The column is the argument, and `isReorderable()` asks for a filled one, so a bare `reorderable()` sets none and the table does not reorder; it also clears a column an earlier call named, which is what lets `reorderable($canReorder ? 'position' : null)` switch reordering off.

### A `reorderable()` call without a condition keeps the one set before

The column and direction are replaced on every call, while a null condition leaves the stored one, as Filament's does.
So a condition set by `Table::configureUsing()` or an earlier call (`reorderable('position', false)`) survives a later `reorderable('position')`, and the table offers no reordering until a call passes `condition: true`.

## Divergences

### `columns()` refuses two columns of one name, where Filament's keyed write keeps the last

Filament's `pushColumns()` writes each column into the map under its name, so a second column of a name replaces the first without a word, and the replaced column's header, cells and action vanish.
Sylament's `columns()` throws a `LogicException` naming the column and the fix (give the second its own name and a `state()`) before it touches the set the table holds, so a refused call leaves the table as it was.
A name is the key everything else reads a column by (sorting, searching, toggling, the wire), so the second column could never have been reached by it; a developer who means two columns over one attribute gives each its own name and a `state()`.

### The card layout settings wait on the layout columns

`contentGrid()` and `stackedOnMobile()` configure the **card** rendering rather than the table one: `contentGrid()` lays out the records Filament renders from a column layout as a grid of cards, and `stackedOnMobile()` is the responsive half of that layout, whose point is the label-above-value stack a `<td>` cannot make.
Neither has anything to switch on until `Columns\Layout`'s `Split`, `Stack`, `Panel` and `Grid` exist, and the port has no `Columns\Layout` namespace.
`content()` and `contentFooter()` ship, since a template of the application's own needs no column layout ([semantics](#a-header-template-replaces-the-header-band-and-a-content-template-the-records-table)), but the content header and the summary table Filament renders beside a content or a column layout wait with the card layout.
[`RecordActionsPosition::AfterContent` renders nothing](has-actions.md#the-four-rendered-positions-collapse-to-two) for the same reason.

### The partial emits no header scaffolding, and only its content wrapper scrolls

Filament's `CanBeRendered::generateTableHtml()` nests the table five deep — `fi-ta` > `fi-ta-ctn` > `fi-ta-main` > `fi-ta-content-ctn` (`HasContent::generateContentHtml()`, left out for a content layout with no records) > `table.fi-ta-table` — and renders the two header containers (`fi-ta-header-ctn` in `fi-ta-main`, `HasHeader::generateHeaderHtml()`; `fi-ta-header-toolbar` in `fi-ta-header-ctn`, `HasToolbar::generateToolbarHtml()`) **unconditionally**, each behind an `x-show` that reads the client's selection count and an `x-cloak` that is set only while the server-side condition is false, so a toolbar holding only bulk actions appears the moment a record is ticked.
Sylament's partial is four deep — `sy sy-ta` > `sy-ta-ctn` > `sy-ta-content-ctn` > `table.sy-ta-table` — with the empty state a sibling after `sy-ta-content-ctn`, as vendor's `generateEmptyStateHtml()` follows `generateContentHtml()`, and with no `sy-ta-main` and no `sy-ta-header-ctn`.
The content wrapper renders on every table, where vendor leaves it out for a `content()` layout with no records, so it always holds the result-count region, and with nothing else in it it takes no height.
Its two bands, `sy-ta-header` (heading, description and the header actions, with the adaptive-position class from [`header.css`](../../../packages/tables/assets/src/styles/components/header.css)) and `sy-ta-header-toolbar` (toolbar actions, search, the filters trigger, the grouping selector and the column manager), render only when something would go in them, because the whole partial re-renders server-side.
The bulk-only case is the table controller's instead: a [bulk-only toolbar action is wrapped](has-actions.md#a-bulk-only-trigger-is-hidden-by-a-wrapper-span) in an element the controller hides while nothing is selected.

Vendor's `<table>` carries an `aria-label`, the table heading reduced with `strip_tags()` and trimmed or else the plural record label, and the partial renders the same through `striptags|trim` and `component.getPluralRecordLabel`; the grid-content layout puts the plural record label on its `role="list"` wrapper instead, which arrives with the layout columns.
Vendor's screen-reader result-count region (`HasRecords::generateResultCountHtml()`) sits first in `fi-ta-content-ctn`, and the partial renders it first in `sy-ta-content-ctn` once the records load, above the table or the `content()` template, and never while a lazy-loaded table has not loaded.
It reads the paginator's total, or the page's record count when the paginator carries no total or the table is unpaginated, through `table.result_count` as an ICU plural (`=0` for "No results").
The class names are reserved by the Filament originals, so a container that returns with the first feature it holds needs no new name.

The toolbar has two children, as Filament's does: a start-aligned group (reordering, toolbar actions, the grouping selector) and `.sy-ta-header-toolbar-end` (the search field, the filters trigger and the column manager), pushed to the end by `ms-auto` on the named class rather than by a positional selector.
Naming the group is what keeps [the start group](has-actions.md#the-toolbars-start-group-carries-its-own-class-and-renders-only-when-it-has-content) a rule of its own.
Vendor's `HasContent::generateContentHtml()` stamps `fi-fixed-positioning-context` beside `fi-ta-content-ctn` on that wrapper, so a select dropdown inside the table's content escapes the content's overflow, and the partial stamps `sy-fixed-positioning-context` beside `sy-ta-content-ctn` the same way ([the modal's entry](../support/modal.md#the-modal-is-a-fixed-positioning-context)).

The horizontal scroll is the content wrapper's alone, `overflow-x-auto` on `.sy-ta-content-ctn` in [`table.css`](../../../packages/tables/assets/src/styles/components/table.css) as vendor's `content.css` puts it on `fi-ta-content-ctn`, so the header, the toolbar, the indicators and the filters above or below the content stay in place while a wide table scrolls under them.
The outer `.sy-ta-ctn` clips instead, with `overflow: clip`, which makes no scroll container, so the head's gray and a striped, hovered or selected row stay inside its rounded corners whatever sits first or last in it.
Vendor clips `fi-ta-ctn` only while it has no header and rounds the content wrapper's bottom only while it has no footer (`container.css`'s `fi-ta-ctn-with-header`, `content.css`'s `fi-ta-ctn-with-footer`), two server-side markers the partial does not compute, and the clip on every table is why the toolbar's dropdowns still teleport ([has-filters.md](has-filters.md#the-filters-panel-teleports-because-the-table-container-clips-the-toolbar-too)).
The pagination footer scrolls sideways on its own, `overflow-x-auto` on `.sy-ta-ctn .sy-pagination`, because the port renders the page list at every width where vendor swaps it for a previous and next pair on a narrow screen ([pagination.md](../support/pagination.md#the-responsive-arms-are-dropped-with-the-mobile-layout-they-serve)), so the clip would otherwise cut its last items off there.

### The drag control mounts per mode, where vendor's instance outlives every render

Filament stamps `x-sortable` on the `<tbody>` whenever the table `isReorderable()` — the *capability* — and gates only the per-row `x-sortable-item` / `x-sortable-handle` on `isReordering()`, the *mode*.
So its Sortable instance exists on every render of a reorderable table and is simply childless while the mode is off.
Ours stamps [`sylament--support--sortable`](../support/sortable.md) on the `<tbody>` only while `isReordering` is true, so the instance is created when the mode opens and gone when it closes.

The reason is what a Stimulus controller costs across a morph.
UX re-renders the table into the same DOM, so an always-mounted control would have to survive idiomorph rewriting the rows underneath it — and SortableJS binds listeners to the child elements it was given.
It would then need either a `data-live-ignore` island (which would freeze the rows the server is trying to update) or a re-initialization on every morph, and the reward for either is an instance that can do nothing, because there are no `[data-sortable-item]` children to drag until the mode is on.
Mounting per mode makes `connect()` and `disconnect()` line up exactly with the window in which dragging is legal, and it is the same reason the poll attribute is dropped rather than ignored while reordering ([the timer is ours](can-be-lazy-loaded.md#the-poll-interval-parses-strictly-and-carries-no-livewire-modifiers)).

The animation duration stays Filament's: it is [support's shared `HasReorderAnimationDuration`](../../../packages/support/src/Components/Concerns/HasReorderAnimationDuration.php), composed by the table's `CanReorderRecords` exactly as Filament's composes its own `Support\Concerns\HasReorderAnimationDuration`.
A drag starts from the row's `[data-sortable-handle]` button alone, where Filament marks the whole `<tr>` `x-sortable-handle`, and no cell is clickable during the mode, because the [cell wrapper](#the-cell-wrapper-interleaves-the-column-arms-with-the-record-ones) falls back to a `div` while reordering, which is vendor's `$isColumnClickDisabled` carrying `|| $isReordering`.
The handle is `aria-hidden` and out of the tab order with no name, as Filament's is, because the [move buttons](#the-reorder-cell-names-its-hooks-for-any-list-and-ids-its-description-by-the-encoded-key) are the keyboard and screen-reader path.

### The reorder cell names its hooks for any list, and ids its description by the encoded key

Filament's reorder cell renders the hidden handle, a screen-reader description reading `table.reordering.position` (the record title when the table has `recordTitle()` or `recordTitleAttribute()`, else the key, with the row's place and the count), and two screen-reader `tabindex="-1"` buttons, `table.actions.move_record_up` and `move_record_down`, described by it and disabled at the ends ([`CanReorderRecords.php`](../../../vendor/filament/tables/src/Table/Concerns/CanReorderRecords.php), in `generateReorderingIndicatorHtml()` and `generateRecordReorderControlsHtml()`); the partial renders the same, calling the host's [`moveTableRecord()`](host-can-reorder-records.md#movetablerecord-asks-the-reorder-mode-and-moves-only-among-the-listed-records).
Its hooks are `data-reorder-description` (holding the record key), `data-reorder-label` and `data-reorder-direction` where Filament's are `data-table-reorder-*`, because the [announcer](#a-move-is-announced-once-its-own-request-lands-from-a-token-message) that reads them knows no table; a button finds its record through the description its `aria-describedby` names, where Filament's passes the key inline, since a Stimulus action param would cast a numeric key to a number.
The description's id is `{hostId}.table.reorder.{key}` with the key `url_encode`d, as the group row's id is, where Filament's hashes it with `md5()`: Twig has no hash filter, and the encoding is injective and leaves no whitespace to split an `aria-describedby`; a record key rather than the row's place, because idiomorph pairs nodes by id and a positional id would pair a description with the wrong record on the render a move triggers.
An array row is named by its key, as Filament's `instanceof Model` test names it, and the partial tells it by `is iterable`, so an object row that is itself iterable is named by its key too.
`reordering.position` formats its two numbers with ICU's `number`, where Filament's prints them bare, so they read as the announced copy's do.
The cells carry two Sylament-only hooks, `sy-ta-reorder-handle-cell` on the handle's `<td>` and `sy-ta-reorder-header-cell` on the empty `<th>` above it, where Filament's cells have no class of their own.
`sy-ta-reorder-handle`, `sy-ta-reorder-indicator` and `sy-ta-table-reordering` are Filament's `fi-ta-reorder-handle`, `-reorder-indicator` and `fi-ta-table-reordering` behind the prefix.
Filament's `fi-ta-reordering` is not emitted, and neither is `fi-ta-row-not-reorderable` (its only user is the individual-search row, [recorded there](can-search-records.md)); `sy-ta-table-reordering` is the one reordering marker.

### A move is announced once its own request lands, from a token message

Filament's reorderable table renders an empty `wire:ignore` screen-reader `role="status"` span whether or not it is reordering ([`CanBeRendered.php`](../../../vendor/filament/tables/src/Table/Concerns/CanBeRendered.php), in `generateTableHtml()`), and `table.js` records each move or drag as `{recordKey, direction, before}`, awaits the request, and in the next frame writes `table.reordering.moved` into the span only when the record's index among the keys both orders share changed.
The port's span carries `data-live-ignore`, UX's `wire:ignore`, under an id of the host so idiomorph pairs it across renders, and the table controller is its only writer, through [`ReorderAnnouncer`](../../../packages/support/assets/src/utils/reorder_announcer.ts), which takes any list's descriptions, status, message and locale from its caller.
The announcer awaits the promise `component.action()` returns, which UX resolves only once that request's re-render is morphed in, so an earlier request's `render:finished` is never taken for the move's; UX resolves it on its error branch as well, so a response its `response:error` hook saw is never announced.
The message reaches the controller as the `movedMessage` value, the catalogue's text with `label`, `position` and `count` set to `__LABEL__`, `__POSITION__` and `__COUNT__`, replaced in one pass by a function so a label holding a token or a `$&` stays literal, the numbers formatted by `Intl.NumberFormat` in the table's `locale` value with the browser's default grouping, where the selection count forces `useGrouping: 'always'` to match the server's ICU and Filament prints them bare.
A drag's `before` is rebuilt from the [sortable](../support/sortable.md) `end` detail, the item put back at its `oldDraggableIndex`, because the control dispatches no start event.
While a move waits, a further button press is refused as Filament's is, though the buttons carry no `aria-disabled` for it, because UX re-applies a client-set attribute after its morph; a drag is still written, untracked.
Focus is left where the press left it, as `table.js` leaves it; the announcer's hand-on to the moved item's control, which forms' `reordering.js` does, is an option the table leaves off.

### Every rule in `table.css` is scoped under the `.sy-ta` root, one class above vendor's

Filament ships no `.fi-ta` rule at all — `.fi-ta-ctn`, `.fi-ta-table`, `.fi-ta-header-cell`, `.fi-ta-cell`, `.fi-ta-row`, `.fi-ta-actions` and `.fi-ta-empty-state` are each a top-level selector in a file of its own.
[`table.css`](../../../packages/tables/assets/src/styles/components/table.css) wraps all seven in one `.sy-ta { … }` block.
That is what lets the seven collapse into a single stylesheet, and it is what matches the `div.sy.sy-ta` root the partial always emits: deliberate scoping, not a nesting habit.

It costs exactly one class of specificity on every rule the file ships, and the shift is uniform: `.fi-ta-cell` at (0,1,0) becomes `.sy-ta .sy-ta-cell` at (0,2,0), `.fi-ta-ctn` becomes `.sy-ta > .sy-ta-ctn`, and each nested arm moves with its parent — `.fi-ta-cell .fi-ta-col` at (0,2,0) becomes `.sy-ta .sy-ta-cell .sy-ta-col` at (0,3,0).
Nothing *inside* the file changes, because every rule gains the same class; what changes is what an outside rule has to beat.

An application's unlayered rule beats every table rule at any specificity, as it beats Filament's, since both ship in the `components` layer.
The surcharge matters only to a rule inside that same layer, such as a component class of the application's own Tailwind build: a single class (`.sy-ta-cell`, (0,1,0)) loses there wherever it sits in source order, where against Filament it would win on order alone, so it re-scopes under `.sy-ta` or doubles the class (`.sy-ta-cell.sy-ta-cell`).

[`summary.css`](../../../packages/tables/assets/src/styles/components/summary.css) and the row rules of [`grouping.css`](../../../packages/tables/assets/src/styles/components/grouping.css) are scoped under `.sy-ta` the same way and carry the same surcharge.
The package's other stylesheets declare their roots at top level as vendor does, so a consumer overriding a toolbar, a filter or a column rule pays nothing extra.
The other failure mode the extra class could introduce — a rule that silently never applies because the scope is absent — is closed at the render: the partial emits `sy sy-ta` unconditionally, and the render is asserted to put the table inside an `sy sy-ta` root, so a renamed or dropped root fails there rather than as an unstyled table.

### The morph key is an `id` attribute, not `wire:key`

Filament stamps `wire:key="{{ $this->getId() }}.table.records.{{ $recordKey }}"` on every `<tr>` and `wire:key="....table.record.{{ $recordKey }}.column.{{ $column->getName() }}"` on every `<td>`, so Livewire's morph pairs a row with the same record across a re-render instead of matching by position.
Sylament stamps the *same two strings* as plain `id` attributes.

The value is identical down to the separators, and the [`{{ $this->getId() }}` prefix](has-table.md#the-host-id-is-a-random-liveprop-rather-than-a-framework-component-id) has a port of its own; only the attribute differs, because the two morph libraries key on different things.
Livewire's morphdom reads `wire:key`; UX LiveComponent uses **idiomorph**, which pairs nodes by `id` and has no per-framework key attribute to read.
Emitting `wire:key` here would be a string no library looks at, and idiomorph would fall back to positional matching — the exact failure the key exists to prevent, where deleting one row morphs the next row's DOM state onto the record after it.

Permanent, and it is the same substitution any Livewire → UX template port makes.
The `id` is a real document id, so it is also addressable from CSS and tests, which `wire:key` never was.

### The pivot surface is skipped, because a Doctrine association table with payload is an entity

Filament's `hasPivotRecordKeys()`, `allowDuplicates()` / `allowsDuplicates()` and `selectPivotDataInQuery()` serve the `BelongsToMany` pivot arm: rows keyed by the pivot, duplicate attachments allowed, and pivot columns aliased into the query.
In Doctrine an association table carrying payload is an entity of its own rather than a pivot with casts, so there is no pivot model to key rows by, to allow duplicates of, or to alias columns out of.

### The table controller absorbs four jobs Livewire does with attributes

Filament's `filamentTable` Alpine data ([`table.js`](../../../vendor/filament/tables/resources/js/components/table.js)) carries selection, group collapse and the filters-dropdown positioning.
[`table_controller.ts`](../../../packages/tables/assets/src/controllers/table_controller.ts) (`sylament--tables--table`) carries selection, the grouping half ([grouping.md](grouping.md#collapse-is-keyed-by-title-and-so-is-the-group-break)) and the [reorder announcements](#a-move-is-announced-once-its-own-request-lands-from-a-token-message), leaves the dropdown to support's `Dropdown`, and adds four behaviors that are attributes over there: `wire:poll` for the interval, `x-intersect.once` for the lazy-loaded second request, `x-on:end` for the drag write, and an `x-bind:class` for the selected-row tint.
None of those has a UX LiveComponent counterpart that reads a **table** rather than a page, so each lands in the one controller the table already mounts.

The **selected-row tint**: `#repaint()` toggles `sy-selected` on each checkbox's closest `.sy-ta-row`, the same class Filament's Alpine binds, because the server cannot keep it in step once a tick costs no request.
The **reorder bridge** binds support's non-bubbling `sy:sortable-end` event and turns the new order into the `reorderTable` action, which is the whole drag bridge, because [the drag control never talks to a live component](../support/sortable.md); the move buttons' `move` action sends `moveTableRecord` the same way.
The **poll timer** is started and restarted from `pollIntervalValueChanged()` rather than only at connect, because a morph never re-runs `connect()` and [the attribute is dropped while reordering](can-be-lazy-loaded.md#the-poll-interval-parses-strictly-and-carries-no-livewire-modifiers).
The **lazy-loaded kick** binds no event at all: it fires `loadTable` once on connect, whether or not the table is in view, where Filament's waits for the table to scroll into view, guarded by the flag it reads back out of the store rather than by a field of its own, so a reconnect after the load fires nothing.

The element gate is what keeps the cost proportional, and it is the reason the jobs share one controller.
The partial stamps `stimulus_controller('sylament--tables--table', …)` only when the table is selectable, reorderable, lazy-loaded, polling or grouped — a plain read-only table mounts nothing — and every value the jobs read (`canTrack`, `pageOnly`, `allSelectableCount`, `lazyLoaded`, `pollInterval`, `groupsCollapsedByDefault`, `countMessages`, `pluralLocale`, `locale`, `movedMessage`) rides that one stamp.
A new responsibility widens the gate rather than adding a second `data-controller`.

### The selection controller diverges from `table.js` in four places

The selection half of [`table_controller.ts`](../../../packages/tables/assets/src/controllers/table_controller.ts) ports Filament's `filamentTable` data ([`table.js`](../../../vendor/filament/tables/resources/js/components/table.js)) line for line, minus the arms the port answers elsewhere: the filters-dropdown positioning (support's `Dropdown` owns that here), the two props no caller sets (`maxSelectableRecords` and the entangled `currentSelectionLivewireProperty`), the `mountAction` wrapper that pushed the three models just before mounting — every tick already pushes them, so there is nothing left to flush — the `scrollToTopOfTable` listener, and the `deselectAllTableRecords` browser event the host broadcasts to clear a selection, which lands as a re-render the repaint reads instead.
The controller writes selection through `component.set(model, value, false)` and reads it back through `component.getData(model)`, so a tick costs **zero** requests and the next action carries the whole selection — the reason a JS half exists at all, alongside the tri-state header checkbox, whose `indeterminate` is an IDL-only property no markup can carry.
It re-asserts that state onto the DOM on `connect()` and on the host's `render:finished` hook, because the store — not the server-rendered `checked` attribute — is what wins after the first morph.
These four divergences are behavioral, and all four are deliberate.

**The shift-click range excludes the clicked checkbox.**
Filament's `handleCheckboxClick` pushes every value between the anchor and the clicked box *inclusive*, because there the box's own toggle is an inline Alpine `click` handler that has already run by the time the range is applied.
Ours runs from a delegated `click` listener while the box's own tick is `change->sylament--tables--table#toggleRecord`, which fires **after** the click — so a range including the clicked key would set it and have `toggleRecord` immediately unset it again.
The coupling is worth stating because it lives in the template, not here: **the row checkbox must stay bound to `change`**.
Rebinding it to `click` reverses the two, and every shift-selection silently comes out one record short.

**The tracking count is clamped at zero.**
Filament returns `allSelectableRecordsCount - deselectedRecords.size` raw, which goes negative the moment the deselected list outlives the ceiling that produced it — a filter narrowing the query between morphs is enough.
The count is rendered into the selection banner, so `Math.max(…, 0)` turns a wrong number into a merely stale one.

**With no ceiling, the tracking count is the page's.**
Filament's `(ceiling ?? deselected.size) - deselected.size` evaluates to exactly `0` when the host's `getAllSelectableTableRecordsCount()` is null — the banner disappears while records are in fact selected.
We count the checked boxes on the page instead, the same floor the tri-state header checkbox already works from, so an unbounded tracking selection still reads as "n records selected" for the n on screen.

**Select-all's server arm is a void live action, and its page-only arm never leaves the browser.**
Filament `await`s `$wire.getAllSelectableTableRecordKeys()` and fills the client set from the return value, for both the no-tracking and the page-only case.
UX LiveComponent actions return no value to JS, so the no-tracking arm calls `component.action('selectAllTableRecords')` and lets the host fill its own prop and re-render — the repaint on `render:finished` is what puts the ticks on screen.
The page-only arm needs no round trip at all: the keys it would ask for are the `value`s of the checkboxes already rendered, so it selects those directly.
The tracking arm is Filament's — flag up, both lists empty, zero requests.

### The record link attributes are read once per record, where Filament reads them per cell

`getExtraRecordLinkAttributes()` is evaluated once per record, in the row preamble beside `getRecordUrl()` and only for a record that has a URL, and every cell that links to the record spreads that one map, so its closure runs once per record however many cells link.
Filament's table layout evaluates `getExtraRecordLinkAttributeBag($record)` inside its column loop, once per linking cell, while its content layout wraps the record in one link and reads it once; only a closure with a side effect or a cost tells the two apart.

### A `Markup` that goes into a message reads as its text

The texts the port composes around a label or a title are one message with the label as an argument, and an argument is plain text: a `Markup` group label (in the group heading's prefix and the collapse button's name), a `Markup` group title (in the group summary's heading, the group checkbox's name and the collapse button's name), a `Markup` column label (in a column's search chip and its search input's name) and a `Markup` filter indicator (in the `<indicator>: <state>` chip) are reduced to their text first: tags stripped, then entities decoded (`sy_plain_text` in the template), so `Tom &amp; Jerry` reads `Tom & Jerry`.
A heading that prints the title itself still renders a `Markup` title raw, since no message holds it.
Filament concatenates the same pieces in code, where a `Markup` stringifies to its markup and the badge or attribute shows it escaped.
