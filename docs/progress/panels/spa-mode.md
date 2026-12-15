---
description: Panel::spa() and its exceptions and prefetching, the sylament--panels--spa controller that turns Turbo Drive on or off for a panel, and the head and body markup that serves it.
ports:
  - vendor/filament/filament/src/Panel/Concerns/HasSpaMode.php
owns:
  - packages/panels/assets/src/controllers/spa_controller.ts
  - packages/panels/src/Panel/Concerns/HasSpaMode.php
---
# SPA mode (panels)

Filament's SPA mode is Livewire's `wire:navigate`: a per-link attribute that swaps the page without a reload.
Sylament's is [Turbo Drive](https://turbo.hotwired.dev/handbook/drive), which navigates every link of a page it controls, so the port is a switch for the whole panel, not an attribute per link.
`Panel::spa()` turns Drive on for the panel's pages, a panel that never calls it makes every page visit a full load, and the [unsaved-changes alert](unsaved-changes-alert.md) asks before a Drive visit leaves a dirty form.
Drive comes from `symfony/ux-turbo`, a `suggest` of panels: the toolkit reads `window.Turbo` and listens to `turbo:*` events, and imports no Turbo module.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`spa()`](../../../packages/panels/src/Panel/Concerns/HasSpaMode.php) | [`HasSpaMode::spa()`](../../../vendor/filament/filament/src/Panel/Concerns/HasSpaMode.php) | done | — | [semantics](#a-panel-without-spa-makes-every-page-visit-a-full-load) · [semantics](#an-application-with-ux-turbo-loses-drive-in-every-panel-until-it-calls-spa) |
| [`spaUrlExceptions()` / `getSpaUrlExceptions()`](../../../packages/panels/src/Panel/Concerns/HasSpaMode.php) | [`HasSpaMode::spaUrlExceptions()`](../../../vendor/filament/filament/src/Panel/Concerns/HasSpaMode.php) | done | — | [semantics](#an-exception-is-a-glob-matched-against-the-absolute-url-and-the-path-with-its-query) |
| [`hasSpaMode()`](../../../packages/panels/src/Panel/Concerns/HasSpaMode.php) | [`HasSpaMode::hasSpaMode()`](../../../vendor/filament/filament/src/Panel/Concerns/HasSpaMode.php) | done | — | [diverges](#the-getter-throws-when-ux-turbo-is-missing) |
| [`hasSpaPrefetching()`](../../../packages/panels/src/Panel/Concerns/HasSpaMode.php) | [`HasSpaMode::hasSpaPrefetching()`](../../../vendor/filament/filament/src/Panel/Concerns/HasSpaMode.php) | done | — | [semantics](#prefetching-is-off-unless-the-panel-asks-for-it) |
| [The `sylament--panels--spa` controller](../../../packages/panels/assets/src/controllers/spa_controller.ts) on `<body>`, last | no counterpart: Livewire navigates per link | done | — | [semantics](#the-spa-controller-is-eager-and-sits-last-on-the-body) · [semantics](#a-panel-without-spa-makes-every-page-visit-a-full-load) |
| The Document's `turbo-prefetch` and `csp-nonce` metas | no counterpart: Livewire has no prefetch and no progress bar | done | — | [semantics](#prefetching-is-off-unless-the-panel-asks-for-it) · [semantics](#the-csp-meta-nonces-turbos-progress-bar-on-every-panel-page) |
| A per-link navigate attribute (`wire:navigate`, `wire:navigate.hover`) | [`generate_href_html($href, …, $spaMode)`](../../../vendor/filament/support/src/helpers.php) | done | — | [diverges](#turbo-drive-navigates-every-link-in-a-spa-panel-so-no-component-renders-a-per-link-attribute) |
| The history entry under tabs and the wizard, and a fragment link | no counterpart: Livewire keeps its own history state | done | — | [semantics](#tabs-and-the-wizard-keep-turbos-history-state-and-a-fragment-link-opts-out-of-drive) |
| A custom or plugin page's frames, and `turbo-root` | no counterpart | done | — | [semantics](#a-custom-or-plugin-page-keeps-its-frames-and-turbo-root-is-the-applications) |
| The global search kept across a visit | `x-persist="topbar.end.panel-…"` | done | — | [global-search.md](global-search.md#the-search-field-is-permanent-under-spa-and-the-rest-of-the-topbar-end-is-not) |
| The alert's confirm before a Drive visit | `setUpSpaModeUnsavedDataChangesAlert` | done | — | [unsaved-changes-alert.md](unsaved-changes-alert.md#the-spa-arm-guards-a-drive-visit-and-leaves-back-and-forward-to-turbo) |
| The guard on Back and Forward | `livewire:navigate` with `history: true` | skipped | — | [diverges](#back-and-forward-are-turbos) |

## Semantics

### A panel without `spa()` makes every page visit a full load

The controller is printed on every panel page with `enabled` set to `hasSpaMode()`.
Connected with `enabled` false it sets `Turbo.session.drive = false`, and cancels every `turbo:before-visit` that still starts (a live redirect after a save, `Turbo.visit()`, a `data-turbo="true"` link or form) into `window.location.assign(url)`, so a dirty page leaves through the one `beforeunload` prompt a full load gives, whichever way the visit started.
Drive off alone would let those visits through, and `data-turbo="false"` on `<body>` would turn the `<turbo-frame>` links and self-targeting frame forms of a custom or plugin page into full loads of a bare fragment.
So a frame on such a page works as its author wrote it, and every page visit is a full load.
The cost is a `data-turbo="true"` form: Turbo fetches its redirect target once as a visit, and the cancelled visit loads it again.
Back and Forward within a page are Turbo's restoration visit, which fires `turbo:visit` with the action `restore` and no request, no dialog and no `beforeunload`, and Turbo would put its snapshot of the page back over a dirty form: the skip link then Back is the case, since the link adds a history entry on the same page.
So the controller turns a restoration visit into `window.location.reload()` and never resumes that visit's `turbo:before-render`, so the render cannot replace a dirty form before the prompt is answered, and the [unsaved-changes alert](unsaved-changes-alert.md#the-spa-arm-guards-a-drive-visit-and-leaves-back-and-forward-to-turbo)'s `beforeunload` prompts on a dirty form: cancelling keeps the page and its edits, and accepting or a clean form reloads.
The reload starts at `turbo:visit`, not at `turbo:before-render`, because a cancelled prompt would otherwise leave a paused render that swallows the next restoration's `turbo:before-render`, and a second Back or Forward would do nothing at all.
The pause holds only the restoration's own render: the first `turbo:before-render` after it clears the controller's flag, so after a cancelled prompt the 4xx or 5xx page a `data-turbo="true"` form answers with still renders.
A frame link with a `data-turbo-action` never reaches a restoration visit in such a panel: `turbo:before-visit` turns it into a full load first.
After a same-page history entry (the skip link), a dirty edit and Back, cancelling the `beforeunload` prompt keeps the edit, but the address bar shows the earlier entry, because the browser has already moved history (`popstate`) before the prompt and Turbo fires no cancelable event for a restoration.
A restoration with no snapshot in Turbo's cache sends one extra fetch before the reload, because Turbo's `Visit.start()` has its adapter issue the request for the page it has no snapshot of before it fires `turbo:visit`, where the controller reloads.
Back after a turbo-frame advance link (`data-turbo-action="advance"`) can leave the frame and the address bar out of step.

### An application with `ux-turbo` loses Drive in every panel until it calls `spa()`

An application that installs `symfony/ux-turbo` gets Drive on every page, because the bundle's `turbo-core` controller imports Turbo and every link becomes a visit.
In a panel the `spa` controller turns it off, and `spa()` turns it on for that panel.
A plain link or form outside a frame is a full load, and `data-turbo="true"` does not opt back in.
An application without `ux-turbo` sees no change.

### The `spa` controller is eager and sits last on the body

The Document prints `sylament--panels--spa` as the last source of `<body>`'s attributes, after the page's `getExtraBodyAttributes()`.
A page cannot undo the switch with its own `data-controller` or value attributes, since later sources win in `sy_attrs()` and a controller token is appended; printed first, a page's `enabled` value would have won and silently undone the mode.
The controller is `fetch: eager` for a reason beyond the house rule: a visit that starts before `connect()` ran escapes the switch, and an eager controller leaves no such window.
An application that leaves panels' block out of its `assets/controllers.json`, or disables `spa`, gets no switch: with `symfony/ux-turbo` installed, every panel keeps Turbo Drive whether or not it calls `spa()`, and its exceptions are ignored, with no error in the page or the log; [`sylament:check` names the omission](check-command.md#a-controller-a-package-declares-and-controllersjson-lacks-renders-without-behaviour).
A page's own `data-turbo="false"` on `<body>` in a `spa()` panel turns its links into full loads, which is an explicit per-page opt-out and stays available.

### An exception is a glob matched against the absolute URL and the path with its query

`spaUrlExceptions()` replaces the list, as Filament's panel setter, and `getSpaUrlExceptions()` evaluates it.
Each entry is Filament's `Str::is` pattern: anchored, `*` matches anything, every other character is literal.
The controller tests it against the absolute URL and against the path plus query, so `/admin/settings*` and `*/admin/settings*` both match, and a pattern written with the host does too.
A click on a matching link is left to the browser (`turbo:click` is prevented), a matching prefetch is cancelled, and a matching visit that still starts becomes `window.location.assign()`.
The match runs only in a `spa()` panel; a panel that is not has every visit cancelled already.

### Prefetching is off unless the panel asks for it

Turbo 8 prefetches a link on hover by default, each prefetch a full server render of the page.
Filament prefetches only with `wire:navigate.hover`, which its panel turns on with `spa(hasPrefetching: true)`.
So the Document prints `<meta name="turbo-prefetch" content="false">` unless the panel is `spa()` with prefetching, and a panel that is not `spa()` prints it as well.

### The CSP meta nonces Turbo's progress bar on every panel page

Under a nonce policy, the `<style>` Turbo injects for its progress bar violates `style-src` on every full load of any page that loads Turbo, `spa()` or not.
Inside its `csp_nonce` guard the Document prints `<meta name="csp-nonce" nonce="…">` with the style nonce; Turbo reads the nonce attribute, which survives its head merge, where a `content` attribute is replaced on each visit.
A panel without a CSP bundle prints no meta.

### Tabs and the wizard keep Turbo's history state, and a fragment link opts out of Drive

Schemas' tabs and wizard write the query string with `history.replaceState(history.state, …)`, so the entry keeps the restoration state Turbo stamped on it; with `null` there, Back under Drive restores the other page's body under the tabs URL ([tabs.md](../schemas/tabs.md#the-query-string-is-written-over-the-entry-with-turbos-history-state-kept), [wizard.md](../schemas/wizard.md#the-query-string-is-written-over-the-entry-with-turbos-history-state-kept)).
A fragment link such as the skip link carries `data-turbo="false"`, which stops the Drive visit: Turbo 8.0.23 makes a same-page `href="#…"` link a Drive visit, which refetches the page and, on a dirty form, prompts and then discards the edits.
The attribute does not cover the Back that follows the link, which [is Turbo's restoration visit](#back-and-forward-are-turbos).
Every `href="#…"` a panels template renders is marked so.

### A custom or plugin page keeps its frames, and `turbo-root` is the application's

A `<turbo-frame>` on a custom or plugin page works in both modes, because the controller never touches frame navigation.
No `turbo-root` meta is printed: it would save one request when a visit leaves the panel, and it would turn frame links and forms outside the panel's path into full loads.
An application that wants it prints the meta itself.

## Divergences

### The getter throws when `ux-turbo` is missing

Filament's `hasSpaMode()` is a plain getter.
`hasSpaMode()` here throws a `LogicException` naming `symfony/ux-turbo` when its condition is true and `Symfony\UX\Turbo\TurboBundle` does not exist, because an optional package fails loudly where the user opts in, and a panel that asked for `spa()` without Turbo would otherwise render a working-looking panel with no Drive.
The throw sits in the getter, not in `spa()`, because a `Closure` condition is known only when it is evaluated.
A case pins the arm through a protected `@internal` seam that names the class, since the suite has `ux-turbo` installed and cannot uninstall it.

### Turbo Drive navigates every link in a `spa()` panel, so no component renders a per-link attribute

Filament's `generate_href_html()` adds `wire:navigate` to a link when the panel is in SPA mode, and `wire:navigate.hover` when it prefetches, so each button, link, badge, dropdown item, icon button and tab item decides per link.
Turbo Drive decides for the page: every link inside the body is a visit, and a link opts out with `data-turbo="false"`.
So the components render a plain `href`, and the panel's mode is the controller's `enabled` value; the exceptions are the controller's glob list, which Filament applies when it renders each `href`.

### Back and Forward are Turbo's

Turbo fires no cancelable event for a restoration visit, so a Back or Forward in a `spa()` panel leaves a dirty form without a prompt and restores the other page from Turbo's cache.
A Back that stays on the page does the same: the skip link adds a history entry, and Back from it restores Turbo's snapshot of the same page, so a dirty form silently loses its edits with no request and no prompt.
`data-turbo="false"` on the skip link stops the Drive visit the link would start, not this restoration, so the hole is part of the divergence.
Filament's navigate event is cancelable with `history: true`.
A guard would need a head script ahead of Turbo's `popstate` listener and Turbo's private `history.state.turbo.restorationIndex`, so the panel ships none and uses what Turbo gives.
A panel that is not `spa()` has no such hole, because [its controller reloads the page on a restoration](#a-panel-without-spa-makes-every-page-visit-a-full-load).
The edits a Back leaves behind are recorded with the alert ([unsaved-changes-alert.md](unsaved-changes-alert.md#the-spa-arm-guards-a-drive-visit-and-leaves-back-and-forward-to-turbo)).
