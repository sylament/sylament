---
description: 'Dark mode in the browser, for a panel and an application''s own page alike: the theme switcher, its `theme` Stimulus controller and stylesheet, the first-paint script partial and the `sy:theme-changed` event.'
ports:
  - vendor/filament/filament/resources/views/components/theme-switcher/
  - vendor/filament/filament/resources/css/components/theme-switcher.css
  - vendor/filament/filament/resources/js/dark-mode.js
owns:
  - packages/support/templates/components/ThemeSwitcher/
  - packages/support/templates/partials/ThemeScript/
  - packages/support/assets/src/controllers/theme_controller.ts
  - packages/support/assets/src/styles/components/theme-switcher.css
---
# Theme switcher (support)

`<twig:SylamentSupport:ThemeSwitcher>` is Filament's three-button theme switcher, the [`ThemeScript`](../../../packages/support/templates/partials/ThemeScript/index.html.twig) partial applies the stored choice before the first paint, and one window event, `sy:theme-changed`, carries a new choice from the switcher or from application code to the partial, which stores and applies it.
A panel renders the partial and the switcher from its own settings ([panel.md](../panels/panel.md#a-panels-dark-mode-settings-reach-html-the-first-paint-script-and-the-switcher)); an application's own page renders them from its base template:

```twig
{{ include('@SylamentSupport/partials/ThemeScript/index.html.twig', {defaultMode: 'system'}, withContext: false) }}
{{ sylament_styles() }}
…
<twig:SylamentSupport:ThemeSwitcher />
```

The include passes `withContext: false`, as the Document's does, so a base template's own `isEnabled`, `isForced` or `defaultMode` variable never reaches the partial in place of its default.

Application code switches the theme and follows it through the same event, with or without a switcher on the page:

```js
window.dispatchEvent(new CustomEvent('sy:theme-changed', { detail: { mode: 'dark' } }));

window.addEventListener('sy:theme-changed', (event) => console.log(event.detail.mode));
```

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`ThemeSwitcher`](../../../packages/support/templates/components/ThemeSwitcher/index.html.twig), with its `defaultMode` prop | [`theme-switcher/`](../../../vendor/filament/filament/resources/views/components/theme-switcher/index.blade.php) | done | — | [semantics](#the-switchers-three-buttons-are-written-out-not-looped) · [semantics](#the-switchers-pressed-state-is-client-only-and-survives-a-refresh-under-an-eager-live-controller) · [diverges](#the-switcher-lives-in-support-under-code-less-classes) · [diverges](#the-buttons-are-pressed-toggles-in-a-group-with-no-tooltip) |
| The switcher's texts, `layout.actions.theme_switcher.*` in the `sylament` domain | `filament-panels::layout.actions.theme_switcher.*` | done | — | [diverges](#the-switcher-lives-in-support-under-code-less-classes) |
| [`theme-switcher.css`](../../../packages/support/assets/src/styles/components/theme-switcher.css) | [`components/theme-switcher.css`](../../../vendor/filament/filament/resources/css/components/theme-switcher.css) | done | — | [diverges](#the-switcher-lives-in-support-under-code-less-classes) |
| [The `ThemeScript` partial](../../../packages/support/templates/partials/ThemeScript/index.html.twig), with its `defaultMode`, `isEnabled` and `isForced` context | [`base.blade.php`](../../../vendor/filament/filament/resources/views/components/layout/base.blade.php)'s dark-mode scripts | done | — | [semantics](#the-first-paint-is-one-script-and-it-agrees-with-the-controller) · [diverges](#nothing-writes-the-stored-choice-at-load) |
| The partial's `sy:theme-changed` listener and its operating-system handler | [`dark-mode.js`](../../../vendor/filament/filament/resources/js/dark-mode.js) | done | — | [semantics](#the-partial-applies-every-valid-theme-event-and-registers-once-per-window) · [semantics](#an-operating-system-change-re-applies-system-and-dispatches-nothing) · [diverges](#the-listener-ignores-a-mode-that-is-not-light-dark-or-system) · [diverges](#a-page-whose-dark-mode-is-forced-or-off-ignores-the-theme-event) · [diverges](#another-tabs-pick-does-not-change-how-this-tab-follows-the-operating-system) |
| [The `theme` controller](../../../packages/support/assets/src/controllers/theme_controller.ts) | [`theme-switcher/`](../../../vendor/filament/filament/resources/views/components/theme-switcher/index.blade.php)'s `x-data` | done | — | [semantics](#the-theme-controller-owns-neither-the-dark-variant-nor-the-first-paint) · [diverges](#the-stored-choice-is-under-a-sylament-key) · [assets.md](../panels/assets.md#a-consuming-app-that-omits-a-controller-block-degrades-silently) |
| `sy:theme-changed` on `window`, with `detail: { mode }`, the command and the notification | `theme-changed`, dispatched by [`theme-switcher/`](../../../vendor/filament/filament/resources/views/components/theme-switcher/index.blade.php) and heard by [`dark-mode.js`](../../../vendor/filament/filament/resources/js/dark-mode.js) | done | — | [diverges](#the-theme-event-is-filaments-behind-the-sy-prefix-with-an-object-detail) · [diverges](#a-page-whose-dark-mode-is-forced-or-off-ignores-the-theme-event) |
| `$store.theme`, the resolved `light` or `dark` Alpine store tooltips read | [`dark-mode.js`](../../../vendor/filament/filament/resources/js/dark-mode.js) | skipped | — | [semantics](#the-theme-controller-owns-neither-the-dark-variant-nor-the-first-paint) |

## Contract

What an application writes and listens to; anything not listed is Internal ([stability.md](../../internals/stability.md#javascript-and-the-live-protocol)).
The identifier, the value, the target and the action serve an application's override of the `ThemeSwitcher` tag's template; the event and the command serve application JavaScript.

| Piece | Value |
| --- | --- |
| Identifier | `sylament--support--theme`, on the switcher's `role="group"` root (J1) |
| Value | `defaultMode` (String, default `system`): the mode the controller presses on a page without the `ThemeScript` partial when no valid choice is stored, which the switcher fills from its `defaultMode` prop (J2) |
| Target | `button` on each button, the element the controller presses (`aria-pressed`) for the current mode (J3) |
| Action | `select` on each button, reading the button's `data-theme` (`light`, `dark` or `system`); a button with any other value, or the mode already pressed, does nothing (J4) |
| Event | `sy:theme-changed` on `window`, with `detail: { mode }`, `mode` being `light`, `dark` or `system`; the switcher dispatches it after a `select` that changes the mode, never at load, at connect or on an operating-system preference change (J5) |
| Command | the same `sy:theme-changed`, dispatched on `window` by application code, switches the theme on any page that prints the `ThemeScript` partial, and every switcher on the page presses the mode it carries (J7) |
| Requirement | the switcher needs the `ThemeScript` partial on its page, since the partial stores and applies the mode and the switcher only presses; without it the controller warns once in debug |

The stored choice, `localStorage['sylament.theme']`, is Internal under row J12, and the partial's per-window state is Internal under row J11.

## Semantics

### The first paint is one script, and it agrees with the controller

The `ThemeScript` partial prints the one inline `<script>` support writes, and it is there because nothing else can be: it sets `dark` on `<html>` before the stylesheet is requested, which is the only placement that avoids a light flash on every dark page load, and a Stimulus controller connects far too late.
The panels Document prints a second one after it, panels' sidebar script, for the same reason and under the same nonce ([layout-templates.md](../panels/layout-templates.md#the-sidebars-stored-state-is-applied-by-a-head-script-before-the-first-paint)).
It carries a `nonce` from `csp_nonce('script')` inside `{% guard function csp_nonce %}`, so a page under a CSP bundle runs it and a page without one prints it plain.
Its context is `defaultMode` (a `ThemeMode` value, `system` when absent), `isEnabled` (`true` when absent) and `isForced` (`false` when absent), so an application's page passes only what it changes.
With `isEnabled` false or `isForced` true it prints nothing: a page without dark mode never gets `.dark`, and a forced page carries `class="dark"` from the server, which the panels Document writes through its `htmlAttributes`.
Otherwise the stored choice wins, then `defaultMode`, which the script reads from its own `data-default-mode` attribute, then `system` when `defaultMode` is no mode either, and `system` follows `prefers-color-scheme`.
The script sets the class with `classList.toggle('dark', …)`, so it removes a `dark` the resolved mode does not call for as well as adding one.

On a page with the partial a connecting controller takes [the mode the partial last applied](#the-partial-applies-every-valid-theme-event-and-registers-once-per-window), so the two never disagree about which button is pressed.
On a page without it the controller resolves the mode by the same rule, a stored `light`, `dark` or `system` winning and an absent key, unreadable storage or an unrecognized value falling to its `defaultMode` value, then to `system`.
Both storage reads are `try`-guarded, so a browser refusing storage falls to the default rather than throwing before the stylesheet loads.
The switcher's `defaultMode` prop is Filament's panel-default fallback passed in rather than read from a global; on a page with the partial the applied mode already carries it, as Filament's head script does, so it decides only on a page without the partial.
Under Turbo Drive the partial's window state outlives a visit, so a switcher on a later page without the partial presses the mode last applied, which is also the mode `<html>` still shows.
The partial is the only code that applies a choice, at load and on [every theme event](#the-partial-applies-every-valid-theme-event-and-registers-once-per-window), so a page that renders the switcher includes the partial too: without it a visitor who stored `dark` gets a light page with the dark button pressed, and a pick presses its button while the page stays as it is.

### The partial applies every valid theme event, and registers once per window

Beside the first paint, the partial's script registers a `sy:theme-changed` listener on `window` that stores the event's `detail.mode` under `localStorage['sylament.theme']`, inside a `try`, and sets `dark` on `<html>` from it, `system` following `prefers-color-scheme`.
It is Filament's `dark-mode.js` listener, and it hears the switcher's pick and an application's own dispatch alike, since both are the one event.
The script keeps its state on `window` under `Symbol.for('sylament.theme')`: each run refreshes the default mode and re-applies the class, and only the first run registers the listeners.
A second run, such as Turbo can make on a visit to another page that prints the partial, therefore leaves one listener of each kind, and moves the class to the new page's default when nothing is stored.
The state also keeps the tab's last applied mode: each run seeds the kept mode with the mode it applies, the stored choice or the default mode, and the listener replaces it with every mode it applies.
The operating-system handler and a connecting switcher read the tab's last applied mode, storage refused or not: a picked `dark` survives a preference change, and a switcher that connects after a pick, on a Turbo Drive visit or a re-render, presses what the page shows.

### An operating-system change re-applies `system` and dispatches nothing

The partial also listens to `prefers-color-scheme`'s `change`, and while [the tab's last applied mode](#the-partial-applies-every-valid-theme-event-and-registers-once-per-window) is `system` it sets the class again from the new preference, as `dark-mode.js` does for a stored `system`.
That change dispatches no `sy:theme-changed`, in Filament as here, because the choice is still `system`; an application following the resolved appearance rather than the choice listens to `matchMedia('(prefers-color-scheme: dark)')` itself.

### The theme controller owns neither the dark variant nor the first paint

At connect the `theme` controller takes into memory the tab's last applied mode from the partial's state, or, on a page without the partial, the stored choice under [a Sylament key](#the-stored-choice-is-under-a-sylament-key) and then its `defaultMode` value, and presses that mode's button, `aria-pressed` and `sy-active`.
It never writes the key, never sets the `dark` class and never watches the operating-system preference: a pick dispatches [`sy:theme-changed`](#the-theme-event-is-filaments-behind-the-sy-prefix-with-an-object-detail), and the controller presses from every valid `sy:theme-changed` it hears on `window`, its own included.
So every switcher on a page presses together, whichever was clicked and whether application code dispatched the event, and the re-pick check compares with the pressed mode rather than with storage, so a browser refusing storage still dispatches once per real change.
On a panel that forces dark mode or turns it off the partial prints nothing, so a stray switcher there, which [the layout contract](../panels/custom-pages.md#every-layout-takes-one-five-prop-contract) keeps off such a panel, presses its buttons and leaves the class on `<html>` as the server set it, through picks and operating-system changes alike.
At connect, when no `ThemeScript` has run on the page, the controller warns once in Stimulus's debug mode that the switcher needs the partial.
The `dark` variant is support's (`@variant dark (&:where(.dark, .dark *))`), and so is `:root.dark { color-scheme: dark }` in support's `base.css`, which is correct on any page.
The first paint is [the partial's](#the-first-paint-is-one-script-and-it-agrees-with-the-controller).
Filament keeps the resolved mode in an Alpine `$store.theme` that its tooltips read for their own theme; the port has no Alpine store, and the class on `<html>` is the one state.

### The switcher's three buttons are written out, not looped

The switcher is a `role="group"` of three buttons, light, dark and system, each carrying its `data-theme` value, an `aria-pressed` the controller keeps in sync, and its own overridable icon alias, `SupportIconAlias::THEME_SWITCHER_LIGHT_BUTTON`, `_DARK_BUTTON` and `_SYSTEM_BUTTON`.
The buttons are written out rather than looped, because a computed `constant('…THEME_SWITCHER_' ~ theme|upper ~ '_BUTTON')` would be invisible to Twig-CS-Fixer's `ValidConstantFunctionRule`, the one check in the toolchain that validates a hardcoded FQCN string, and Filament unrolls the same three too.
Each button also fires `sylament--support--dropdown#close` beside the theme action, so picking a theme dismisses the menu it sits in, Filament's `(theme = …) && close()` in one attribute.
Rendered outside a dropdown the extra action is inert, Stimulus ignoring an action whose controller is on no ancestor.

### The switcher's pressed state is client-only, and survives a refresh under an eager `live` controller

`ThemeSwitcher` renders all three buttons with `aria-pressed="false"` and no `sy-active`; the controller stamps the real state on `connect()` and on every `sy:theme-changed`.
The server never learns the choice, a `localStorage` value the partial and the controller both read, so the markup Twig produces is deliberately wrong until JS runs.
Inside a live root, ux-live-component morphs the subtree from freshly rendered HTML, and its mutation tracker re-applies the attributes the controller changed after the root connected, so the pressed button stays pressed across a refresh while the theme on `<html>` stays put.
That holds only when the application's `live` controller is eager: a lazy one connects the root after the theme controller has stamped its state, the tracker never records the stamp, and one refresh resets every `aria-pressed` and `sy-active`.
On a panel page the switcher sits in the [live topbar](../panels/layout-templates.md#the-topbar-and-the-sidebar-are-live-on-a-page-of-the-panel-serving-them), or in the live sidebar's footer on a panel without a topbar, which is why the shell requires the `live` controller eager, as ux-live-component declares it.
The demo's `PanelShellCard` renders `Layout` inside a live card with a hand-built panel, which draws the static shell, and works because the card does not re-render.

## Divergences

### The switcher lives in support, under code-less classes

Filament's switcher is a panels view; here it is support's, because an application's own page renders it too, and a lower package cannot render a higher package's tag.
Its texts follow it into the `sylament` domain under Filament's key path, `layout.actions.theme_switcher.label` and `.light.label`, `.dark.label` and `.system.label`, as a key reached from a lower package is re-homed ([shipped/catalogues.md](../../../.claude/rules/shipped/catalogues.md)).
Its icon aliases are `SupportIconAlias`'s, and `PanelsIconAlias` keeps Filament's three constant names with the same values, `theme-switcher.light-button` and its two siblings, so an override registered under either constant swaps the same icon.
As a support component its hooks carry no package code: `sy-theme-switcher` and `sy-theme-switcher-btn`, Filament's `fi-theme-switcher` and `fi-theme-switcher-btn`.
The panels tag `SylamentPanels:ThemeSwitcher`, its `sy-pa-theme-switcher` classes and its `sylament--panels--theme` identifier are removed rather than aliased, since nothing is tagged yet.

### The stored choice is under a Sylament key

Filament persists the choice as `localStorage['filament:theme:mode']`; ours is `sylament.theme`, the namespacing the sidebar controller gives `sylament.panels.sidebar.collapsedGroups`.
The difference is a name, and a visitor migrating from a Filament panel crosses it once, picking the theme again.

### Nothing writes the stored choice at load

Filament's layout writes `light` into the stored mode on a panel with dark mode off and `dark` on one that forces it, on every page load.
The key is one per origin, so that write carries one panel's setting into every other panel and every application page that reads it: a visit to a forced-dark panel would leave a light panel dark.
Here only a `sy:theme-changed` the partial hears writes the key, and a panel's own setting reaches its own pages from the server, the partial printing nothing for a disabled or forced panel.

### The theme event is Filament's, behind the `sy:` prefix, with an object detail

Filament's switcher dispatches a window `theme-changed` whose `detail` is the bare mode string, and `dark-mode.js` listens for it to store and apply the choice; here the event is `sy:theme-changed`, Filament's name behind the prefix every Sylament browser event takes, and its `detail` is `{ mode }`.
The object is the shape every Sylament event's `detail` has, and it can gain a key in a minor release, which a bare string cannot without breaking every listener (row J5).
The switcher dispatches it through Stimulus's `dispatch()` with `target: window` and the `sy` prefix, so the name follows neither the controller's identifier nor the file path.
Filament's `x-init` assigns the stored mode after registering its `$watch`, which fires on that first assignment, so its switcher announces the mode at load; ours dispatches only on a pick that changes the mode, so a listener never runs at load.

### The listener ignores a mode that is not light, dark or system

Filament's listener stores whatever `detail` the event carries, so a `theme-changed` with any other value lands in `localStorage` and resolves to light.
The partial's listener returns without storing or applying anything unless `detail.mode` is `light`, `dark` or `system`, and the switcher presses nothing for it either, because an application's typo would otherwise persist across every page of the origin.

### A page whose dark mode is forced or off ignores the theme event

Filament's `dark-mode.js` loads on every panel page, so a `theme-changed` dispatched on a panel that forces dark mode or turns it off still stores and applies the mode.
Here the listener lives in the partial, which prints nothing on such a page, so nothing hears the event there: the server's class stands and nothing is stored, the page's own setting winning over application code as it wins over the stored choice.
The partial's listeners are registered on `window`, so after a Turbo Drive visit from a page that printed the partial to a forced or disabled application page they still apply an application-dispatched command or a stray switcher's pick there, and while the tab's last applied mode is `system` the partial's `prefers-color-scheme` handler still toggles `dark` there on an OS change, with no event dispatched; a panel page forces a full reload through its `data-turbo-track` assets, so this concerns only an application's own pages under Turbo, and the partial carries no guard for it.
A switcher that connects there presses the mode the partial last applied, since the kept mode outlives the visit as the listeners do.

### Another tab's pick does not change how this tab follows the operating system

Filament's [`dark-mode.js`](../../../vendor/filament/filament/resources/js/dark-mode.js) reads `localStorage['filament:theme:mode']` again on each `prefers-color-scheme` change, so a pick made in another tab decides whether this tab follows the preference.
The partial's handler reads the tab's last applied mode and no storage: a tab showing `system` keeps following the preference after another tab stores `dark`, and a tab showing a picked `dark` keeps it after another tab stores `system`, until the script next runs.
The class on `<html>`, the handler and a connecting switcher's pressed button then describe one mode, in a browser refusing storage too.

### The buttons are pressed toggles in a group, with no tooltip

Filament's buttons are `role="menuitemradio"` items with `tabindex="-1"` and an `aria-checked` Alpine binds, inside a `role="group"`, and each carries an `x-tooltip` with its label.
Ours are plain buttons in the tab order inside the `role="group"`, each with its `aria-label` and an `aria-pressed` the controller keeps, because the switcher also renders outside a menu on an application's own page, where a `menuitemradio` without a `menu` is invalid ARIA and a `tabindex="-1"` button is unreachable by keyboard.
The port has no tooltip component, so the label is the accessible name only.
