---
description: The browser's "leave site?" prompt on a panel page with unsaved edits or a mounted action, its server marker, the panel knob and the Stimulus guard.
ports:
  - vendor/filament/filament/src/Pages/Concerns/HasUnsavedDataChangesAlert.php
  - vendor/filament/filament/src/Panel/Concerns/HasUnsavedChangesAlerts.php
  - vendor/filament/filament/resources/js/unsaved-changes-alert.js
  - vendor/filament/filament/resources/views/components/unsaved-action-changes-alert.blade.php
owns:
  - packages/panels/assets/src/controllers/unsaved_changes_controller.ts
  - packages/panels/src/Pages/Concerns/HasUnsavedDataChangesAlert.php
  - packages/panels/src/Panel/Concerns/HasUnsavedChangesAlerts.php
---
# The unsaved-changes alert (panels)

The alert is three pieces: [`Pages\Concerns\HasUnsavedDataChangesAlert`](../../../packages/panels/src/Pages/Concerns/HasUnsavedDataChangesAlert.php) (the `savedDataHash` marker, `rememberData()` and the per-page switch), the panel knob [`Panel::unsavedChangesAlerts()`](../../../packages/panels/src/Panel/Concerns/HasUnsavedChangesAlerts.php), and the [`sylament--panels--unsaved-changes`](../../../packages/panels/assets/src/controllers/unsaved_changes_controller.ts) Stimulus controller, bound to a sentinel `<div>` the page partials emit inside the live root.
The PHP surface is Filament's name for name; the JavaScript is not, because the hash Filament compares in the browser **cannot be recomputed there** under Sylament's binding defaults, so the port compares client-side signals instead and treats the hash as a marker.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`$savedDataHash`](../../../packages/panels/src/Pages/Concerns/HasUnsavedDataChangesAlert.php) | `#[Locked] public string $savedDataHash` | done | — | [diverges](#the-prop-is-a-nullable-liveprop-where-filaments-is-an-uninitialized-locked-string) |
| [`rememberData()`](../../../packages/panels/src/Pages/Concerns/HasUnsavedDataChangesAlert.php) | the same | done | — | [semantics](#the-alert-is-armed-by-explicit-rememberdata-calls-because-ux-has-no-mounttrait-hook) |
| [`hasUnsavedDataChangesAlert()`](../../../packages/panels/src/Pages/Concerns/HasUnsavedDataChangesAlert.php) + `$hasUnsavedDataChangesAlert` on the trait, and the `false` default on [`Pages\Page`](../../../packages/panels/src/Pages/Page.php) | the trait's method and property | done | — | [semantics](#a-page-overrides-the-method-never-the-property) · [diverges](#hasunsaveddatachangesalert-is-public-because-the-partials-read-it) |
| [`Panel::unsavedChangesAlerts()`](../../../packages/panels/src/Panel/Concerns/HasUnsavedChangesAlerts.php) + `hasUnsavedChangesAlerts()` | the same pair | done | — | — |
| The sentinel `<div class="sy-pa-unsaved-changes">` on both page partials | the data-alert `@script` blocks of `page/index.blade.php` and the `unsaved-action-changes-alert` component | done | — | [semantics](#the-sentinel-is-an-inner-element-not-a-second-controller-on-the-live-root) |
| [`unsaved_changes_controller.ts`](../../../packages/panels/assets/src/controllers/unsaved_changes_controller.ts) — the OR-ed signals | `setUpUnsavedDataChangesAlert` + `setUpUnsavedActionChangesAlert` | done | — | [semantics](#the-guard-is-three-or-ed-client-signals-not-one-hash-comparison) · [semantics](#a-single-select-with-no-option-chosen-is-not-a-change) · [diverges](#no-hash-is-ever-computed-in-the-browser-so-the-prop-is-a-marker) |
| The disarm on a redirect | `$wire.__instance.effects.redirect` | done | — | [semantics](#the-disarm-is-a-location-header-on-the-render-response) |
| [`savedHashValueChanged()`](../../../packages/panels/assets/src/controllers/unsaved_changes_controller.ts) — the re-arm | no counterpart — Filament re-reads `$wire.savedDataHash` on every check | done | — | [semantics](#savedhash-is-a-re-arm-trigger-not-the-comparand) |
| The `unsaved-changes` block in [`package.json`](../../../packages/panels/assets/package.json), `fetch: eager` | no counterpart — Filament ships one asset bundle | done | — | [diverges](#an-app-that-omits-the-controller-block-loses-the-guard-silently) |
| `mountHasUnsavedDataChangesAlert()` | the trait's Livewire mount hook | skipped | — | [renames.md](../renames.md#a-livewire-hook-named-by-convention-has-no-ux-counterpart) · [semantics](#the-alert-is-armed-by-explicit-rememberdata-calls-because-ux-has-no-mounttrait-hook) |
| `js-md5` and the client-side hash | `window.jsMd5(...)` | skipped | — | [diverges](#no-hash-is-ever-computed-in-the-browser-so-the-prop-is-a-marker) |
| The SPA arm: a `turbo:before-visit` confirm with the configurable body text | `setUpSpaModeUnsavedDataChangesAlert` and its `confirm()` body text | done | — | [semantics](#the-spa-arm-skips-a-visit-another-listener-prevented-and-a-redirect-and-marks-an-accepted-leave) · [diverges](#the-spa-arm-guards-a-drive-visit-and-leaves-back-and-forward-to-turbo) |
| The `unsaved_changes_alert.body` text | `filament-panels::unsaved-changes-alert.body` | done | — | — |
| The re-baseline after a bfcache restore | Filament re-reads `$wire.data` on every check, so a restore compares fresh | skipped | — | [diverges](#a-bfcache-restore-keeps-the-guard-armed-rather-than-re-baselining) |

## Semantics

### A page overrides the method, never the property

`Pages\Page` declares `hasUnsavedDataChangesAlert(): bool { return false; }`, so every page partial can ask any page.
The trait overrides it with `$this->hasUnsavedDataChangesAlert ?? $this->getPanel()->hasUnsavedChangesAlerts()`, and a trait method outranks an inherited one, so composing the trait is what opts a page into the panel knob.

The `?bool $hasUnsavedDataChangesAlert` property is for **subclasses of a page that already composes the trait**, Filament's own shape, where `CreateRecord` composes and a user's page sets the property.
A class that composes the trait *and* redeclares the property with a different default is a PHP fatal at class load ("definition differs and is considered incompatible"), which the test kernel's recursive fixture load turns into a red suite rather than a readable error.
So a composing page that wants the alert unconditionally overrides the **method**, with a docblock saying why.

### The alert is armed by explicit `rememberData()` calls, because UX has no `mount<Trait>()` hook

Livewire calls `mountHasUnsavedDataChangesAlert()` automatically for any trait whose name matches, and Filament's fills the hash at mount; Filament also calls `rememberData()` after the commit in `CreateRecord::create()`, `EditRecord::save()` and `EditRecord::saveFormComponentOnly()`.
UX LiveComponent has no such mount convention, so the port writes its calls out: `CreateRecord::mount()` and `EditRecord::mount()` call `rememberData()` after `fillForm()`, and `create()` / `save()` call it after the write and before the notification.

`rememberData()` is a no-op unless the alert is on, so a page composing the trait under a panel that guards nothing marks nothing and its `savedDataHash` stays `null`.
The hash is Filament's expression with `str_replace()` in place of the `Str` chain: `md5(str_replace('\\', '', (string) json_encode($this->data, JSON_UNESCAPED_UNICODE)))`.
`$this->data` is the composing page's own writable `LiveProp`; the trait is composed only by pages that declare one.

### The sentinel is an inner element, not a second controller on the live root

Both page partials emit `<div class="sy-pa-unsaved-changes" {{ stimulus_controller('sylament--panels--unsaved-changes', {…}) }}></div>` as the last child of the page root, rendered when `this.hasUnsavedDataChangesAlert or this.getPanel.hasUnsavedChangesAlerts`, so the actions-only arm still arms on a page that hosts no `data` at all.
It is not put on the live root, as the [`GlobalSearch` controller](global-search.md#the-stimulus-controller-rides-the-inner-element-not-the-live-root) is not: the sentinel owns no target or action and reads only its values, so it needs no host, and the root's bag stays the live component's own.
The sentinel's values are pinned, **and** the negative: the root's `data-controller` is exactly `live`.

The controller reads five values: `savedHash` (the marker, or `''`), `dataModel` (`'data'` when the page arms the data half, `''` otherwise), `guardActions` (the panel knob), `spa` (whether the panel navigates with Turbo Drive, [`hasSpaMode()`](spa-mode.md)) and `message` (the confirm text, `unsaved_changes_alert.body` in `sylament-panels`, Filament's English).

### The guard is three OR-ed client signals, not one hash comparison

`#isDirty()` answers true when any of these holds:

1. **A typed-but-unsent edit.**
   `component.valueStore.getDirtyProps()` carries a key equal to the data model or prefixed by it (`data.title`).
   This is the signal Filament does not need and the port cannot do without: under Sylament's default `norender|` binding a keystroke never reaches the server, so `getData('data')` still holds the last synced value while the input on screen does not.
2. **A synced-but-unsaved edit.**
   `JSON.stringify(component.getData(dataModel))` differs from the baseline the controller took.
   This catches a field bound `live()`, whose value *has* reached the store.
3. **A mounted action.**
   `component.getData('mountedActions')` is non-empty and `guardActions` is on, as in Filament's `setUpUnsavedActionChangesAlert` over `HasActions`' prop.
   Filament arms only for a frame whose `hasUnsavedChangesAlert` flag is on; the port arms for every mounted frame, because the action-side flag is [actions' todo row](../actions/can-open-modal.md#surface).
   The prop it reads is the page host's own: a nested relation manager keeps its own `mountedActions`, so a modal opened from a manager does not arm the page guard, which is the scope of Filament's page-level alert too.

The controller only ever **reads** (`getData()`, `valueStore.getDirtyProps()`, `valueStore.getOriginalProps()` and the `mountedActions` prop), never `set()`.
`savedDataHash` is not writable, so a write would surface as a `HydrationException` on the next request rather than as anything visible in the browser.

The host is resolved once in `connect()` through `resolveLiveHost()` under a `#generation` guard, with the same silent `catch { return; }` tables' column manager uses: with no live host there is no state to guard, and staying inert is better than prompting on every navigation against an empty baseline.
The `beforeunload` prompt itself is browser behavior, verified in a browser pass rather than by a test.

### `savedHash` is a re-arm trigger, not the comparand

The controller never compares `savedHashValue` to anything.
It re-takes its own baseline when the value **changes**: a live morph re-stamps the sentinel's attribute in place without reconnecting the controller, and Stimulus fires `savedHashValueChanged()` for exactly that.
So a save that returns no redirect, the ordinary `EditRecord::save()`, re-arms the guard against the state it just wrote, and navigating away afterwards prompts nothing.

That is why the marker's *value* never has to be reproducible in the browser, and why the prop can be an opaque md5 that no JavaScript hashes.
It also means the server must change the hash whenever it saves, which is what `rememberData()`'s position after the write guarantees, and which is pinned.

### The disarm is a `Location` header on the render response

`#navigating` is set from the `render:started` hook when the backend response carries a `Location` header, and cleared on `render:finished`.
That is the only hook UX fires on a redirect, because the live controller navigates and returns before it reaches `render:finished`, so it is the port's equivalent of Filament's `$wire.__instance.effects.redirect` probe, and it is a *response* fact rather than a submit flag: any live action that redirects disarms the guard, and one that does not leaves it armed.

### A single `Select` with no option chosen is not a change

UX Live writes a single native `<select data-model>`'s value onto the store when it attaches and after every render, and a `Select` with a placeholder holds `""` where its prop started as `null`, so `getDirtyProps()` lists that field on a page nobody touched.
A dirty key whose value is `""` while the original prop at that path is `null` is therefore not a change, and a pristine create or edit page with one empty select does not prompt.
Choosing an option and then the empty one again leaves the key at `""` over a `null`, which is no change either; choosing a real option still prompts.
The phantom `""` is still sent to the server on every request, where the server turns it back into `null`; only the alert's false positive is fixed here, and the cause sits in UX Live's plugin.

### The SPA arm skips a visit another listener prevented and a redirect, and marks an accepted leave

The `turbo:before-visit` listener runs after the [`spa` controller](spa-mode.md#a-panel-without-spa-makes-every-page-visit-a-full-load)'s, which listens in the capture phase, and does nothing for a visit that is already prevented (an excepted URL sent to the browser) or that a live redirect started (`#navigating`, set by `render:started` before UX calls `Turbo.visit()`).
For any other visit it asks `confirm(message)` when the form data is dirty and prevents the visit on cancel, so the page, the edits and an open modal stay.
An accepted confirm sets `#leaving`, which `beforeunload` honors: Turbo turns a visit into a full reload when the tracked head differs (a visit into another panel or out of the panel), and the browser would otherwise ask a second time.
`#leaving` clears on the next task when no `turbo:visit` followed, so a visit some other listener canceled after the confirm leaves `beforeunload` armed.

## Divergences

### No hash is ever computed in the browser, so the prop is a marker

Filament's `beforeunload` handler recomputes `jsMd5(JSON.stringify($wire.data).replace(/\\/g, ''))` on the client and compares it with `$wire.savedDataHash`.
That comparison is unavailable here: `$wire.data` in Livewire tracks every keystroke, while under Sylament's `norender|` binding the equivalent store value lags the input, so a recomputed hash would match the saved one on a page full of unsent edits and the prompt would never fire.

So the port keeps the PHP surface (a server-computed md5 in a `LiveProp`) and gives it a different job: it is a **marker that the saved state changed**, read only through [the re-arm callback](#savedhash-is-a-re-arm-trigger-not-the-comparand).
`js-md5` is not a dependency and no hashing ships in the controller.

The trade is honest in both directions.
The port catches a case Filament misses, a typed-but-unsent edit, through the dirty-props scan.
And it is coarser in one: an edit typed and then typed back to its original value leaves the prop dirty, so the port prompts where Filament's hash comparison would not.
Prompting on a no-op edit is the safe side of that error.

### The prop is a nullable `LiveProp` where Filament's is an uninitialized `#[Locked]` string

Filament declares `#[Locked] public string $savedDataHash` with no initializer and fills it at mount.
Read before `rememberData()` ran, that is a typed-property access error in PHP, harmless there because the mount hook always runs first.
Here `mount()` is the page's own and the trait cannot guarantee it, and the partial reads the prop on every render, so it is `#[LiveProp] public ?string $savedDataHash = null`: a page under a panel that guards nothing renders `null` and the template falls back to `''`.

There is no `#[Locked]` equivalent to port: UX props are non-writable unless declared `writable: true`, which this one is not, so the client cannot set it in the first place.

### `hasUnsavedDataChangesAlert()` is public because the partials read it

Filament's trait method is `protected`, read only by the page's own Blade view.
Ours is `public`, on the trait and on `Pages\Page`, because the page partials read `this.hasUnsavedDataChangesAlert` and Twig reaches only public members.

### The SPA arm guards a Drive visit and leaves Back and Forward to Turbo

`setUpSpaModeUnsavedDataChangesAlert` hooks `livewire:navigate`, which is cancelable and carries `history: true` for the history buttons, and raises a `confirm()` with configurable text.
The port's counterpart is the `turbo:before-visit` listener, active when the panel is [`spa()`](spa-mode.md), with Filament's English under `unsaved_changes_alert.body`; in a panel that is not `spa()` every navigation is a real page load and `beforeunload` is the only hook, whose prompt text the browser owns.
Back and Forward within a page reload it there too, because the [`spa` controller](spa-mode.md#a-panel-without-spa-makes-every-page-visit-a-full-load) turns Turbo's restoration visit into a reload, so a dirty form prompts on the skip link then Back as it does on any other way out.
It checks the data only, as Filament's arm does: an open mounted action is guarded by `beforeunload` alone, so a Drive visit with a modal open leaves it behind without a prompt, as it does in Filament.

Turbo fires no cancelable event for Back and Forward, so in a `spa()` panel they leave a dirty form without a prompt and its edits are lost.
That includes the Back after the skip link: the link adds a history entry on the same page, and Back from it restores Turbo's snapshot of the same page with no request and no prompt, so the form silently loses its edits although the user never left the page; `data-turbo="false"` on the skip link stops the visit the link would start, not this restoration.
A head script ahead of Turbo's `popstate` listener could stop a restore, and it would read Turbo's private `history.state.turbo.restorationIndex`; the panel uses what Turbo gives instead, and the history buttons are the one way out of a dirty form that does not ask.

### A bfcache restore keeps the guard armed rather than re-baselining

Filament re-reads `$wire.data` on each `beforeunload`, so a page restored from the back/forward cache compares whatever the restored `$wire` holds.
Ours takes its baseline in `connect()`, and a bfcache restore does **not** reconnect the controller: the baseline taken before the page was frozen survives, the dirty state survives with it, and the guard stays armed.
So navigating away from a restored page with unsaved edits still prompts, which is the behavior the guard exists for.

Recorded because the opposite is the natural prediction (a restore re-baselining and therefore *not* prompting); the browser pass is what confirms which of the two the user sees.

### An app that omits the controller block loses the guard silently

The `unsaved-changes` block is declared `fetch: eager`, like the package's other controllers, and for a sharper reason: a guard that arms late is absent exactly when it matters.
It shares their failure mode, though: a consuming application that leaves the block out of its `assets/controllers.json` navigates away from unsaved edits with no prompt and no error in the page or the log.
The page still renders and still saves, so the omission is degraded rather than broken, which is why [`sylament:check` names it](../support/check-command.md#a-controller-a-package-declares-and-controllersjson-lacks-renders-without-behavior) and it is recorded here and in [the asset notes](../../internals/assets.md#how-does-a-controller-reach-a-consuming-application) rather than guarded by the toolkit.
