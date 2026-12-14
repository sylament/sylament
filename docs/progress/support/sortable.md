---
description: The shared drag-and-drop Stimulus controller over SortableJS, the port of Filament's `x-sortable` directive, and its ghost-class rule.
ports:
  - vendor/filament/support/resources/js/sortable.js
  - vendor/filament/support/resources/css/sortable.css
owns:
  - packages/support/assets/src/controllers/sortable_controller.ts
  - packages/support/assets/src/styles/components/sortable.css
---
# Sortable (support)

[`sortable_controller.ts`](../../../packages/support/assets/src/controllers/sortable_controller.ts) is the shared drag-and-drop control, the port of Filament's `x-sortable` Alpine directive, and [`sortable.css`](../../../packages/support/assets/src/styles/components/sortable.css) holds the one rule its ghost class needs.
It creates one SortableJS instance on the element carrying `sylament--support--sortable`, drags the children marked `data-sortable-item` from their `[data-sortable-handle]`, and announces every real move as a non-bubbling `sy:sortable-end` event on that same element.
Its lifecycle bubbles from the list element, so application code reaches SortableJS and each instance through a document listener: `sy:sortable-init`, `sy:sortable-pre-connect` and `sy:sortable-connect`.

It is deliberately **live-host-agnostic**: it never calls a live action, never imports `@symfony/ux-live-component`, and holds no opinion about what an order means.
Support's `resolveLiveHost()` is available to a consumer, but the controller stays live-agnostic by design: an order means something different to each consumer, so the write lives in the consumer, which binds the event and decides what to do with the keys.
Forms' `sylament--forms--repeater`, [`KeyValue`](../forms/key-value.md) (on its row `<tbody>`) and [`TagsInput`](../forms/tags-input.md) (on its chip container, inside a `data-live-ignore` subtree the consumer's own controller repaints) carry the control whenever the field can be reordered at all.
Tables' [`reorderable()`](../tables/table.md#the-drag-control-mounts-per-mode-where-vendors-instance-outlives-every-render) mounts it on the `<tbody>` only while the table is in reorder mode, so the contract also holds for a control mounted and unmounted rather than connected once, and the [column manager](../tables/column-manager.md) mounts it on its item grid while columns are reorderable.
`FileUpload` is **not** a consumer: FilePond owns its own list and reorders through its `allowReorder` option.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [The directive → a Stimulus controller](../../../packages/support/assets/src/controllers/sortable_controller.ts) | [`sortable.js`](../../../vendor/filament/support/resources/js/sortable.js) `Alpine.directive('sortable', …)` | done | — | [diverges](#the-control-attaches-only-where-a-consumer-asks-for-drag) |
| [Item marker `x-sortable-item` → `data-sortable-item`](../../../packages/support/assets/src/controllers/sortable_controller.ts) | [`sortable.js`](../../../vendor/filament/support/resources/js/sortable.js) `draggable` + `dataIdAttr` | done | — | — |
| [Handle marker `x-sortable-handle` → `data-sortable-handle`](../../../packages/support/assets/src/controllers/sortable_controller.ts) | [`sortable.js`](../../../vendor/filament/support/resources/js/sortable.js) `handle` | done | — | — |
| [`x-sortable-group` → the `group` value](../../../packages/support/assets/src/controllers/sortable_controller.ts) | [`sortable.js`](../../../vendor/filament/support/resources/js/sortable.js) `group: el.getAttribute('x-sortable-group')` | done | — | [semantics](#an-empty-group-value-means-no-group) |
| [`data-sortable-animation-duration` → the `animationDuration` value](../../../packages/support/assets/src/controllers/sortable_controller.ts) | [`sortable.js`](../../../vendor/filament/support/resources/js/sortable.js) `parseInt(el.dataset?.sortableAnimationDuration)` | done | — | [semantics](#the-animation-duration-is-a-stimulus-number-value) |
| [Ghost class `fi-sortable-ghost` → `sy-sortable-ghost`](../../../packages/support/assets/src/styles/components/sortable.css) | [`sortable.css`](../../../vendor/filament/support/resources/css/sortable.css) | done | — | [diverges](#only-the-ghost-class-is-ours-the-other-three-stay-vendor-defaults) |
| [The #17402 `onEnd` re-insert workaround](../../../packages/support/assets/src/controllers/sortable_controller.ts) | [`sortable.js`](../../../vendor/filament/support/resources/js/sortable.js) `onEnd` | done | — | [semantics](#the-17402-workaround-and-why-a-chrome-carrying-list-needs-it) |
| `window.Sortable` | [`sortable.js`](../../../vendor/filament/support/resources/js/sortable.js) module-level `window.Sortable = Sortable` assignment | skipped | — | [diverges](#nothing-is-assigned-to-window-and-the-lifecycle-events-hand-out-the-library-and-the-instance) |
| [The lifecycle events `sy:sortable-init`, `sy:sortable-pre-connect` and `sy:sortable-connect`](../../../packages/support/assets/src/controllers/sortable_controller.ts) | — (Filament's directive has none; Symfony UX Chart.js's `chartjs:pre-connect` and `chartjs:connect`) | done | — | [semantics](javascript-module.md#application-code-extends-a-wrapped-library-through-a-document-listener-in-its-entry) |
| [The `end` answer](../../../packages/support/assets/src/controllers/sortable_controller.ts) | — (Filament's consumers bind SortableJS' own bubbling `end` with `.stop`) | done | — | [diverges](#the-answer-is-a-namespaced-non-bubbling-event-dispatched-only-on-a-real-move) · [semantics](#the-morph-round-trip-and-why-the-consumer-must-accept-the-clients-order) |

## Contract

What a consumer writes, and what it gets back; every consumer builds against this table, and application markup may carry the controller on an element of its own by writing the same pieces.

| Piece | Value |
| --- | --- |
| Identifier | `sylament--support--sortable`, on the **list element** (the repeater's items `<ul>`, its simple list `<ul>` and its table layout's `<tbody>`, the key-value rows' `<tbody>`, the tags input's chip container `<div>`, tables' `<tbody>` and the column manager's item grid `<div>`) |
| Values | `animationDuration` (Number, default `300`); `group` (String, default `""`) |
| Item marker | `data-sortable-item="<key>"` on each draggable child — it is Sortable's `draggable` selector **and** its `dataIdAttr`, so a child without it is neither draggable nor enumerated, which is exactly how a list may interleave chrome (the repeater's between-items `<li>`s) that stays put |
| Handle marker | `data-sortable-handle` on the element a drag starts from; a list whose items carry no handle is undraggable |
| Options | `{ group, draggable: "[data-sortable-item]", handle: "[data-sortable-handle]", dataIdAttr: "data-sortable-item", animation, ghostClass: "sy-sortable-ghost", onEnd }`, the bag `sy:sortable-pre-connect` hands a listener; a listener adds or changes options and never replaces `onEnd`, `draggable`, `handle` or `dataIdAttr`, which the answer and every consumer rely on |
| Event | `sy:sortable-end`, dispatched on the list element with `bubbles: false`, so nested sortables never hear each other and a consumer binds it on the same element it put the controller on |
| Event detail | `{ items: string[], item: string \| null, oldDraggableIndex: number, newDraggableIndex: number }` — `items` is `toArray()` (every draggable child's key in the new DOM order), `item` the dragged child's key, and the index pair counts **draggable children only** (a chrome-free list's draggable index is its absolute index); the repeater and the table read all four keys, the key-value field reads `items` and the index pair, and the tags input and the column manager read `items` alone |
| Lifecycle events | `sy:sortable-init` with `{ Sortable }`, SortableJS' default export, once per page at the first `connect()`; `sy:sortable-pre-connect` with `{ options }` just before `Sortable.create()`, which receives that same object, so a listener mutates it in place; `sy:sortable-connect` with `{ instance }` just after. All three bubble from the list element, so `event.target` identifies the list, and the documented route is a document listener in the application's entry ([semantics](javascript-module.md#application-code-extends-a-wrapped-library-through-a-document-listener-in-its-entry)) |
| Lifecycle | `connect()` dispatches the pre-connect and connect events around `Sortable.create(this.element, options)` at every connect; `disconnect()` destroys the instance and nulls the field. The instance is the controller's own field, never read back with `Sortable.get()`; a listener may configure the one `sy:sortable-connect` hands it, and never destroys it |
| Touch | native HTML5 drag-and-drop where the browser has it; iOS and Android Chrome take SortableJS' fallback, whose cloned ghost is appended inside the list (`fallbackOnBody` left at `false`) |

Both values are read once, at `connect()`: a consumer that changes `animationDuration` after connect gets the old value until the controller reconnects.

## Semantics

### An empty `group` value means no group

Stimulus' String value defaults to `""` when the attribute is absent, and SortableJS treats `group: ""` as a *named* group rather than an absent one, so the controller maps `""` back to `undefined` before handing the options over.
Filament reads `el.getAttribute('x-sortable-group')`, which is `null` when absent, and `null` is what SortableJS' own default is — the mapping is what keeps the two equivalent.
No shipped consumer sets a group; the value exists because Filament's directive exposes it, for cross-list drag.

### The animation duration is a Stimulus Number value

Filament parses `el.dataset.sortableAnimationDuration` with `parseInt` and falls back to `300` when the result is `NaN` — `if (animation !== 0 && !animation)` — which deliberately keeps an explicit `0` (drag with no animation).
A Stimulus Number value with `default: 300` behaves the same way: the attribute absent gives `300`, `data-…-animation-duration-value="0"` gives `0`.
The attribute name differs, because a Stimulus value attribute is namespaced by the controller identifier (`data-sylament--support--sortable-animation-duration-value`), and that is the systematic Alpine → Stimulus translation the [rename table](../renames.md#the-sortable-directive-becomes-a-controller-whose-markers-stay-plain-attributes) records, not a rename of the feature.

### The #17402 workaround, and why a chrome-carrying list needs it

`filamentphp/filament#17402`: when a list interleaves **non-draggable** siblings between its draggable children — precisely the repeater's `addBetween` blocks — SortableJS' insertion point is computed against the absolute child list while the index pair it reports counts draggables only, so the node lands next to the wrong sibling.
Filament re-seats it inside `onEnd`, and the port carries that verbatim in meaning: when the draggable index actually changed, it looks up `to.querySelectorAll(":scope > [data-sortable-item]")[newDraggableIndex - 1]` and `insertBefore`s the dragged node after it.
The `> 0` guard is what makes a move to the head of the list a no-op here — there is no preceding draggable to seat after — and the `!== undefined` guard is real despite the DOM lib typing the index access as `Element`: an out-of-range `NodeList` index is `undefined` at runtime.

Two orderings to keep straight.
SortableJS dispatches its own bare, bubbling DOM `end` event **before** it runs the `onEnd` option callback, so a listener on the bare name sees the DOM *before* the re-seat; ours is dispatched from inside `onEnd`, i.e. after it.
And `toArray()` enumerates only children matching the `draggable` selector, so the key list is the same either way — the re-seat fixes the DOM, not the answer.

The matching consumer rule: never drive such a list with `Sortable.sort()`.
It appends past trailing non-draggables, which is the same defect from the other side.

### The morph round trip, and why the consumer must accept the client's order

The control moves a DOM node the server also renders, so what survives a UX Live re-render decides whether inputs keep their identity.
All of the following is in `vendor/symfony/ux-live-component/assets/dist/live_controller.js`.

`ExternalMutationTracker`'s `handleChildListMutation()` **nets a same-parent move out**: a node removed and re-added within one batch is spliced from whichever list it landed in first, in either arrival order, so Sortable's `insertBefore` leaves no added/removed record at all.
`ElementChanges`' `addClass()`/`removeClass()` cancel in the same way, so the transient `sortable-chosen` / `sortable-ghost` / `sortable-drag` classes net to nothing; `ChangingItemsTracker.removeItem()` drops a style property that was set from absent and then cleared, so `transform` and `will-change` net out too.
In fallback mode the cloned ghost is added and removed inside the list and nets out with them.

**One mutation survives.**
`handleGenericAttributeMutation()` records `draggable: null → "true"` at drag start and `"true" → "false"` at drop, and the attribute still exists at the end, so the tracker keeps a permanent `draggable="false"` change on every item that has ever been dragged and replays it onto the incoming node in `beforeNodeMorphed` for the rest of that item's life.
It is behaviourally harmless (SortableJS re-sets `draggable` at the next drag), but it defeats the `isEqualNode()` short-circuit for that item, so the item is always fully morphed rather than skipped.

The morph matches items by `id`: a repeater `<li>` renders `id="<key>.<itemKey>"` and the item key is a uuid, not a position, so idiomorph's `findBestMatch()` finds each item through its id set.
So when the server re-renders the list **in the order the client sent**, `morphChildren()` walks `[B, A]` against `[B, A]`, morphs each item in place, and no item node moves: focus and uncommitted values survive.

When the server's order **disagrees** with the DOM, the items move back.
`findBestMatch()` skips ahead to the node whose id matches, `removeNodesBetween()` parks the skipped item nodes in idiomorph's hidden pantry, and `moveBeforeById()` moves each back into place when its turn comes.
The nodes survive, but the drag visibly reverts, and a node moved with `insertBefore` (the fallback where the browser has no `moveBefore()`) loses focus.

**The rule that falls out: a consumer's reorder handler must accept the ordering the client sent.**
Filament neither undoes the client move nor guards against this: it always accepts, and so must we.
A handler that silently no-ops (disabled, a failed validation, a lost race) snaps the list back under the user's cursor, which is why the control has no "rejected" path and why the write lives in the consumer that can promise this rather than in the control.

## Divergences

### The answer is a namespaced, non-bubbling event dispatched only on a real move

Filament's directive dispatches nothing of its own: its consumers bind SortableJS' own `end` event, which is bare-named and bubbling, and therefore have to write `x-on:end.stop` so a nested list's drop is not also heard by its ancestor.
The port answers on `this.dispatch("sortable-end", { detail, bubbles: false, prefix: "sy" })` instead, i.e. `sy:sortable-end` on the list element only.
Three things follow.
The name cannot collide with another library's `end`.
Nested sortables are isolated by construction rather than by every consumer remembering to add Stimulus's `:stop` action option (or an `event.stopPropagation()` call in a method body) to each `sy:sortable-end` action.
And the event carries a typed `detail` (the key list, the dragged key and the draggable-index pair), where SortableJS sets its payload as own properties on the event object and leaves `detail` unused.

The port also **only** dispatches on a real move — `from !== to` or a changed draggable index — where SortableJS' `end` fires on every drop, including one that put the item back where it started.
A consumer therefore never pays a live round-trip for a no-op drag.

### The control attaches only where a consumer asks for drag

Filament's `x-sortable` is written onto the list unconditionally by the views that have a sortable list at all, and the directive instantiates SortableJS every time.
The port is a Stimulus controller, so attaching it is a decision the emitting template makes per render — forms' repeater emits it only when the repeater is actually drag-reorderable.
That follows the `CheckboxList` precedent of attaching a controller only when there is behaviour, and it keeps a ~120 KB library from initialising on lists nobody can drag.

### Only the ghost class is ours; the other three stay vendor defaults

`ghostClass` is handed `sy-sortable-ghost` and [`sortable.css`](../../../packages/support/assets/src/styles/components/sortable.css) styles it (`@apply opacity-30`, Filament's rule for `fi-sortable-ghost`).
`chosenClass`, `dragClass` and `fallbackClass` are left at SortableJS' defaults (`sortable-chosen`, `sortable-drag`, `sortable-fallback`) and are **not** styled.
This is [the third-party-library rule](../../internals/styling.md#why-is-a-third-party-library-styled-under-a-sylament-class) at work: the toolkit's stylesheet is page-wide, so selecting `.sortable-ghost` bare would style a host app's own widget of the same name — a class a third-party library emits is reachable only under a `sy-` name we hand the library ourselves, which is what `ghostClass` lets us do and what leaving the other three unstyled avoids needing.

`fallbackOnBody` is likewise left at `false` deliberately.
Setting it `true` would append the touch-mode ghost to `<body>`, outside the `.sy` scope the toolkit's preflight and the `.dark` theme class both live under, and the ghost would render unstyled.

### Nothing is assigned to `window`, and the lifecycle events hand out the library and the instance

Filament's `sortable.js` does `window.Sortable = Sortable` so Blade expressions can reach `$event.target.sortable`.
The house assigns no globals anywhere, so the instance is a class field, and application code reaches SortableJS through `sy:sortable-init` (to `mount()` a plugin) and each instance through `sy:sortable-connect`.
`Sortable.get(element)` is not the route: the instance is the controller's own state, and the connect event hands it over at the one moment it is built.
