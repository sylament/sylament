---
description: 'The table''s action sets: the flat action maps, record, header, toolbar and bulk actions, and the selection settings and chrome'
ports:
  - vendor/filament/tables/src/Table/Concerns/HasActions.php
  - vendor/filament/tables/src/Table/Concerns/HasRecordActions.php
  - vendor/filament/tables/src/Table/Concerns/HasToolbarActions.php
  - vendor/filament/tables/src/Table/Concerns/HasHeaderActions.php
  - vendor/filament/tables/src/Table/Concerns/HasBulkActions.php
  - vendor/filament/tables/src/Table/Concerns/HasToolbar.php
  - vendor/filament/tables/src/Enums/RecordActionsPosition.php
  - vendor/filament/tables/src/Actions/HeaderActionsPosition.php
  - vendor/filament/tables/src/Enums/RecordCheckboxPosition.php
owns:
  - packages/tables/assets/src/styles/components/header-toolbar.css
  - packages/tables/assets/src/styles/components/selection.css
  - packages/tables/src/Enums/HeaderActionsPosition.php
  - packages/tables/src/Enums/RecordActionsPosition.php
  - packages/tables/src/Enums/RecordCheckboxPosition.php
  - packages/tables/src/Table/Concerns/HasActions.php
  - packages/tables/src/Table/Concerns/HasBulkActions.php
  - packages/tables/src/Table/Concerns/HasHeaderActions.php
  - packages/tables/src/Table/Concerns/HasRecordActions.php
  - packages/tables/src/Table/Concerns/HasToolbarActions.php
  - packages/tables/src/Translation/PluralSamples.php
