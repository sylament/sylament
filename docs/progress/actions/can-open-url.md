---
description: The trait that gives an action a URL, sanitized, opened in the same or a new tab, with the host's default URL as fallback.
ports:
  - vendor/filament/actions/src/Concerns/CanOpenUrl.php
owns:
  - packages/actions/src/Concerns/CanOpenUrl.php
---
# CanOpenUrl (actions)

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`url()` / `openUrlInNewTab()` / `getUrl()` / `hasUrl()` / `shouldOpenUrlInNewTab()`](../../../packages/actions/src/Concerns/CanOpenUrl.php) | [`Concerns/CanOpenUrl.php`](../../../vendor/filament/actions/src/Concerns/CanOpenUrl.php) | done | — | [semantics](#an-explicit-modal-suppresses-the-url-modal-content-alone-does-not) · [semantics](#geturl-falls-back-to-the-hosts-default-url-through-the-nullable-accessor) · [semantics](action.md#a-disabled-url-action-renders-its-link-without-an-href) · [diverges](#an-actions-url-is-sanitized-where-filament-only-warns) · [diverges](#url-refuses-a-confirmation-it-can-never-show) |
| `hasShouldOpenUrlInNewTab()` | [`Concerns/CanOpenUrl.php`](../../../vendor/filament/actions/src/Concerns/CanOpenUrl.php) | skipped | — | [diverges](#hasshouldopenurlinnewtab-is-not-ported-because-only-the-fast-path-renderers-read-it) |
| `postToUrl()` / `shouldPostToUrl()` / `hasShouldPostToUrl()` | [`Concerns/CanOpenUrl.php`](../../../vendor/filament/actions/src/Concerns/CanOpenUrl.php) | skipped | — | [diverges](#post-to-url-support-is-not-ported) |

## Semantics

### An explicit modal suppresses the URL; modal content alone does not

`getUrl()` returns `null` outright when `hasModal()` is true, with Filament's precision: the guard reads `hasModal()` (an explicit `->modal()` call), **not** `shouldOpenModal()`, so `->url(…)` with `->modalHeading(…)` still renders a link while `->url(…)` with `->modal()` suppresses the URL.
The trait expects the composing class to supply `hasModal()`; `Action` does through [`CanOpenModal`](can-open-modal.md).
Pinned through a rendered `Action`, whose `CanOpenModal` supplies `hasModal()`.

### `getUrl()` falls back to the host's default URL through the nullable accessor

When the action's own `url()` answers `null`, or [an address that is refused](#an-actions-url-is-sanitized-where-filament-only-warns), `getUrl()` asks the host through `$this->getLiveComponentOrNull()?->getDefaultActionUrl($this)`, Filament's call with its `getHasActionsLivewire()` replaced by the port's [null-tolerant accessor](action.md#the-live-component-chain-narrows-inline-instead-of-through-a-second-getter).
The throwing `getLiveComponent()` would turn "this action is not on a host" into an exception at render time, which is the case that has to answer `null`.
The hook is [on the contract, with a `null` default on the trait](interacts-with-actions.md#a-host-answering-the-url-hook-must-discriminate-by-action), and it is what makes the prebuilt [`CreateAction`](create-action.md) and [`EditAction`](edit-action.md) open a page.
Precedence is Filament's: a `url()` that answers an address, or an empty string, never consults the host, and the `hasModal()` guard wins over both, as does [the guard for a denied action with a tooltip or a notification](can-be-authorized.md#an-unauthorized-action-is-hidden-unless-a-tooltip-or-a-notification-shows-its-message).
Pinned by a render on a host that answers the hook for one action name only.

## Divergences

### An action's URL is sanitized where Filament only warns

Filament's [`CanOpenUrl::url()`](../../../vendor/filament/actions/src/Concerns/CanOpenUrl.php) carries a comment telling the caller to validate a URL derived from user input against `javascript:` and `data:`, and validates nothing.
[`getUrl()`](../../../packages/actions/src/Concerns/CanOpenUrl.php) runs the action's own URL and the host's default through [`sanitize_url()`](../../../packages/support/src/helpers.php) with `http`, `https`, `mailto` and `tel`, as [a column's and an entry's](../schemas/can-open-url.md#a-column-url-is-sanitized-where-filament-only-warns) is, because `Action::make('visit')->url(fn (Post $record) => $record->website)` over a stored `javascript:` address would otherwise be a live link.
A relative address has no scheme and passes; every other scheme is refused, one that runs no script (`sms:`, `slack:`) included, and so is an address with a raw space or a control character in it.
A URL writes those percent-encoded, and an encoded control character passes [in a query or a fragment alone](../support/helpers.md#sanitize_url-reads-a-percent-escape-only-before-the-query-and-the-fragment).

A refused address answers as a `url()` closure that returns `null` does: the host's default URL where it gives one, else none.
The action then draws the button it is without a URL, in each look, in a dropdown and in a table row, and a click mounts it.
In a notification that click [reaches no action](../notifications/notification.md#the-toast-root-owns-the-click-and-the-dispatch-arm-carries-only-payload), as for any action there without a URL.
Around an entry the content is [the button of the action](../infolists/entry.md#the-content-is-a-button-only-for-an-action-a-click-can-run).
The check sits in the getter, so it covers whatever reads the address: the five trigger templates, the entry wrapper, the row link of a panel's list, and `Action::toArray()` with the action a notification rebuilds from it.

### `url()` refuses a confirmation it can never show

A link navigates without opening a modal, so `requiresConfirmation()` on an action with a `url()` and no explicit `modal()` never shows.
Filament renders the link and drops the confirmation; [`Action::render()`](../../../packages/actions/src/Action.php) throws a `LogicException` naming the action, with the two fixes: drop `requiresConfirmation()`, or drop `url()` and redirect after the confirmation with `successRedirectUrl()`.
The check is configuration only: it reads the stored flags, evaluates no closure, and fires only when the developer's own chain calls `requiresConfirmation()` with a literal `true` after `make()` returned.
The record it reads is [`CanRequireConfirmation::isConfirmationRequiredByCaller()`](../../../packages/actions/src/Concerns/CanRequireConfirmation.php), a Sylament-only `@internal` getter of a memo that `requiresConfirmation()` sets only for a literal `true` once `Action::$isConfigured` says `configure()` has returned.
A confirmation that `setUp()` or a `configureUsing()` closure sets (inside `configure()`) is never refused, so `Action::configureUsing(fn (Action $action) => $action->requiresConfirmation())` keeps rendering links, and a later `requiresConfirmation(false)` clears the check.
A closure `requiresConfirmation(fn () => …)` is not checked, because its answer may depend on the record.
`modal()` makes the action a button that opens its modal, so the check does not apply; `modalHeading()` alone still renders a link, as [the explicit-modal entry](#an-explicit-modal-suppresses-the-url-modal-content-alone-does-not) says.
The check is `Action::refuseConfirmationOfLink()`, Sylament-only and `@internal`, which `Action::render()` runs, so every render of the action refuses it, whether a template draws it through `sy_render_action()` or `sy_render_component()` (a table row, a page header, a modal footer); an action hidden for the render never reaches it.
An entry never renders its action, because it draws the action's link around its own content, so [infolists' `EntryWrapper`](../infolists/entry.md#the-content-is-a-button-only-for-an-action-a-click-can-run) runs the check for the action it draws: not for a hidden or disabled one, nor for one the entry's own `url()` takes the place of.
`Action::toArray()` runs it too, because a notification stores its actions as arrays and renders the actions it rebuilds with `fromArray()`, which carry no confirmation, so `Notification::send()` refuses the pair for every action it stores; a hidden action is not stored, and never reaches the check.
It reads `hasUrl()`, which is true for a closure `url()` too, so a closure URL that answers `null` on a render, which renders a button whose click mounts, is refused all the same, because the configuration alone cannot tell.
Pinned by renders of the action itself: the throw, the `modal()` button and the `configureUsing()` link, by `toArray()`'s throw, and by a table's record action, a sent notification and an entry, the throw through three shipped sites.

### POST-to-url support is not ported

Filament's `CanOpenUrl` also carries `postToUrl()` / `shouldPostToUrl()` / `hasShouldPostToUrl()`, and its renderers branch on `shouldPostToUrl()` to emit a `<form method="post">` instead of an `<a>`, with a CSRF token, `action` and `method` attributes and disabled-state handling that all differ from the plain-link path.
None of this exists in [`Sylament\Actions\Concerns\CanOpenUrl`](../../../packages/actions/src/Concerns/CanOpenUrl.php), deliberately: the one shipped action that draws a `<form method="post">`, [the user menu's Sign out](../panels/user-menu.md#the-sign-out-item-posts-the-firewalls-own-logout-form), posts the firewall's own logout form through a template of its own.
The [trigger templates](../../../packages/actions/templates/partials/Action/) only emit an `<a>` or a `<button>`, never a `<form>`.
This is a scope decision for the action surface, not a missing dependency, so it is **skipped** rather than **blocked**, and it reverses the moment an action other than the panel's Sign out, [which posts the firewall's own logout form from a template of its own](../panels/user-menu.md#the-sign-out-item-posts-the-firewalls-own-logout-form), needs a same-origin state-changing link (Filament's own use case: actions that must not be triggered by a GET, such as destructive links without JS).

### `hasShouldOpenUrlInNewTab()` is not ported, because only the fast-path renderers read it

Filament reads it only in `canRenderOptimizedLink()` and `canRenderOptimizedGrouped()`, the guards of the string fast paths the port [does not have](action.md#the-view-switch-renders-through-twig-templates-not-tohtml-fast-paths).
