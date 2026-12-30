---
description: The trait that makes an action emit a Live Component event on click, rendered as payload attributes on its trigger.
ports:
  - vendor/filament/actions/src/Concerns/CanDispatchEvent.php
owns:
  - packages/actions/src/Concerns/CanDispatchEvent.php
---
# CanDispatchEvent (actions)

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`CanDispatchEvent`](../../../packages/actions/src/Concerns/CanDispatchEvent.php) | [`Concerns/CanDispatchEvent.php`](../../../vendor/filament/actions/src/Concerns/CanDispatchEvent.php) | done | — | [diverges](#a-dispatch-action-renders-payload-attributes-not-a-click-binding) |
| `emit()` / `emitSelf()` / `emitTo()` (deprecated) | [`Concerns/CanDispatchEvent.php`](../../../vendor/filament/actions/src/Concerns/CanDispatchEvent.php) | skipped | — | [diverges](#the-deprecated-emit-aliases-are-not-ported) |

## Divergences

### A dispatch action renders payload attributes, not a click binding

An action carrying `dispatch()` / `dispatchSelf()` / `dispatchTo()` renders no delivery handler.
Its trigger root gets five data attributes, and a closing one also carries the close wiring every closing trigger carries, an icon button drawn disabled excepted, which emits neither the payload nor the close wiring ([has-action.md](has-action.md#string-click-handlers-are-live-action-names-and-close-dismisses-client-side)):

| Attribute | Source | Omitted when |
| --- | --- | --- |
| `data-sy-action-event` | `getEvent()` | the arm never fires without it |
| `data-sy-action-event-data` | `getEventData()`, JSON-encoded | the payload is empty |
| `data-sy-action-dispatch-to` | `getDispatchToComponent()` | `getDispatchDirection()` is not `'to'` |
| `data-sy-action-dispatch-self` | `getDispatchDirection()` | the direction is not `'self'` |
| `data-sy-action-close` | `shouldClose()` | the action does not close |

The split is the point: the templates stamp the **payload**, and whatever owns the click context does the **delivery**.
A toast is rendered by the notifications component, not by the live component whose action it is, so the `data-action="live#action"` binding every other arm emits would be dead markup there — bound to a controller that dispatches against the wrong host, or against no host at all.
Handing the payload to the context owner is what lets the same `Action` render inside a modal, a table row, or a toast without the template knowing which.

Three things about the attribute set are easy to get wrong.
`data-sy-action-dispatch-to` branches on the **direction**, never on the component being non-null: `dispatchTo('X', 'a')->dispatch('b')` leaves `$dispatchToComponent` set to `'X'` while resetting the direction to `false` (vendor-exact, since both directed setters route through `dispatch()` first), so reading the component alone would address a plain dispatch at a stale target.
`data-sy-action-close` is a **neutral marker** — it says the action closes, not how — and every closing trigger emits it (a disabled icon button apart), the dispatch arm included, with `data-action="sylament--support--modal#dismiss"` alongside, which is inert outside a modal (Stimulus resolves an action token against ancestor controllers only, so a token naming a controller that is not one binds nothing and logs nothing).
And `data-sy-action-dispatch-self` is a **valueless** marker rather than a target: `'self'` names no component, so the key carries the boolean `getDispatchDirection() == 'self'` and the attribute bag renders it bare on `true` and drops it on `false` — which is why the reading side tests for presence, never for a value.
Its meaning is *resolve the emitter relative to this trigger*, so it and `-dispatch-to` are mutually exclusive by construction: a direction is one or the other.

One delta against Filament, and it is the shape rather than the rank.
Filament emits `getLivewireEventClickHandler()` — a `$dispatch(...)` / `$dispatchSelf(...)` / `$dispatchTo(...)` **JavaScript expression** on `wire:click`; the port has no arbitrary-JS seam and does not want one ([same reading](has-action.md#string-click-handlers-are-live-action-names-and-close-dismisses-client-side) as the string click handler), so the payload crosses as data instead of code.
The **rank** is vendor-exact: `getLivewireClickHandler()` tries the string handler, then the event, then `getParentActionCallLivewireClickHandler()`, and the five templates rank them the same way, so an action carrying both a `callParent()` handler and a `dispatch()` dispatches rather than calling the parent — in both codebases.

The click wiring is one `{% if %}` chain written out in each trigger template — the same text in `Badge`, `Button`, `Grouped` and `Link`, and the same arms as ternaries in `IconButton` — so an arm added, removed or reordered changes all five templates together, and with them infolists' [`EntryWrapper`](../infolists/entry.md#the-content-is-a-button-only-for-an-action-a-click-can-run), which writes the same chain for the button around an entry's content.
A render case pins the rank behaviorally on the Button and IconButton chains, but nothing compares the five chains' text, so an edit keeps them identical by hand.

The delivery half — who reads these attributes, and how a `'self'` emitter is resolved — is [actions-bundle.md](actions-bundle.md#the-dispatch-controller-is-page-wide-and-filament-has-no-counterpart-for-it).

### The deprecated `emit*` aliases are not ported

Filament's `CanDispatchEvent` carries three `@deprecated` aliases — `emit()`, `emitSelf()` and `emitTo()` — each a one-line forward to its `dispatch*` twin, kept for callers written against the older `emit` vocabulary.
The port carries the `dispatch*` methods and nothing else: Sylament has no deprecation-shim policy, and a fresh codebase has no older vocabulary to keep compatible with — the same call already made for [`disableLabel()`](action.md#the-deprecated-disablelabel-alias-is-not-ported), `CanNotify`'s `*NotificationMessage()` pair, and `HasData`'s `*FormData*` pair.
Nothing is lost, since every alias's target is ported.
Stays out regardless.
