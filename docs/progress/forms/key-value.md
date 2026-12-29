---
description: The map-backed key/value field and its state cast, with rows added, removed and reordered through mounted actions.
ports:
  - vendor/filament/forms/src/Components/KeyValue.php
  - vendor/filament/schemas/src/Components/StateCasts/KeyValueStateCast.php
  - vendor/filament/forms/resources/js/components/key-value.js
  - vendor/filament/forms/resources/css/components/key-value.css
  - vendor/filament/support/src/Concerns/HasReorderAnimationDuration.php
owns:
  - packages/forms/assets/src/controllers/key_value_controller.ts
  - packages/forms/assets/src/styles/components/key-value.css
  - packages/forms/src/Components/KeyValue.php
  - packages/forms/templates/partials/KeyValue/
  - packages/schemas/src/State/Casts/KeyValueStateCast.php
  - packages/support/src/Components/Concerns/HasReorderAnimationDuration.php
---
# KeyValue (forms)

`Sylament\Forms\Components\KeyValue` is the map-backed field, a table of key/value rows over a plain `?array` record property, and it extends [`Field`](field.md), whose shared surface is tracked in that file.
It defaults its state to `[]` and carries [`KeyValueStateCast`](../../../packages/schemas/src/State/Casts/KeyValueStateCast.php), so the **record** sees a map while the **wire** carries a list of rows, which is what lets every cell bind by index.

