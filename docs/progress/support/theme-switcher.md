---
description: 'Dark mode in the browser, for a panel and an application''s own page alike: the theme switcher, its `theme` Stimulus controller and stylesheet, and the first-paint script partial.'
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

`<twig:SylamentSupport:ThemeSwitcher>` is Filament's three-button theme switcher, the `sylament--support--theme` controller keeps the `dark` class on `<html>` in step with the choice, and the [`ThemeScript`](../../../packages/support/templates/partials/ThemeScript/index.html.twig) partial applies the stored choice before the first paint.
A panel renders all three from its own settings ([panel.md](../panels/panel.md#a-panels-dark-mode-settings-reach-html-the-first-paint-script-and-the-switcher)); an application's own page renders them from its base template:

```twig
{{ include('@SylamentSupport/partials/ThemeScript/index.html.twig', {defaultMode: 'system'}, withContext: false) }}
{{ sylament_styles() }}
…
<twig:SylamentSupport:ThemeSwitcher />
```

The include passes `withContext: false`, as the Document's does, so a base template's own `isEnabled`, `isForced` or `defaultMode` variable never reaches the partial in place of its default.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`ThemeSwitcher`](../../../packages/support/templates/components/ThemeSwitcher/index.html.twig), with its `defaultMode` prop | [`theme-switcher/`](../../../vendor/filament/filament/resources/views/components/theme-switcher/index.blade.php) | done | — | [semantics](#the-switchers-three-buttons-are-written-out-not-looped) · [semantics](#the-switchers-pressed-state-is-client-only-and-survives-only-outside-a-live-root) · [diverges](#the-switcher-lives-in-support-under-code-less-classes) · [diverges](#the-buttons-are-pressed-toggles-in-a-group-with-no-tooltip) |
| The switcher's texts, `layout.actions.theme_switcher.*` in the `sylament` domain | `filament-panels::layout.actions.theme_switcher.*` | done | — | [diverges](#the-switcher-lives-in-support-under-code-less-classes) |
| [`theme-switcher.css`](../../../packages/support/assets/src/styles/components/theme-switcher.css) | [`components/theme-switcher.css`](../../../vendor/filament/filament/resources/css/components/theme-switcher.css) | done | — | [diverges](#the-switcher-lives-in-support-under-code-less-classes) |
| [The `ThemeScript` partial](../../../packages/support/templates/partials/ThemeScript/index.html.twig), with its `defaultMode`, `isEnabled` and `isForced` context | [`base.blade.php`](../../../vendor/filament/filament/resources/views/components/layout/base.blade.php)'s dark-mode scripts | done | — | [semantics](#the-first-paint-is-one-script-and-it-agrees-with-the-controller) · [diverges](#nothing-writes-the-stored-choice-at-load) |
| [The `theme` controller](../../../packages/support/assets/src/controllers/theme_controller.ts) | [`dark-mode.js`](../../../vendor/filament/filament/resources/js/dark-mode.js) | done | — | [semantics](#the-theme-controller-owns-neither-the-dark-variant-nor-the-first-paint) · [diverges](#the-stored-choice-is-under-a-sylament-key) · [diverges](#a-pick-is-announced-as-a-changed-event-on-the-switcher) · [assets.md](../panels/assets.md#a-consuming-app-that-omits-a-controller-block-degrades-silently) |
| `$store.theme`, the resolved `light` or `dark` Alpine store tooltips read | [`dark-mode.js`](../../../vendor/filament/filament/resources/js/dark-mode.js) | skipped | — | [semantics](#the-theme-controller-owns-neither-the-dark-variant-nor-the-first-paint) |

## Contract

What an application writes and listens to; anything not listed is Internal ([stability.md](../../internals/stability.md#javascript-and-the-live-protocol)).

| Piece | Value |
| --- | --- |
| Identifier | `sylament--support--theme`, on the switcher's `role="group"` root (J1) |
| Value | `defaultMode` (String, default `system`): the mode the controller falls back to when no valid choice is stored, which the switcher fills from its `defaultMode` prop (J2) |
| Action | `select` on each button, reading the button's `data-theme` (`light`, `dark` or `system`); a button with any other value does nothing (J4) |
| Event | `sylament--support--theme:changed`, dispatched on the switcher root after a `select` that changes the mode, bubbling, with `detail: { mode }`, the mode picked; re-picking the current mode, connecting and an operating-system preference change dispatch nothing (J5) |

The `button` target is written only by the template (row J10), and the stored choice, `localStorage['sylament.theme']`, is Internal under row J12.

## Semantics

### The first paint is one script, and it agrees with the controller

The `ThemeScript` partial prints the one inline `<script>` the port writes, and it is there because nothing else can be: it stamps `dark` on `<html>` before the stylesheet is requested, which is the only placement that avoids a light flash on every dark page load, and a Stimulus controller connects far too late.
It carries a `nonce` from `csp_nonce('script')` inside `{% guard function csp_nonce %}`, so a page under a CSP bundle runs it and a page without one prints it plain.
Its context is `defaultMode` (a `ThemeMode` value, `system` when absent), `isEnabled` (`true` when absent) and `isForced` (`false` when absent), so an application's page passes only what it changes.
With `isEnabled` false or `isForced` true it prints nothing: a page without dark mode never gets `.dark`, and a forced page carries `class="dark"` from the server, which the panels Document writes through its `htmlAttributes`.
Otherwise the stored choice wins, then `defaultMode`, which the script reads from its own `data-default-mode` attribute, then `system` when `defaultMode` is no mode either, and `system` follows `prefers-color-scheme`.

The controller resolves the mode by the same rule, a stored `light`, `dark` or `system` winning and an absent key, unreadable storage or an unrecognised value falling to its `defaultMode` value, then to `system`, so the two never disagree about which button is pressed.
Both storage reads are `try`-guarded, so a browser refusing storage falls to the default rather than throwing before the stylesheet loads.
The partial is the only code that applies a stored choice at load, since the controller leaves `<html>`'s class alone on connect, so a page that renders the switcher includes the partial too: without it a visitor who stored `dark` gets a light page with the dark button pressed until they pick again.

### The theme controller owns neither the dark variant nor the first paint

The `theme` controller reads the stored choice under [a Sylament key](#the-stored-choice-is-under-a-sylament-key) and on connect only presses its button, `aria-pressed` and `sy-active`, leaving the `dark` class on `document.documentElement` as the server and the first-paint script set it, so a switcher on a page whose panel forces dark mode or turns it off changes nothing until the visitor picks.
A pick stores the mode, sets the `dark` class from it and presses its button, and while the choice is `system` an operating-system preference change sets the class again; that change is the one path by which a stray switcher on a forced or disabled panel moves the class without a pick, which [the layout contract](../panels/custom-pages.md#every-layout-takes-one-five-prop-contract) avoids by keeping the switcher off such a panel.
The `dark` variant is support's (`@variant dark (&:where(.dark, .dark *))`), and so is `:root.dark { color-scheme: dark }` in support's `base.css`, which is correct on any page.
The first paint is [the partial's](#the-first-paint-is-one-script-and-it-agrees-with-the-controller).
Filament keeps the resolved mode in an Alpine `$store.theme` that its tooltips read for their own theme; the port has no Alpine store, and the class on `<html>` is the one state.

### The switcher's three buttons are written out, not looped

The switcher is a `role="group"` of three buttons, light, dark and system, each carrying its `data-theme` value, an `aria-pressed` the controller keeps in sync, and its own overridable icon alias, `SupportIconAlias::THEME_SWITCHER_LIGHT_BUTTON`, `_DARK_BUTTON` and `_SYSTEM_BUTTON`.
The buttons are written out rather than looped, because a computed `constant('…THEME_SWITCHER_' ~ theme|upper ~ '_BUTTON')` would be invisible to Twig-CS-Fixer's `ValidConstantFunctionRule`, the one check in the toolchain that validates a hardcoded FQCN string, and Filament unrolls the same three too.
Each button also fires `sylament--support--dropdown#close` beside the theme action, so picking a theme dismisses the menu it sits in, Filament's `(theme = …) && close()` in one attribute.
Rendered outside a dropdown the extra action is inert, Stimulus ignoring an action whose controller is on no ancestor.

### The switcher's pressed state is client-only, and survives only outside a live root

`ThemeSwitcher` renders all three buttons with `aria-pressed="false"` and no `sy-active`; the controller stamps the real state on `connect()` and on every pick.
The server never learns the choice, a `localStorage` value the partial and the controller both read, so the markup Twig produces is deliberately wrong until JS runs, which is fine on a page load and would not be fine inside a re-rendering fragment: ux-live-component morphs a component's subtree from freshly rendered HTML, so a switcher inside a live root would have its `aria-pressed` and `sy-active` reset on every round trip while the theme on `<html>` stayed put.
Panel pages are safe by construction: [the shell is not live](../panels/layout-templates.md#the-shell-is-not-live), and the Document puts the page's live component inside `Layout`'s content block, so the topbar and its switcher sit outside every live root.
The arrangement that would break it is the mirror image, `Layout` inside a live component, which is what the demo's `PanelShellCard` does to show the shell; it works there because the card does not re-render.

## Divergences

### The switcher lives in support, under code-less classes

Filament's switcher is a panels view; here it is support's, because an application's own page renders it too, and a lower package cannot render a higher package's tag.
Its texts follow it into the `sylament` domain under Filament's key path, `layout.actions.theme_switcher.label` and `.light.label`, `.dark.label` and `.system.label`, as a key reached from a lower package is re-homed ([catalogues.md](../../../.claude/rules/catalogues.md)).
Its icon aliases are `SupportIconAlias`'s, and `PanelsIconAlias` keeps Filament's three constant names with the same values, `theme-switcher.light-button` and its two siblings, so an override registered under either constant swaps the same icon.
As a support component its hooks carry no package code: `sy-theme-switcher` and `sy-theme-switcher-btn`, Filament's `fi-theme-switcher` and `fi-theme-switcher-btn`.
The panels tag `SylamentPanels:ThemeSwitcher`, its `sy-pa-theme-switcher` classes and its `sylament--panels--theme` identifier are removed rather than aliased, since nothing is tagged yet.

### The stored choice is under a Sylament key

Filament persists the choice as `localStorage['filament:theme:mode']`; ours is `sylament.theme`, the namespacing the sidebar controller gives `sylament.panels.sidebar.collapsedGroups`.
The difference is a name, and a visitor migrating from a Filament panel crosses it once, picking the theme again.

### Nothing writes the stored choice at load

Filament's layout writes `light` into the stored mode on a panel with dark mode off and `dark` on one that forces it, on every page load.
The key is one per origin, so that write carries one panel's setting into every other panel and every application page that reads it: a visit to a forced-dark panel would leave a light panel dark.
Here only a pick writes the key, and a panel's own setting reaches its own pages from the server, the partial printing nothing for a disabled or forced panel.

### A pick is announced as a `changed` event on the switcher

Filament's switcher dispatches a window `theme-changed` event whose `detail` is the mode, and `dark-mode.js` listens for it to store and apply the choice.
The controller stores and applies the choice itself, then dispatches `sylament--support--theme:changed` through Stimulus's `dispatch()`, with `detail: { mode }`, the house shape the sortable controller's `:end` follows, so an application listens on `document` for the namespaced name.
As Filament's `$watch` fires only when the mode changes, re-picking the current mode stores and applies it again and dispatches nothing.

### The buttons are pressed toggles in a group, with no tooltip

Filament's buttons are `role="menuitemradio"` items with `tabindex="-1"` and an `aria-checked` Alpine binds, inside a `role="group"`, and each carries an `x-tooltip` with its label.
Ours are plain buttons in the tab order inside the `role="group"`, each with its `aria-label` and an `aria-pressed` the controller keeps, because the switcher also renders outside a menu on an application's own page, where a `menuitemradio` without a `menu` is invalid ARIA and a `tabindex="-1"` button is unreachable by keyboard.
The port has no tooltip component, so the label is the accessible name only.
