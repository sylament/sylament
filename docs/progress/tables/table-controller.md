---
description: 'The Stimulus controller of a table: record selection, the reorder writes and their announcements, the poll timer and the lazy-loaded request'
ports:
  - vendor/filament/tables/resources/js/components/table.js
owns:
  - packages/tables/assets/src/controllers/table_controller.ts
---
# Table controller (tables)

[`table_controller.ts`](../../../packages/tables/assets/src/controllers/table_controller.ts) is the Stimulus controller the [table partial](../../../packages/tables/templates/partials/Table/index.html.twig) mounts on a [`Table`](table.md)'s root.
Its grouping half, the collapse state and the group tick, is [grouping.md](grouping.md)'s.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [The selection controller — record, page and select-all ticks and the selection banner](../../../packages/tables/assets/src/controllers/table_controller.ts) | [`table.js`](../../../vendor/filament/tables/resources/js/components/table.js) | done | — | [diverges](#the-selection-controller-diverges-from-tablejs-in-four-places) · [diverges](#the-table-controller-absorbs-four-jobs-livewire-does-with-attributes) |

## Divergences

### A move is announced once its own request lands, from a token message

Filament's reorderable table renders an empty `wire:ignore` screen-reader `role="status"` span whether or not it is reordering ([`CanBeRendered.php`](../../../vendor/filament/tables/src/Table/Concerns/CanBeRendered.php), in `generateTableHtml()`), and `table.js` records each move or drag as `{recordKey, direction, before}`, awaits the request, and in the next frame writes `table.reordering.moved` into the span only when the record's index among the keys both orders share changed.
The port's span carries `data-live-ignore`, UX's `wire:ignore`, under an id of the host so idiomorph pairs it across renders, and the table controller is its only writer, through [`ReorderAnnouncer`](../../../packages/support/assets/src/utils/reorder_announcer.ts), which takes any list's descriptions, status, message and locale from its caller.
The announcer awaits the promise `component.action()` returns, which UX resolves only once that request's re-render is morphed in, so an earlier request's `render:finished` is never taken for the move's; UX resolves it on its error branch as well, so a response its `response:error` hook saw is never announced.
The message reaches the controller as the `movedMessage` value, the catalogue's text with `label`, `position` and `count` set to `__LABEL__`, `__POSITION__` and `__COUNT__`, replaced in one pass by a function so a label holding a token or a `$&` stays literal, the numbers formatted by `Intl.NumberFormat` in the table's `locale` value with the browser's default grouping, where the selection count forces `useGrouping: 'always'` to match the server's ICU and Filament prints them bare.
A drag's `before` is rebuilt from the [sortable](../support/sortable.md) `end` detail, the item put back at its `oldDraggableIndex`, because the control dispatches no start event.
While a move waits, a further button press is refused as Filament's is, though the buttons carry no `aria-disabled` for it, because UX re-applies a client-set attribute after its morph; a drag is still written, untracked.
Focus is left where the press left it, as `table.js` leaves it; the announcer's hand-on to the moved item's control, which forms' `reordering.js` does, is an option the table leaves off.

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