Filament renders no rows server-side: its block is `wire:ignore`, an Alpine object owns the row list, and the three `Action`s are inert chrome inside its click handlers.
The port's shape is server-owned instead, with rows rendered from the raw state, per-cell `data-model` bindings, and `add`/`delete`/`reorder` as real mounted actions ([divergence](#the-rows-are-server-owned-and-the-three-actions-are-real)).
The Surface table carries no [unaudited row](../../internals/trail.md#an-unaudited-table-says-so) because every member of the vendor class has a row.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [The table shell](../../../packages/forms/templates/partials/KeyValue/index.html.twig): the column matrix, the two cell inputs, the chrome cells | [`KeyValue::toEmbeddedHtml()`](../../../vendor/filament/forms/src/Components/KeyValue.php) | done | — | [diverges](#the-rows-are-server-owned-and-the-three-actions-are-real) · [semantics](#every-cell-binds-by-row-index-and-a-disabled-cell-keeps-its-binding) · [semantics](#the-input-wrapper-is-the-group-the-label-names-and-the-description-describes) |
| `default([])` and [`getDefaultStateCasts()`](../../../packages/forms/src/Components/KeyValue.php) | [`KeyValue::getDefaultStateCasts()`](../../../vendor/filament/forms/src/Components/KeyValue.php) | done | — | — |
| [`KeyValueStateCast`](../../../packages/schemas/src/State/Casts/KeyValueStateCast.php): rows to map, `''` keys dropped, last duplicate wins | [`StateCasts/KeyValueStateCast.php`](../../../vendor/filament/schemas/src/Components/StateCasts/KeyValueStateCast.php) | done | — | [semantics](#the-cast-reads-only-a-list-of-arrays-as-rows-so-a-map-of-maps-stays-a-map) · [diverges](#the-cast-fails-fast-on-a-state-it-cannot-read) |
| [`getAddAction()`](../../../packages/forms/src/Components/KeyValue.php) with `addAction()`, `getAddActionName()`, `addActionLabel()`, `getAddActionLabel()`, `addable()`, `isAddable()` | [`KeyValue.php`](../../../vendor/filament/forms/src/Components/KeyValue.php) | done | — | [semantics](#a-structural-action-fires-the-fields-afterstateupdated-hooks-itself) · [diverges](#a-disabled-field-has-no-structural-actions-at-all) |
| [`getDeleteAction()`](../../../packages/forms/src/Components/KeyValue.php) with `deleteAction()`, `getDeleteActionName()`, `deleteActionLabel()`, `getDeleteActionLabel()`, `deletable()`, `isDeletable()` | [`KeyValue.php`](../../../vendor/filament/forms/src/Components/KeyValue.php) | done | — | [diverges](#the-delete-and-reorder-labels-are-honored-where-filament-ignores-its-own-setters) · [semantics](#a-trigger-argument-is-re-validated-against-the-rows-the-server-rendered) · [diverges](#a-disabled-field-has-no-structural-actions-at-all) |
| [`getReorderAction()`](../../../packages/forms/src/Components/KeyValue.php) with `reorderAction()`, `getReorderActionName()`, `reorderActionLabel()`, `getReorderActionLabel()`, `reorderable()`, `isReorderable()` | [`KeyValue.php`](../../../vendor/filament/forms/src/Components/KeyValue.php) | done | — | [diverges](#the-delete-and-reorder-labels-are-honored-where-filament-ignores-its-own-setters) · [semantics](#the-reorder-order-is-hardened-and-the-indexes-it-names-are-sound) · [diverges](#a-disabled-field-has-no-structural-actions-at-all) |
| [`editableKeys()`](../../../packages/forms/src/Components/KeyValue.php) / `canEditKeys()` / `editableValues()` / `canEditValues()` | [`KeyValue.php`](../../../vendor/filament/forms/src/Components/KeyValue.php) | done | — | [semantics](#every-cell-binds-by-row-index-and-a-disabled-cell-keeps-its-binding) |
| [`keyLabel()`](../../../packages/forms/src/Components/KeyValue.php), `valueLabel()`, `keyPlaceholder()`, `valuePlaceholder()` and their getters | [`KeyValue.php`](../../../vendor/filament/forms/src/Components/KeyValue.php) | done | — | [semantics](#the-fields-texts-are-catalogue-messages) |
| [`HasReorderAnimationDuration`](../../../packages/support/src/Components/Concerns/HasReorderAnimationDuration.php), the drag control's duration | [`support/…/HasReorderAnimationDuration.php`](../../../vendor/filament/support/src/Concerns/HasReorderAnimationDuration.php) | done | — | [sortable.md](../support/sortable.md) |
| [`hydrateRows()`](../../../packages/forms/src/Components/KeyValue.php), the blank-row pad, a Sylament addition | — | done | — | [semantics](#the-raw-bag-is-never-empty-and-never-sparse) |
| [`mutateStateForValidation()`](../../../packages/forms/src/Components/KeyValue.php) / `mutatesStateForValidation()`, a Sylament addition | — | done | — | [semantics](#validation-reads-the-raw-bag-so-the-field-hands-it-the-map) |
| An array key or value fails validation (Filament's `rule()` in `setUp()`), through [`buildValidationConstraints()`](../../../packages/forms/src/Components/KeyValue.php) | [`KeyValue.php`](../../../vendor/filament/forms/src/Components/KeyValue.php) | done | — | [semantics](#validation-refuses-an-array-cell) |
| [`key-value.css`](../../../packages/forms/assets/src/styles/components/key-value.css): the table skin, the chrome columns and the add row | [`components/key-value.css`](../../../vendor/filament/forms/resources/css/components/key-value.css) | done | — | [styles.md](styles.md) |
| [`sylament--forms--key-value`](../../../packages/forms/assets/src/controllers/key_value_controller.ts): the reorder bridge and the focus guard | [`resources/js/components/key-value.js`](../../../vendor/filament/forms/resources/js/components/key-value.js) | done | — | [diverges](#the-controller-is-a-reorder-bridge-and-a-focus-guard-not-a-row-store) |
| The [screen-reader reordering layer](../../../packages/forms/templates/partials/KeyValue/index.html.twig): each row's hidden move buttons and description, the polite reorder status, and the [move and its announcement](../../../packages/forms/assets/src/controllers/key_value_controller.ts) | [`KeyValue::toEmbeddedHtml()`](../../../vendor/filament/forms/src/Components/KeyValue.php) · [`key-value.js`'s `moveRow()` and `rowDescription()`](../../../vendor/filament/forms/resources/js/components/key-value.js) | done | — | [diverges](#a-move-button-mounts-the-reorder-action-and-names-the-moved-row-by-the-index-it-lands-at) · [diverges](#a-rows-description-is-fixed-at-the-last-render-and-renders-after-the-table) · [semantics](#the-drag-handle-leaves-the-accessibility-tree-while-more-than-one-row-can-move) |
| Sorting paused while a move or a drag waits on its request, a Sylament addition | — | todo | — | [detail](#sorting-stays-live-while-a-move-waits-so-a-second-drag-names-renumbered-rows) |
| `.fi-fo-key-value-wrp` inline-label rule | [`components/key-value.css`](../../../vendor/filament/forms/resources/css/components/key-value.css) | blocked | schemas' `HasInlineLabel` | [detail](#the-inline-label-rule-waits-on-hasinlinelabel) |
| `loadingPlaceholder()` / `getLoadingPlaceholder()` and the async wrapper | [`Concerns/HasLoadingPlaceholder.php`](../../../vendor/filament/forms/src/Components/Concerns/HasLoadingPlaceholder.php) · [`KeyValue::toEmbeddedHtml()`](../../../vendor/filament/forms/src/Components/KeyValue.php) | todo | — | [select.md](select.md#the-js-control-has-no-loading-placeholder) |
| `HasExtraAlpineAttributes` | [`support/…/HasExtraAlpineAttributes.php`](../../../vendor/filament/support/src/Concerns/HasExtraAlpineAttributes.php) | skipped | — | [diverges](../support/component-attribute-bag.md#extra-alpine-attributes-are-not-ported) |
| `$publishedViewOverrideCheckPath` | [`KeyValue.php`](../../../vendor/filament/forms/src/Components/KeyValue.php) | skipped | — | [diverges](../support/view-component.md#render-returns-a-string-the-htmlable--embedded-view-machinery-is-dropped) |
| `addButtonLabel()` / `deleteButtonLabel()` / `reorderButtonLabel()` / `disableAddingRows()` / `disableDeletingRows()` / `disableEditingKeys()` / `disableEditingValues()` | [`KeyValue.php`](../../../vendor/filament/forms/src/Components/KeyValue.php) | skipped | — | [diverges](#deprecated-filament-members-are-not-ported) |

## Blocks

An application overrides a block in `templates/bundles/SylamentFormsBundle/partials/KeyValue/index.html.twig`, which extends `@!SylamentForms/partials/KeyValue/index.html.twig`.
The table and the add action sit inside the `InputWrapper` tag's body, so each is captured before `key_value_control`'s capture and printed inside it.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `key_value_control` | [`partials/KeyValue/index.html.twig`](../../../packages/forms/templates/partials/KeyValue/index.html.twig) | the control | `<twig:SylamentSupport:InputWrapper class="sy-fo-key-value">` and everything inside it | yes; before the wrapper tag |
| `key_value_table` | [`partials/KeyValue/index.html.twig`](../../../packages/forms/templates/partials/KeyValue/index.html.twig) | the rows (`keyLabel()`, `valueLabel()`, `keyPlaceholder()`, `valuePlaceholder()`, `editableKeys()`, `editableValues()`, `deletable()`, `reorderable()`) | `<table class="sy-fo-key-value-table">` | yes; before `key_value_control`'s capture |
| `key_value_add_action` | [`partials/KeyValue/index.html.twig`](../../../packages/forms/templates/partials/KeyValue/index.html.twig) | the add action (`addable()`, `addAction()`, `addActionLabel()`) | `<div class="sy-fo-key-value-add-action-ctn">`, inside `{% if hasAddAction %}` | yes; before `key_value_control`'s capture |

## Details

### The inline-label rule waits on HasInlineLabel

Vendor's stylesheet ends with a second block, `.fi-fo-key-value-wrp .fi-fo-field-has-inline-label .fi-fo-field-label-col { @apply sm:pt-1.5 }`, which nudges the label column down so it lines up with the first row of the table when the field's label sits beside its control.
Nothing emits `sy-fo-field-has-inline-label`, because schemas' `HasInlineLabel` is unported; the same arm is [outstanding on `field.css`, `select.css`, `tags-input.css`, `textarea.css`, `toggle-buttons.css` and `toggle.css`](styles.md#the-inline-label-arms-wait-on-schemas-hasinlinelabel).
The rule lands with that concern, in one change across every field that carries one.

### Sorting stays live while a move waits, so a second drag names renumbered rows

The `reorder` action names rows by index, and the server renumbers them once it permutes them, so an order computed before a move's re-render lands names rows that are no longer at those indexes.
The announcer drops a move button's press while another move waits, but support's [sortable controller](../support/sortable.md) exposes no pause, so a drag made before the last move or drag has landed sends an order over the old indexes, which the server applies to the rows already moved, and the field settles in an order the user never dragged.
Filament moves its rows client-side, so it has no request to wait on; the repeater and the table share the missing pause ([forms-bundle.md](forms-bundle.md#sorting-stays-live-through-a-repeater-move-and-a-failed-drag-keeps-its-order)), where a stale order still names the right items.
Next step: the sortable pause those entries name, taken by this controller around a move's request.

## Semantics

### The input wrapper is the group the label names and the description describes

The input wrapper around the table is a `role="group"` labeled by the field's label and described by the field's `aria-describedby`, as Filament's (`KeyValue::toEmbeddedHtml()`), and the `<table>` keeps the field's id and the same label, as Filament's does, so a screen reader reads the helper text and the error list when it enters the group.
Both `aria-labelledby` attributes are left out while the field has no label, where Filament's are unconditional; `getLabel()` falls back to the generated label, so only `name(null)` reaches that.

### The raw bag is never empty and never sparse

Every cell binds by row index, so a keyed or sparse bag would render cells at paths the client store lacks, which UX Live refuses as `Invalid model name`, and an empty bag would render no row where Filament's client shows a blank one.
The hydration pass therefore runs `hydrateRows()`, which pads an empty list with one `['key' => '', 'value' => '']` row (the Filament client pushes the same blank row into its own state), `delete` re-pads with that row when it removes the last one, and every structural action writes a re-indexed list so the list never re-encodes as a JSON object.

The invariant is kept at two kinds of place, and knowing which matters: `fill()`, the only path that runs the state casts and the hydration hooks, and the three actions.
**Neither the casts nor the hydration pass run on a live request**, so a code path that writes the bag directly (a client `set()`, a new action) pads it itself or the invariant is gone.
What is lost with it is a row, not a binding: the template renders no row and no cell for an empty bag, so the user sees an empty table and adds a row with Add (with `addable(false)`, never), and no input exists to write a path the store lacks.
`hydrateRows()` also normalizes: whatever the bag held becomes a list of `key`/`value` pairs, so an index is always a position and a row always answers both cells.

`hydrateRows()` runs from `callAfterStateHydrated()`, after the field's own `afterStateHydrated()` closure, so an application's closure or `formatStateUsing()` never removes the blank row, as in Filament, whose client pushes it whatever the hook.

`addable(false)` and the padded row coexist by design: the field rests on one editable row and offers no way to add a second.

### Every cell binds by row index, and a disabled cell keeps its binding

Each input's `data-model` is built by [`getDataModel($statePath)`](../schemas/has-state-binding-modifiers.md#the-optional-state-path-is-a-sylament-addition) over `<the field's path>.<index>.<key|value>`, so the two cells of a row inherit the field's own `live()` / `live(onBlur: true)` / `debounce()` modifiers rather than declaring their own.
A cell disabled by `editableKeys(false)`, `editableValues(false)` or `disabled()` **keeps** that attribute: the browser fires no event on a disabled input, so nothing is written, while UX Live's `SetValueOntoModelFieldsPlugin` still repaints it from the store after a morph, and dropping the binding would leave a stale value on screen after every re-render.

### A trigger argument is re-validated against the rows the server rendered

`delete`'s `row` argument arrives from the client, so it is not trusted: it must be an `int` or a numeric string (a JSON round trip makes an integer key into one) naming an index the current raw list holds, or the action throws a `LogicException`.
The row list is read fresh inside the action rather than captured when the trigger rendered, which is what makes that check meaningful; [the reorder note](#the-reorder-order-is-hardened-and-the-indexes-it-names-are-sound) says why the index the client names is still the row it meant.

### The reorder order is hardened and the indexes it names are sound

`reorder`'s `items` must be a list; anything else throws.
Within it, an index the list does not hold is dropped, and an index the order omitted is appended after the named ones, in its old relative order, which is the [repeater's contract](repeater.md#the-drag-reorder-round-trip-accepts-the-clients-order), so a stale drag can reorder but never lose or invent a row.

Naming rows by index across a request looks fragile and is not: UX Live applies the request's dirty model writes during hydration ([`LiveComponentSubscriber::hydrateComponent()`](../../../vendor/symfony/ux-live-component/src/EventListener/LiveComponentSubscriber.php)), **before** the action runs, so the cell values the user typed have landed at their old indexes by the time the list is permuted.
That is also why deleting row 0 keeps a value typed into row 1: the write lands at index 1, then the splice moves it to 0.

### A structural action fires the field's afterStateUpdated hooks itself

`add`, `delete` and `reorder` write the raw bag directly, which is not a state update the runner notices, so each one calls `callAfterStateUpdatedHooks()` at the end.
The hooks see `getState()`, the map, never the row list.

### Validation reads the raw bag, so the field hands it the map

`HasSchemas::validateSchema()` reads each validated path straight off the host through the property accessor, which for this field is the **row list**, and that list always holds at least the blank row, so `required()` could never fail and a `Count` would count the padding.
`KeyValue` therefore overrides `mutateStateForValidation()` to return the cast map (and `mutatesStateForValidation()` to `true`, the [`TextInput`](text-input.md) pair's shape), so `NotBlank` sees `[]` for a blank-only field and the `Count` family counts real rows.

### The cast reads only a list of arrays as rows, so a map of maps stays a map

`KeyValueStateCast::isListOfRows()` tells the two shapes apart as Filament's does: a list whose every element is an array is a row list, and anything else is a map.
A map whose values are arrays therefore keeps its pairs, and validation refuses an array cell (see the [array-cell row](#validation-refuses-an-array-cell)).

### Validation refuses an array cell

Filament's closure rule in `setUp()` fails a row whose key or value is an array, and the port's `buildValidationConstraints()` makes it Symfony's `All` over a `Type` of `scalar` or `null`, because validation sees the map the field hands it through `mutateStateForValidation()`.
The constraint fails a map whose value is an array with the `Type` constraint's own message, and an array key never reaches the map, because the cast drops a key that is neither a string nor an int.

### The field's texts are catalogue messages

The add, delete and reorder action labels and the key and value column labels read `components.key_value.actions.{add,delete,reorder}.label` and `components.key_value.fields.{key,value}.label`, and the two screen-reader column headings read `components.key_value.columns.{reorder,actions}.label`.
The two hidden move buttons read `components.key_value.actions.{move_up,move_down}.label`, a row's description `components.key_value.reordering.position` over `reordering.row` for a row with no key, and the controller's `movedMessage` value `reordering.moved` with `label`, `position` and `count` set to `__LABEL__`, `__POSITION__` and `__COUNT__`, as the repeater's are, and its `locale` value, the page's locale the announcement formats its numbers in.
The two placeholder setters take a message as the label setters do, and have no default.

### The drag handle leaves the accessibility tree while more than one row can move

Filament binds `tabindex="-1"` and `aria-hidden="true"` onto the reorder action while `rows.length > 1`, unless a `reorderAction()` modifier reshapes it ([`KeyValue.php`](../../../vendor/filament/forms/src/Components/KeyValue.php)), since a screen reader then moves a row through its move buttons, and a lone row has none enabled.
The port renders the same two attributes onto a copy of the action while the field holds more than one row, and no modifier is declared, so the handle every row shares changes only on a re-render, which every add and delete is.

## Divergences

### The rows are server-owned and the three actions are real

Filament renders no rows: the block carries `wire:ignore` plus a `wire:key` hash of the disabled flag, an Alpine object holds `rows` and syncs a pruned copy into the entangled state, and the three `Action`s render as inert markup that Alpine's `x-on:click` handlers act on, so the buttons never reach Livewire.
The port renders one `<tr>` per raw row, binds each cell by `data-model`, and registers `add`, `delete` and `reorder` as ordinary mounted actions over the [repeater's pipeline](repeater.md).

What that buys: every server-side flag reacts to a re-render (Filament's are frozen after first paint, because the block is ignored and only the disabled flag is in its re-key hash), the whole field is reachable from PHP tests, and the client half is a reorder bridge and a focus guard rather than a row store.
What it costs: one request per add, delete and reorder, the repeater's cost, and the reason the field is bound `norender` by default so typing costs nothing.

Two things make the per-cell binding safe rather than a race.
A structural action's request applies the dirty cell writes during hydration, before the action body runs, so nothing typed is lost by clicking.
And the morph's focused-element carry-over is defused twice: UX Live rewrites every `[data-model]` input from its store after each render, and the controller blurs the focused element before a click reaches a button ([below](#the-controller-is-a-reorder-bridge-and-a-focus-guard-not-a-row-store)).

### A disabled field has no structural actions at all

Filament's `isAddable()`, `isDeletable()` and `isReorderable()` read their flags alone, and its template pairs each with `! $isDisabled` when it renders the chrome.
The port's open with the [repeater's guard](repeater.md) instead: `disabled()` short-circuits all three to `false` before the declared flag is evaluated.
That is not only about the chrome: each of the three actions is `visible()` on its flag, and a hidden action is `isDisabled()` to [`mountAction()`](../actions/has-actions.md), which unmounts it and returns.
Without the guard the template would hide the triggers while a hand-made live request could still add, delete and reorder the rows of a field the user was never offered.
`canEditKeys()` / `canEditValues()` are deliberately *not* guarded: they are cell-level, and the template already pairs each with `disabled()` on the input itself.

### A move button mounts the reorder action, and names the moved row by the index it lands at

Filament renders two plain buttons per row in an `fi-sr-only` box, `tabindex="-1"` and `data-reorder-hidden`, disabled at the list's ends and described by the row's description, whose click runs `moveRow()`: the row is spliced in the Alpine list and the polite `reorderStatus` span reads `reordering.moved` on the next tick ([`KeyValue.php`](../../../vendor/filament/forms/src/Components/KeyValue.php), [`key-value.js`](../../../vendor/filament/forms/resources/js/components/key-value.js)).
The port renders the same buttons in an `sy-sr-only` box, but the rows are [server-owned](#the-rows-are-server-owned-and-the-three-actions-are-real), so a press runs the controller's `move`, which builds the order with the row one place up or down from the rendered rows and mounts the existing [`reorder` action](#the-reorder-order-is-hardened-and-the-indexes-it-names-are-sound) with it, the call a drag makes; there is no move action on the server.
Both go through the [`ReorderAnnouncer`](../tables/table-controller.md#a-move-is-announced-once-its-own-request-lands-from-a-token-message), which writes the moved message into the status span once the request's re-render is morphed in, and announces nothing when UX answers with an error.
A row keeps no identity across that re-render, since the server renumbers the rows it permutes, so the controller names the moved row by the index it lands at and rebuilds the order before the move in those landed indexes with `orderBeforeDrag()`.
The announcement therefore trusts that the response applied the order sent, as the hardened action does for every full order, which is why the field gives the controller its `movedMessage` value only while the reorder action still runs its own closure and opens no modal: a confirming reorder action mounts without moving anything, so its moves and drags go unannounced.
While one move waits, the announcer drops the next press, whose order would name rows the request is about to renumber; a drag in that window is the [open gap](#sorting-stays-live-while-a-move-waits-so-a-second-drag-names-renumbered-rows).
Filament returns focus only to a pressed control that is not `data-reorder-hidden` (`key-value.js`'s focus-return check), so its move buttons get none, and the announcer's `restoreFocus` stays off.
A press first blurs whatever holds focus, as the [focus guard](#the-controller-is-a-reorder-bridge-and-a-focus-guard-not-a-row-store) does before a mouse press, so a cell's caret cannot carry its pre-request value over the morph when assistive technology clicks without a `mousedown`.
Filament's pressed button travels with its row, while the port's re-render leaves it at its index, on the row moved into that place.
The buttons, the descriptions, the status, the reorder column and the drag control render only while the reorder action is visible and enabled, as Filament's `$isReorderable` gates them (`KeyValue::isReorderable()`), so a move never mounts an action that would refuse it.

### A row's description is fixed at the last render, and renders after the table

Filament's description is an `x-text` of `rowDescription()` over the live `row.key`, trimmed, or `reordering.row` when that leaves nothing, so it follows each keystroke.
The port's is `components.key_value.reordering.position` rendered by the server over the same label, so a key typed since the last request reaches the description, and the buttons' `aria-describedby`, only on the next one.
The moved message is not stale: the move's own request carries the typed key, and the label is read from the re-rendered description.
Filament renders each description in its row's reorder cell; the port renders them after the table, under `{id}-row-{index}`, because an id inside a row would give idiomorph an anchor on a row the drag control has already moved and change how the drag's re-render pairs the rows.
The buttons reach the description through `aria-describedby` either way, but a screen reader reading the page in order meets the descriptions after the table rather than in each row.

### The controller is a reorder bridge and a focus guard, not a row store

`key-value.js` is the whole field in Filament: it owns the row list, adds, deletes and reorders it client-side, prunes blank keys out of the state, and re-derives its rows from a `$watch` on the entangled value.
None of that has anywhere to live here, because the server owns the rows, so [`key_value_controller.ts`](../../../packages/forms/assets/src/controllers/key_value_controller.ts) keeps two behaviors.

`reorder(event)` turns support's `sy:sortable-end` event into the host's `reorder` action, as the repeater's controller does; the binding rides the same element as the sortable controller because that event does not bubble.
`move(event)` does the same for a hidden move button, and both announce the landed move ([above](#a-move-button-mounts-the-reorder-action-and-names-the-moved-row-by-the-index-it-lands-at)).

The capture-phase `mousedown` listener is the subtle one.
WebKit does not focus a clicked `<button>`, so the caret stays in the cell the user was typing in; the live morph then restores focus to the element at that position after the response, and the browser's own value, the pre-request one, wins over the re-rendered row sitting at that index.
Blurring the active element before the click reaches any button inside the table removes the carry-over.
Chromium and Firefox focus the button and never hit it, so the listener costs nothing there.

### The delete and reorder labels are honored where Filament ignores its own setters

`deleteActionLabel()` and `reorderActionLabel()` exist in Filament and are readable through `getDeleteActionLabel()` / `getReorderActionLabel()`, but the two actions are built with the translated literal inlined, so the getters are never consulted and the setters do nothing to the rendered button.
That is a vendor defect rather than a design, and the port labels both actions through the getters, so all three setters work.

### The cast fails fast on a state it cannot read

Filament's cast decodes a string state with a bare `json_decode()` and reads a decode failure, or any state that is not an array, as an empty one.
The port decodes with `JSON_THROW_ON_ERROR`, and refuses a state that is neither an array nor a JSON string of one with a `LogicException` naming the type it met, because a corrupted column should say so at the boundary.

### Deprecated Filament members are not ported

`addButtonLabel()`, `deleteButtonLabel()`, `reorderButtonLabel()`, `disableAddingRows()`, `disableDeletingRows()`, `disableEditingKeys()` and `disableEditingValues()` are `@deprecated` in Filament, which points to `addActionLabel()`, `deleteActionLabel()`, `reorderActionLabel()`, `addable()`, `deletable()`, `editableKeys()` and `editableValues()` in their place.
The port ships those replacements and not the aliases, because a port does not ship a surface its source tells users to stop calling.