---
# HasActions (tables)

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`recordActions()` / `pushRecordActions()` / `getRecordActions()` / `getFlatRecordActions()`](../../../packages/tables/src/Table/Concerns/HasRecordActions.php) | [`Table\Concerns\HasRecordActions`](../../../vendor/filament/tables/src/Table/Concerns/HasRecordActions.php) | done | — | [semantics](#the-replacing-setters-are-destructive-because-the-flat-bulk-map-is-the-checkbox-switch) |
| [`recordActionsPosition()` / `getRecordActionsPosition()`](../../../packages/tables/src/Table/Concerns/HasRecordActions.php) + [`RecordActionsPosition`](../../../packages/tables/src/Enums/RecordActionsPosition.php) | [`HasRecordActions`](../../../vendor/filament/tables/src/Table/Concerns/HasRecordActions.php), [`Enums/RecordActionsPosition`](../../../vendor/filament/tables/src/Enums/RecordActionsPosition.php) | in progress | — | [detail](#the-position-default-has-no-content-arm-to-choose-between-yet) · [diverges](#the-position-setter-drops-filaments-string-arm) · [diverges](#the-four-rendered-positions-collapse-to-two) |
| [`getVisibleRecordActionsByRecordKey()` — per-record clones, record-bound, hidden dropped](../../../packages/tables/src/Table/Concerns/HasRecordActions.php) | [`HasRecordActions.php`'s `getRenderRecordActions()` / `getVisibleRenderRecordActions()`](../../../vendor/filament/tables/src/Table/Concerns/HasRecordActions.php) | done | — | [diverges](#the-visible-action-map-is-public-and-is-not-short-circuited) |
| [The two flat action maps — `getAction()` / `getBulkAction()` / `hasAction()` / `hasBulkAction()` / `getFlatActions()` / `getFlatBulkActions()` / `cacheAction()` / `mergeCachedFlatActions()` / `removeCachedActions()`](../../../packages/tables/src/Table/Concerns/HasActions.php) | [`Table\Concerns\HasActions`](../../../vendor/filament/tables/src/Table/Concerns/HasActions.php) | done | — | [semantics](#the-bulk-split-is-by-class-and-eviction-is-by-identity) · [diverges](#mergecachedflatactions-drops-the-overwrite-passthrough-and-its-one-caller-loops-cacheaction) · [diverges](#cacheaction-refuses-a-bulkaction-made-bulkfalse) |
| `modifyUngroupedRecordActionsUsing()` | [`HasRecordActions`](../../../vendor/filament/tables/src/Table/Concerns/HasRecordActions.php) | todo | — | — |
| `recordActionsColumnLabel()` / `getRecordActionsColumnLabel()` / `recordActionsAlignment()` / `getRecordActionsAlignment()` | [`HasRecordActions`](../../../vendor/filament/tables/src/Table/Concerns/HasRecordActions.php) | todo | — | [detail](#the-actions-header-cell-is-always-the-unlabeled-arm) |
| `actions()`, `pushActions()`, `actionsPosition()`, `actionsColumnLabel()`, `actionsAlignment()`, `getActions()`, `getActionsPosition()`, `getActionsColumnLabel()`, `getActionsAlignment()` | [`HasRecordActions`](../../../vendor/filament/tables/src/Table/Concerns/HasRecordActions.php) | skipped | — | [deprecated for the `record*` names](../README.md#statuses) |
| [`toolbarActions()` / `pushToolbarActions()` / `getToolbarActions()`](../../../packages/tables/src/Table/Concerns/HasToolbarActions.php) | [`Table\Concerns\HasToolbarActions`](../../../vendor/filament/tables/src/Table/Concerns/HasToolbarActions.php) | done | — | [semantics](#the-replacing-setters-are-destructive-because-the-flat-bulk-map-is-the-checkbox-switch) |
| [`headerActions()` / `pushHeaderActions()` / `getHeaderActions()` / `headerActionsPosition()` / `getHeaderActionsPosition()`](../../../packages/tables/src/Table/Concerns/HasHeaderActions.php) + [`HeaderActionsPosition`](../../../packages/tables/src/Enums/HeaderActionsPosition.php) | [`Table\Concerns\HasHeaderActions`](../../../vendor/filament/tables/src/Table/Concerns/HasHeaderActions.php), [`Actions/HeaderActionsPosition`](../../../vendor/filament/tables/src/Actions/HeaderActionsPosition.php) | done | — | [semantics](#the-replacing-setters-are-destructive-because-the-flat-bulk-map-is-the-checkbox-switch) · [diverges](#headeractionsposition-files-under-enums-where-filament-keeps-it-under-actions) |
| [The two-group toolbar — the start actions group, its three reserved slots and the widened render gate](../../../packages/tables/templates/partials/Table/index.html.twig) + [`header-toolbar.css`](../../../packages/tables/assets/src/styles/components/header-toolbar.css) | [`HasToolbar.php`'s `fi-ta-header-toolbar`](../../../vendor/filament/tables/src/Table/Concerns/HasToolbar.php), [`container.css`](../../../vendor/filament/tables/resources/css/container.css) | done | — | [diverges](#the-toolbars-start-group-carries-its-own-class-and-renders-only-when-it-has-content) · [diverges](#a-bulk-only-trigger-is-hidden-by-a-wrapper-span) · [diverges](table.md#the-partial-emits-no-header-scaffolding-and-only-its-content-wrapper-scrolls) |
| [The selection chrome — the checkbox cells, the tri-state page checkbox and the selection banner](../../../packages/tables/templates/partials/Table/index.html.twig) + [`selection.css`](../../../packages/tables/assets/src/styles/components/selection.css) + [`getSelectedRecordsCountSamples()` and its two locale getters](../../../packages/tables/src/Table/Concerns/HasBulkActions.php) + [`PluralSamples`](../../../packages/tables/src/Translation/PluralSamples.php) | [`HasColumns.php`'s header selection cell and page checkbox](../../../vendor/filament/tables/src/Table/Concerns/HasColumns.php), [`HasRecords.php`'s selection cells](../../../vendor/filament/tables/src/Table/Concerns/HasRecords.php), [`HasBulkActions.php`'s `fi-ta-selection-indicator`](../../../vendor/filament/tables/src/Table/Concerns/HasBulkActions.php), [`support/…/input/checkbox.css`](../../../vendor/filament/support/resources/css/components/input/checkbox.css) | in progress | — | [detail](#the-selection-checkboxes-do-not-turn-off-autocomplete) · [diverges](#the-selection-banner-renders-supports-link) · [semantics](#the-selection-count-is-rendered-once-per-plural-category-of-the-catalogues-locale) · [diverges](#the-selection-cells-carry-no-header-cell-class-and-their-checkbox-skin-is-supports) · [table-controller.md](table-controller.md#the-selection-controller-diverges-from-tablejs-in-four-places) |
| A locale-formatted count in the "Select all" label | [`Table\Concerns\HasBulkActions`](../../../vendor/filament/tables/src/Table/Concerns/HasBulkActions.php) (`Number::format()`) | todo | — | [detail](#the-select-all-label-prints-its-count-as-raw-digits) |
| [The selection settings — `groupedBulkActions()` / `selectable()` / `isSelectionEnabled()` / `selectCurrentPageOnly()` / `selectsCurrentPageOnly()` / `checkIfRecordIsSelectableUsing()` / `checksIfRecordIsSelectable()` / `isRecordSelectable()` / `trackDeselectedRecords()` / `canTrackDeselectedRecords()` / `recordCheckboxPosition()` / `getRecordCheckboxPosition()` / `getAllSelectableRecordsCount()` / `selectGroupsOnly()` / `selectsGroupsOnly()`](../../../packages/tables/src/Table/Concerns/HasBulkActions.php) + [`RecordCheckboxPosition`](../../../packages/tables/src/Enums/RecordCheckboxPosition.php) | [`Table\Concerns\HasBulkActions`](../../../vendor/filament/tables/src/Table/Concerns/HasBulkActions.php), [`Enums/RecordCheckboxPosition`](../../../vendor/filament/tables/src/Enums/RecordCheckboxPosition.php) | done | — | [semantics](#the-selection-getters-answer-from-more-than-their-setters) · [semantics](has-filters.md#one-filter-setting-drives-three-selection-behaviors) · [host-has-bulk-actions.md](host-has-bulk-actions.md#the-selection-is-server-canonical-and-re-derived-on-every-read) |
| `selectableRecordsQuery()` / `hasSelectableRecordsQuery()` / `modifySelectableRecordsQuery()` / `isRecordSelectableUsingCallback()` — selectability as one query constraint | [`Table\Concerns\HasBulkActions`](../../../vendor/filament/tables/src/Table/Concerns/HasBulkActions.php) | todo | — | — |
| `bulkActions()` / `pushBulkActions()` | [`Table\Concerns\HasBulkActions`](../../../vendor/filament/tables/src/Table/Concerns/HasBulkActions.php) | skipped | — | [deprecated for `toolbarActions()` / `pushToolbarActions()`](../README.md#statuses) |
| `maxSelectableRecords()` / `getMaxSelectableRecords()` | [`Table\Concerns\HasBulkActions`](../../../vendor/filament/tables/src/Table/Concerns/HasBulkActions.php) | todo | — | [detail](#a-selection-cap-waits-for-one-meaning-across-both-universes) |
| `disabledSelection()` / `isSelectionDisabled()` | [`Table\Concerns\HasBulkActions`](../../../vendor/filament/tables/src/Table/Concerns/HasBulkActions.php) | todo | — | — |
| `currentSelectionLivewireProperty()` / `getCurrentSelectionLivewireProperty()` | [`Table\Concerns\HasBulkActions`](../../../vendor/filament/tables/src/Table/Concerns/HasBulkActions.php) | skipped | — | [diverges](#the-selection-is-not-entangled-into-a-host-property-because-the-props-already-are-it) |
| `getBulkActions()` | [`Table\Concerns\HasBulkActions`](../../../vendor/filament/tables/src/Table/Concerns/HasBulkActions.php) | skipped | — | [deprecated for `getToolbarActions()`](../README.md#statuses) |

## Details

### The "Select all" label prints its count as raw digits

Filament formats the ceiling in `table.selection_indicator.actions.select_all.label` with `Number::format()` in the application's locale ([`HasBulkActions.php`](../../../vendor/filament/tables/src/Table/Concerns/HasBulkActions.php) in `generateSelectionIndicatorHtml()`), so the link reads `Select all 5,000`.
The port passes the ceiling untyped into the message ([table partial](../../../packages/tables/templates/partials/Table/index.html.twig)), so it reads `Select all 5000`.
**Next step:** type the ceiling `{count, number}` in the message and pin a grouped ceiling; the controller's own browser count stays as the selection divergence below describes.

### The actions header cell is always the unlabeled arm

Filament's header renders one of two `<th>`s for the actions column: a normal `fi-ta-header-cell` carrying `$recordActionsColumnLabel` when the table set one, and otherwise an empty `fi-ta-actions-header-cell fi-ta-empty-header-cell` whose `aria-label` is the pluralized *"Actions"* translation.
Sylament's partial renders only the second, whose `aria-label` is the `table.columns.actions.label` message.
Its English is always the plural *Actions*, where Filament's `Action|Actions` follows the count of flat record actions; the template passes that count as `{count}`, so a locale importing the plural arm resolves.

The first arm is missing rather than declined: `recordActionsColumnLabel()` is unported, so there is no label to read.
The setter and the `{% if %}` that reads it land together, at which point the message becomes the fallback of the second arm rather than the only arm.

`recordActionsAlignment()` is a CSS question, not a template one: Filament expresses it as `fi-align-*` modifier classes on `fi-ta-actions`, and the [ported stylesheet block](../../../packages/tables/assets/src/styles/components/table.css) deliberately stops at the base rule; the alignment and wrapping arms come back with the setter that can emit them.

### The position default has no content arm to choose between yet

Filament's `getRecordActionsPosition()` falls back through *two* defaults: with no content grid and no columns layout it answers `AfterColumns`, and otherwise `AfterContent`, so the actions move below the card when the table renders records as a grid instead of as rows.
Sylament answers `AfterColumns` unconditionally.

Nothing is dropped in principle.
`getContentGrid()` and `hasColumnsLayout()` are both unported (the presentation and column-layout rows of [table.md](table.md#surface)), so there is no state either branch could read, and a two-way fallback would be a constant with extra steps.
The `AfterContent` case of the enum ships anyway, because the enum is a verbatim port and a partial one would be a worse lie.
The second arm returns in the same change as the content grid.

### A selection cap waits for one meaning across both universes

`maxSelectableRecords()` / `getMaxSelectableRecords()` are unported, and with them Filament's per-universe asymmetry: the host throws a `LogicException` when a records-lane selection exceeds the cap, and silently applies an SQL `limit()` on the query lane.
A cap wants one meaning before it ships.

### The selection checkboxes do not turn off autocomplete

Filament renders `autocomplete="off"` on the page checkbox, on each group checkbox and on each record checkbox ([`HasBulkActions.php`](../../../vendor/filament/tables/src/Table/Concerns/HasBulkActions.php) in `generateSelectionIndicatorHtml()`, `generatePageCheckboxHtml()` and `generateGroupCheckboxHtml()`), so a browser that restores form state on a reload or a history navigation cannot re-tick a box the server rendered unticked, or the reverse.
The port's three checkboxes in the [table partial](../../../packages/tables/templates/partials/Table/index.html.twig) (the page, group and record checkboxes) carry no `autocomplete`; the table controller repaints them from the live store on connect and on every `render:finished`, and whether that repaint undoes a tick a browser restores has not been checked in a browser.
Next step: add `autocomplete: 'off'` to the three checkboxes' `sy_attrs()` maps and assert it in the selection render test.

## Semantics

### The bulk split is by class, and eviction is by identity

`cacheAction()` sorts on `instanceof BulkAction`, not on `isBulk()`.
So an `Action::make('x')->bulk()`, bulk on the wire and bulk in [`getContext()`](../actions/action.md), lands in the **record** map, and a bulk mount reaches it only through the resolver's fall-through from the bulk map to the record one.
It works; it just does not take the direct path, and it does not enable the checkbox column, because [`isSelectionEnabled()`](#the-selection-getters-answer-from-more-than-their-setters) walks `getFlatBulkActions()`.
Filament behaves identically; use `BulkAction` when the class matters.

`removeCachedActions()` filters both maps with `in_array(…, strict: true)`: identity, never name.
That is what lets the [destructive setters](#the-replacing-setters-are-destructive-because-the-flat-bulk-map-is-the-checkbox-switch) evict their own members without touching a same-named action some other registration owns.
An action another list or a column still holds is kept, so one instance shared by two lists survives the replacement of either: `removeCachedActions()` reads the header, toolbar, record and empty-state lists (a group flattened) and every column's action, and evicts only what none of them holds.

### The replacing setters are destructive, because the flat bulk map is the checkbox switch

`headerActions()`, `toolbarActions()`, `recordActions()`, `emptyStateActions()` and [`Table::columns()`](table.md) each keep the set they are about to replace, empty their own list (the column map, for `columns()`), hand each member's action (a group flattened first; a column's action only when it is an `Action`) to `removeCachedActions()`, and only then push the new set.
The clear comes before the eviction because the remaining-actions pass reads every list, so a replaced action still in its own list would be found there and kept.
Filament's comment explains the shape: the flat **bulk** map is what [`isSelectionEnabled()`](#the-selection-getters-answer-from-more-than-their-setters) reads, so an appending setter would leave a replaced bulk action switching the checkbox column on forever, and clearing the whole map instead would take the other lists' actions down with it.
Only identity eviction hits exactly the members the set being replaced owns.

Two consequences a reader would otherwise have to derive.
Re-registering under a name another set already cached is **last writer wins** in the flat map, and evicting the winner then leaves the map without the loser: the maps are keyed by name, the eviction is by identity, and nothing restores a shadowed entry.
And the `push*Actions()` setters do **not** evict, by design: they are the append half the replacing setters delegate into.

Two spelling differences from vendor, both no-ops.
`pushHeaderActions()` loops `getFlatActions()` calling `cacheAction()` per member where `pushToolbarActions()` calls `mergeCachedFlatActions()`; the port uses the merge helper in both, because that helper *is* the loop.
And `$action->table($this)` is stamped inside each `instanceof` branch rather than ahead of them, matching `pushRecordActions()` and turning a bad member into the `InvalidArgumentException` the branch already throws instead of a fatal on an undefined method.

### The selection getters answer from more than their setters

Three getters carry behavior a signature cannot, each as Filament's does.
`isSelectionEnabled()` returns an explicit `selectable()` bool when one was set and otherwise answers *is any visible bulk action registered*, so a table turns its own checkboxes on.
`selectsCurrentPageOnly()` is `evaluate(…) || ! hasQuery()`, so a `records()` table is page-only whatever the setter says.
`canTrackDeselectedRecords()` is force-false under `deselectAllRecordsWhenFiltered(false)` ([why](has-filters.md#one-filter-setting-drives-three-selection-behaviors)).
`checksIfRecordIsSelectable()` is a **presence** test and never evaluates the callback: every reader uses it to decide whether the per-record walk is worth running at all, so evaluating it there would cost the very thing it guards.
`selectGroupsOnly()` removes the affordances that select a whole *page* (the header checkbox and the banner's select-all link) and leaves the checkbox column, its header cell and every per-record checkbox in place, so the column count does not move.

`isRecordSelectable()` hands the callback the record twice: as the `record` named injection and as a typed injection keyed by `$record::class`.
Filament adds a third key, `Model::class`, which has no Doctrine counterpart, because entities share no base class.
The typed half is **exact-class** matching, because support's `Invoker` compares class-strings rather than walking `is_a()`, so a Doctrine **proxy** would key under its proxy class and miss a `fn (Song $record)` hint.
A root query's results are hydrated entities, never proxies, and the shape is shared with every other `::class`-keyed typed injection in the toolkit, so it is recorded here rather than worked around at this one call site: it would be fixed once, in the `Invoker`, if a proxy ever arrives.

### The selection count is rendered once per plural category of the catalogue's locale

The banner's `countMessages` value maps each `Intl.PluralRules` category of the count text's catalogue locale to the `table.selection_indicator.selected_count` message rendered with a number of that category as `count` and the `__COUNT__` token as `shown`: `{"one": "__COUNT__ record selected", "other": "__COUNT__ records selected"}` for `en`, `one`, `few` and `other` for Slovak, `one`, `few`, `many` and `other` for Polish and Russian, all six categories for Arabic.
The catalogue's locale is the locale of the first catalogue in the translator's fallback chain that defines the message, found by the walk `Translator::trans()` makes, because the translator formats a fallback catalogue's message under that catalogue's locale: a page in Ukrainian, Japanese or any locale with no `sylament-tables` catalogue of its own renders English texts by English plural rules, so its map is English's `one` and `other`.
The numbers come from `getSelectedRecordsCountSamples()`, which asks the `@internal` [`PluralSamples`](../../../packages/tables/src/Translation/PluralSamples.php) service for that locale.
It formats `{n, plural, zero {zero} one {one} two {two} few {few} many {many} other {other}}` with `MessageFormatter` over 0 to 200 and the powers of ten to 10⁹, because French `many` first holds a million, and memoizes the result per locale.
Each category takes its smallest member ≥ 2, `one` its smallest ≥ 1, and a category with neither its smallest member, as Arabic `zero` takes 0.
Where no integer is `other` (Polish, Russian), `other` is rendered with 1.5, so a browser that answers `other` for a fraction or a stale locale still finds a text.
A category map cannot carry an explicit `=1` arm: the `one` text is the arm its sample selects, so an explicit arm reads for every number of the category.
A translator that exposes no catalogues (no `TranslatorBagInterface`) cannot name the locale, so rendering the banner with one throws a `LogicException` naming the translator's class rather than guessing.

The controller picks the category by its `pluralLocale` value, the catalogue's locale, so the category always names a text the map holds, and formats the count in its `locale` value, the translator's locale; both are tags with `_` turned into `-`, emitted by the table's `@internal` getters rather than read from `app.locale` or `<html lang>`, as Filament hands `table.js` `str_replace('_', '-', app()->getLocale())`.
On a page whose locale has its own catalogue the two are one locale; on a fallback page the words are English and the number is the page's (`21` grouped as Ukrainian groups it, beside *records selected*).
It formats the count with `Intl.NumberFormat(locale, {useGrouping: 'always'})`, because PHP's ICU ignores CLDR's minimum grouping digits and prints Polish `1 000` where the browser's default prints `1000`, so the banner's number matches what the server prints for the same count.

## Divergences

### `mergeCachedFlatActions()` drops the overwrite passthrough, and its one caller loops `cacheAction()`

Filament's `mergeCachedFlatActions()` forwards a `$shouldOverwriteExistingActions` flag to `cacheAction()`; the port's merge helper takes the actions alone, while `cacheAction()` keeps its own `$shouldOverwriteExistingAction`.
Only one caller passes `false`: `pushEmptyStateActions()`, whose whole point is that an empty-state action must **not** displace a same-named record or header action already in the map.
In the port it flattens a group itself and calls `cacheAction()` per member with its flag, so the passthrough has no caller to serve; every other caller overwrites.

### `cacheAction()` refuses a `BulkAction` made `bulk(false)`

Filament's `BulkAction::setUp()` calls `bulk()`, but nothing stops a caller chaining `bulk(false)` after it: the action then renders its trigger after a selection, and the click mounts nothing, because the action is neither a bulk one nor reachable as a record one.
`cacheAction()` throws a `LogicException` naming the action when it is handed a `BulkAction` whose `isBulk()` is false, because a `BulkAction` always runs on the selected records and an action that does not is an `Action`.
It refuses where the table caches the action, so every list that registers one (header, toolbar, record, empty state, column) meets the check, and the mistake surfaces when the table is built, not when a user clicks.

### `HeaderActionsPosition` files under `Enums/`, where Filament keeps it under `Actions/`

Filament's `HeaderActionsPosition` is the only file its tables package keeps in `src/Actions/`, and it is an enum rather than an action class.
The port files it in `Enums/` beside the package's other enums, so they are in one place.
Cases, name and defaults are Filament's; only the namespace segment moves, which is the [namespace translation](../translations.md#namespace-segments) rule rather than a rename.
`RecordCheckboxPosition` is **not** a divergence of any kind: Filament already keeps that one in `Enums/`.

### The toolbar's start group carries its own class and renders only when it has content

Filament's start-aligned toolbar group *is* `fi-ta-actions`, the same class its record-action cell wrapper carries, and it renders unconditionally so the positional `& > :nth-child(1)` / `:nth-child(2)` rules always find two children.
Neither half survives the port.
The class is `sy-ta-header-toolbar-actions`, because `.sy-ta-actions` already means *the record-actions cell wrapper* here and its rule is `justify-end gap-3`, so a start-aligned toolbar group under that name would be right-aligned and differently gapped, and because a table that renders toolbar actions and registers no record action is asserted to render no `.sy-ta-actions` element, which a toolbar group of that name would falsify.
The group is then gated on holding a reorder trigger, a toolbar action or the grouping selector, or on a hook registered under the host's class at the reorder trigger's or the grouping selector's edges ([tables-bundle.md](tables-bundle.md#the-table-partial-renders-filaments-render-hook-positions-under-its-hosts-class)), which costs the end group nothing precisely because the two groups are named rather than counted ([table.md](table.md#the-partial-emits-no-header-scaffolding-and-only-its-content-wrapper-scrolls)): an absent first child leaves `& > .sy-ta-header-toolbar-end { ms-auto }` doing the same work.
The stylesheet addition is one rule, `max-w-full shrink-0`: vendor's `fi-ta-actions` pair minus everything the toolbar's generic `& > * { flex min-h-9 items-center gap-x-4 }` already supplies.

The group's contents keep Filament's order exactly, [reorder trigger] [toolbar actions] [grouping selector], so each trigger sits in its reserved position and a later one needs no restructure.
Header actions render in the `sy-ta-header` band, Filament's own placement, as `sy-ta-header-actions`, named rather than `fi-ta-actions` for the same record-actions-collision reason as the start group, and each list wraps its bulk-only members the same way wherever it renders.

### A bulk-only trigger is hidden by a wrapper span

Filament reveals a bulk trigger with `x-cloak` + `x-show="getSelectedRecordsCount()"` written straight onto the trigger element.
The port cannot: the trigger is rendered by the action's own template, and the only thing the table partial reaches into it is `getExtraAttributes()`, an unconditional map, which is where [`BulkAction`](../actions/bulk-action.md#bulk-only-visibility-is-a-data-marker-the-table-controller-flips-not-an-alpine-expression) stamps `data-sy-table-bulk-only`, `BulkActionGroup` stamping the same marker on its dropdown root.
That marker is what the selection controller flips `hidden` on, so the client half needs nothing further; the **server** half, `hidden` on the first paint before the controller connects, has nowhere to go on an element the partial does not write.
So each bulk-only item is wrapped in a `<span>` carrying both the marker and `hidden` while nothing is selected, the shape `CheckboxList`'s two swapped bulk-toggle spans already use.
Wrapper and trigger carry the same marker and flip together.

Which items get the wrapper is read off the item itself: `isBulk` for an `Action`, and for an `ActionGroup` the marker's presence in `getExtraDropdownAttributes()`, which is the same declaration the controller selects on rather than a second predicate free to drift from it.
Filament writes `x-show` only on `BulkAction` and `BulkActionGroup`, so its plain `Action::make()->bulk()` shows whenever the toolbar band does.
The port hides every `isBulk` trigger until a selection, because a bulk trigger clicked with nothing ticked acts on no records, and an action that reads the selection at all times is `accessSelectedRecords()`.
The gap that leaves is Filament's `ActionGroup::hasNonBulkAction()`, deliberately unwritten here: a **plain** `ActionGroup` holding only bulk actions is unmarked, so it renders and stays visible with nothing selected.
`BulkActionGroup`, which `groupedBulkActions()` builds, is marked and behaves.
The gap closes with that method.

### The selection banner renders support's `Link`

Filament's banner is one `fi-ta-selection-indicator` holding two children, so its `& > :nth-child(1)` / `:nth-child(2)` rules can address them: the first a `<div>` around the loading indicator and the count text, the second a `<div>` wrapping `fi-ta-selection-indicator-actions-ctn` between the `tables::selection.indicator.actions.before` and `.after` hooks.
The port renders the same two children, the second the wrapper holding the two hooks around `.sy-ta-selection-indicator-actions-ctn`, which [`selection.css`](../../../packages/tables/assets/src/styles/components/selection.css) lays out `flex gap-x-3` by its own rule as Filament's `container.css` does, since the wrapper takes it out of the `& > *` rule's reach.
The loading indicator inside the first child goes with [the loading affordances](table.md#the-table-partial-renders-no-in-flight-loading-indicator) the toolkit has not ported at all.

Both links are `<twig:SylamentSupport:Link tag="button">`, which is exactly what `<x-filament::link tag="button">` is on the other side, so `primary` and `danger` come from the color policy rather than a banner-local rule, and [`selection.css`](../../../packages/tables/assets/src/styles/components/selection.css) carries no link styling at all.
"Select all" ships a server `hidden` and is revealed by the controller only where a ceiling is known and not everything is selected; "Deselect all" is visible whenever the banner is.
The count is a controller-filled empty `<span>` seeded from a `countMessages` value, where Filament runs a `|`-separated Laravel plural string through its own `window.pluralize` global, which the port does not ship.
The value is the `table.selection_indicator.selected_count` message rendered once per plural category of the locale whose catalogue holds it, and the controller picks the category for the count and replaces the token with the formatted number ([semantics](#the-selection-count-is-rendered-once-per-plural-category-of-the-catalogues-locale)).
The ceiling in the server-rendered _"Select all {count}"_ label is a separate gap: [it prints raw digits](#the-select-all-label-prints-its-count-as-raw-digits).
With no known ceiling, the select-all link reads the port-added `table.selection_indicator.actions.select_all.label_bare`, *Select all*, beside Filament's counted `select_all.label`.

The banner is server-gated on `isSelectionEnabled()` and client-gated on the count, as vendor's is, and it renders on an overflow (empty) page too: a selection outlives a page that lost its rows.
Of vendor's two extra server gates one is ported (the banner does not render while a lazy-loaded table's window is still open), while `maxSelectableRecords(1)` stays unported.
The `fi-selected` row tint is not among them: the controller runs a `#repaint()` pass over each checkbox's closest `.sy-ta-row`, so `sy-selected` is stamped from the client exactly as Filament's Alpine binds it, and the row chrome rather than the ticked checkbox carries the state; the tint and its leading primary bar are vendor `row.css`'s two rules ported verbatim, the bar as a `::before` on the row's first child.
Vendor's *second* copy of that bar, in its `table.css`, is not ported: it paints the same stripe for the mobile-stacked block layout, which [has no chrome here](table.md#surface) until the layout columns land.

### The selection cells carry no header-cell class, and their checkbox skin is support's

The `<th>` and `<td>` wrapping a checkbox carry `sy-ta-selection-cell`, never `sy-ta-header-cell`.
That is Filament's own split, and it is load-bearing downstream: every header-label assertion in this repo and in the demo reads `th.sy-ta-header-cell` as *the column headers*, and a selection column would otherwise push an unlabeled cell into that list.
The one deliberate trim is `sy-ta-cell` on the `<th>`, which vendor does stamp there: our `.sy-ta-cell` rule is written for a body cell (`p-0`, plus a `:has(.sy-ta-actions)` arm), so the header would import padding the selection rule then has to override.
The body cell keeps both classes, and `.sy-ta-selection-cell` is authored *after* `.sy-ta-cell` in [`table.css`](../../../packages/tables/assets/src/styles/components/table.css) so its `px-3 py-4` outranks the base `p-0` on source order at equal specificity.

A record the table refuses renders the cell **empty** rather than a disabled input, which is Filament's shape and behavioral rather than cosmetic: the controller's page-key walk reads `.sy-ta-record-checkbox` values off the DOM, so a record with no input is excluded from "select page" by construction.

The `<input>` is inline in the template with no support Twig component behind it, again Filament's shape, and its skin is support's code-less `.sy-checkbox` class, beside the `sy-ta-page-checkbox` / `sy-ta-record-checkbox` hooks.
The skin in support is what gives the page checkbox its `:indeterminate` arm, which forms' copy never carried because nothing in forms can set that property ([forms' styles.md](../forms/styles.md#the-checkbox-skin-lives-in-support-because-tables-renders-it-too)).

The two ARIA labels are Filament's own strings with one word translated: "Select/deselect all records on this page for bulk actions." and "Select/deselect record {key} for bulk actions." against vendor's "Select/deselect all items for bulk actions." and "Select/deselect item :key for bulk actions."
They are the `table.fields.bulk_select_page.label` and `bulk_select_record.label` messages, which keep Filament's keys and our English; the group checkbox's `bulk_select_group.label` words the group as *every record in group {title}* where vendor says *group :title*.
*Record* is this toolkit's word for what vendor's translation calls an item, and the page checkbox says which rows it covers because our header cell is the only place that label appears.

### The visible action map is public, and is not short-circuited

Filament builds its per-record action map in [`Table/Concerns/HasRecordActions.php`](../../../vendor/filament/tables/src/Table/Concerns/HasRecordActions.php), behind `@internal` protected methods: `getVisibleRenderRecordActions()` clones each registered action, binds the record and drops the hidden ones, and `getRenderRecordActionScan()` calls it per record, caching the map it builds.
Sylament's [`getVisibleRecordActionsByRecordKey()`](../../../packages/tables/src/Table/Concerns/HasRecordActions.php) is the same computation as one public method on the `Table`, because the partial reads the result and Twig reaches only a public method.

It changes one thing on purpose.
Filament's scan **returns** from the record loop the moment one record yields a visible action, because all `hasRenderRecordActions()` needs from that loop is its boolean; `getRenderRecordActions()` computes the actions of the rows the scan never reached lazily, inside the row loop, through the same method.
Sylament computes every record's entry up front and returns the whole map.

That is the cheaper shape here, not the more expensive one.
The row loop needs each record's list anyway, so Filament's early return saves work only for the records between the first visible action and the end of the page, and it pays for the saving with a second call site and a cached scan to keep the two in step.
Computing all of it once, in one place, is the same total work in the common case (every record has the same actions) and one code path instead of two.
The template's own `hasRecordActions` is then a `filter(...)|length > 0` over the finished map.

One consequence to keep: a record whose actions are *all* hidden keeps an **empty list** in the map rather than being absent, so the template can tell "this record has no visible actions" from "this record is not in the map".
The whole map is empty only when nothing was registered at all, which is the early return at the top of the method.

### The four rendered positions collapse to two

`RecordActionsPosition` has five cases, and the partial branches on four of them separately: `BeforeCells` and `BeforeColumns` are two distinct insertion points around the selection cell, as are `AfterColumns` and `AfterCells`, while `AfterContent` renders nothing at all.
What collapses is the *output*, and only on a table with no selection: with the checkbox column absent there is nothing between the two leading points, or between the two trailing ones, so each pair lands the same cell in the same place.

In Filament the pairs are distinct because there is a third thing in the row.
`*Cells` sits outside the columns *and* outside the selection checkbox and the reorder handle; `*Columns` sits between them and the data columns, so `BeforeCells` puts the actions before the checkbox and `BeforeColumns` after it.
The port splits the branches apart at exactly those two points, around the checkbox and the handle, but only the checkbox separates the pairs, because the two modes are mutually exclusive: reordering drops the checkbox cells *and* empties the action sets, so a row being dragged carries a handle, its columns, and no action cell at any of the four positions.
The distinctness a handle would add is therefore never observable: with selection off, each pair lands the same cell in the same place.

`AfterContent` renders nothing on purpose rather than by omission: it is the columns-*layout* position, where records render as cards rather than rows and the actions go below the card body.
That layout is unported ([table.md](table.md#surface)), so a table asking for `AfterContent` gets no actions column at all, matching Filament, whose row-mode markup has no `AfterContent` arm either.

The branch split is permanent; the coinciding output ends for any given table the moment selection is on, and `AfterContent` gains its arm with the columns layout.

### The position setter drops Filament's `string` arm

Filament types `recordActions()`'s `$position` as `RecordActionsPosition | string | Closure | null` and forwards it to `recordActionsPosition()`, typed `RecordActionsPosition | Closure | null`, so a string passed to `recordActions()` is a `TypeError` one frame deeper, every time; nothing in Filament converts it.
Sylament types `recordActions()`'s `$position` `RecordActionsPosition|Closure|null`, so the arm that cannot succeed is not offered and the `TypeError` names the caller's own line.
It reverses only if Filament adds the conversion the arm implies, at which point this becomes a real feature rather than a dead union member.

### The selection is not entangled into a host property, because the props already are it

Filament's `currentSelectionLivewireProperty()` entangles the Alpine selection into a Livewire property the host names, so server code can read the live selection.
The port's selection is already server-side: the [writable props](host-has-bulk-actions.md#the-selection-is-server-canonical-and-re-derived-on-every-read) are the canonical selection, so there is nothing to entangle and the setter would name a second copy of state the host already holds.
