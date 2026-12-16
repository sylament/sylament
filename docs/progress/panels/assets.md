---
description: 'The @sylament/panels asset workspace: the sidebar Stimulus controller and the sy-pa-* shell stylesheets compiled into support.'
ports:
  - vendor/filament/filament/resources/js/stores/sidebar.js
  - vendor/filament/filament/resources/js/scroll-sidebar.js
  - vendor/filament/filament/resources/js/error-notifications.js
  - vendor/filament/filament/resources/js/echo.js
  - vendor/filament/filament/resources/js/reset-restored-resource-create-record-pages.js
  - vendor/filament/filament/resources/css/base.css
  - vendor/filament/filament/resources/css/utilities.css
  - vendor/filament/filament/resources/css/components/layout.css
  - vendor/filament/filament/resources/css/components/logo.css
  - vendor/filament/filament/resources/css/components/sidebar.css
  - vendor/filament/filament/resources/css/components/topbar.css
  - vendor/filament/filament/resources/css/components/user-menu.css
  - vendor/filament/filament/resources/css/components/header.css
  - vendor/filament/filament/resources/css/components/page.css
  - vendor/filament/filament/resources/css/components/tenant-menu.css
owns:
  - packages/panels/assets/src/
---
# Assets (panels)

`packages/panels/assets` is the `@sylament/panels` pnpm workspace, JS-only in the same shape as `@sylament/notifications`: its Stimulus controllers build to its own `dist`, mapped into AssetMapper as `@sylament/panels`, while `src/styles/index.css` is imported by support's stylesheet and compiles into support's single built CSS.
The `global-search` and `unsaved-changes` controllers are [global-search.md](global-search.md)'s and [unsaved-changes-alert.md](unsaved-changes-alert.md)'s, the `spa` controller is [spa-mode.md](spa-mode.md)'s, and `sub-navigation.css` and `relation-manager.css` are [has-sub-navigation.md](has-sub-navigation.md)'s and [relation-manager.md](relation-manager.md)'s.
The theme controller and `theme-switcher.css`, Filament's `dark-mode.js` and switcher stylesheet, are support's, beside the switcher an application's own page renders too ([theme-switcher.md](../support/theme-switcher.md)).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`sidebar` controller](../../../packages/panels/assets/src/controllers/sidebar_controller.ts) — the mobile drawer, the group collapse and its persistence | [`stores/sidebar.js`](../../../vendor/filament/filament/resources/js/stores/sidebar.js) | done | — | [semantics](#the-sidebar-controller-restores-only-groups-that-have-a-control-to-reopen-them) · [semantics](#a-consuming-app-that-omits-a-controller-block-degrades-silently) |
| [The stored groups and the rail's titles re-applied](../../../packages/panels/assets/src/controllers/sidebar_controller.ts) after every refresh of the live sidebar | `sidebar/group.blade.php`'s `x-bind:class` and `x-bind:aria-expanded`, which Alpine re-evaluates from `$store.sidebar` after Livewire's morph | done | — | [semantics](#the-sidebar-controller-re-applies-what-it-writes-after-every-morph-of-the-live-sidebar) |
| [The desktop collapse](../../../packages/panels/assets/src/controllers/sidebar_controller.ts): `expand()`, `collapse()`, the stored desktop state and the rail's item titles | [`stores/sidebar.js`](../../../vendor/filament/filament/resources/js/stores/sidebar.js) and `components/sidebar.js`'s tooltip | done | — | [semantics](#the-sidebar-controller-stores-the-desktop-state-apart-from-the-drawer) · [layout-templates.md](layout-templates.md#the-collapse-and-expand-buttons-are-a-pair-with-static-aria-expanded-and-focus-moves-to-the-counterpart) |
| [The drawer's closing](../../../packages/panels/assets/src/controllers/sidebar_controller.ts) on an item click, an unconsumed Escape and `turbo:before-cache` | `sidebar/item.blade.php`'s `isMobile && close()` and the store's `livewire:navigating` close | done | — | [layout-templates.md](layout-templates.md#the-drawer-closes-on-an-item-on-an-unconsumed-escape-and-before-turbo-caches-the-page) |
| Restoring the sidebar scroll position | [`scroll-sidebar.js`](../../../vendor/filament/filament/resources/js/scroll-sidebar.js) | todo | — | — |
| Scrolling a validation error below the fold into view | [`error-notifications.js`](../../../vendor/filament/filament/resources/js/error-notifications.js) | todo | — | — |
| The broadcast client | [`echo.js`](../../../vendor/filament/filament/resources/js/echo.js) | blocked | the broadcast delivery arm | [notification.md](../notifications/notification.md#the-broadcast-and-database-delivery-arms-are-deferred-whole) |
| The restored create-page reset | [`reset-restored-resource-create-record-pages.js`](../../../vendor/filament/filament/resources/js/reset-restored-resource-create-record-pages.js) | skipped | — | [diverges](#the-restored-create-page-reset-has-nothing-to-reset) |
| [`layout.css`](../../../packages/panels/assets/src/styles/components/layout.css) — the panel document's font and its `font-sans` override, and the shell root | [`components/layout.css`](../../../vendor/filament/filament/resources/css/components/layout.css) | done | — | [semantics](#the-panels-font-is-inter-and-it-is-scoped-to-the-panels-document) |
| A panel's custom theme, compiled from support's source entry or loaded at runtime through the panel's entry | Filament's [`theme.css`](../../../vendor/filament/filament/resources/css/theme.css) | done | — | [support-bundle.md](../support/support-bundle.md#the-source-entry-is-the-precompiled-sheets-entry-and-compiles-from-a-panels-install) · [semantics](#a-custom-theme-is-its-own-compiled-sheet-that-replaces-sylaments) · [semantics](#a-runtime-theme-is-plain-layered-css-a-panels-entry-loads) · [semantics](#a-plugins-tailwind-sources-compile-into-the-applications-custom-theme) · [semantics](#an-application-loads-a-plugins-sheet-through-an-entry-of-its-own) |
| The skip link (`.sy-pa-skip-link` in `layout.css`) | [`utilities.css`](../../../vendor/filament/filament/resources/css/utilities.css) | done | — | — |
| [`sidebar.css`](../../../packages/panels/assets/src/styles/components/sidebar.css) | [`components/sidebar.css`](../../../vendor/filament/filament/resources/css/components/sidebar.css) | done | — | [semantics](#opening-the-drawer-dims-the-topbar-too) · [semantics](#the-active-sidebar-item-paints-a-fixed-primary-shade-as-filaments-does) |
| [`page.css`](../../../packages/panels/assets/src/styles/components/page.css) | [`components/page.css`](../../../vendor/filament/filament/resources/css/components/page.css) | done | — | [diverges](#the-pages-main-container-is-a-flex-column-where-v5-gates-that-on-a-full-height-page) |
| [`logo.css`](../../../packages/panels/assets/src/styles/components/logo.css), [`topbar.css`](../../../packages/panels/assets/src/styles/components/topbar.css), [`user-menu.css`](../../../packages/panels/assets/src/styles/components/user-menu.css), [`header.css`](../../../packages/panels/assets/src/styles/components/header.css) | the four same-named [`components/`](../../../vendor/filament/filament/resources/css/components) stylesheets | done | — | [header alignment](custom-pages.md#the-alignment-class-rides-the-inner-row-and-the-container-is-what-the-breadcrumb-offset-hangs-off) |
| `:root.dark { color-scheme: dark }`, in support's `base.css` | [`base.css`](../../../vendor/filament/filament/resources/css/base.css) | done | — | [theme-switcher.md](../support/theme-switcher.md#the-theme-controller-owns-neither-the-dark-variant-nor-the-first-paint) |
| The validation-error scroll margin under the topbar (`[data-field-wrapper] { scroll-margin-top }`) | [`base.css`](../../../vendor/filament/filament/resources/css/base.css) | todo | — | — |
| The tenant menu | [`components/tenant-menu.css`](../../../vendor/filament/filament/resources/css/components/tenant-menu.css) | blocked | tenancy | — |

## Semantics

### A consuming app that omits a controller block degrades silently

Every panels controller is declared `fetch: eager` in `package.json`, so the shell's controllers connect with the page rather than after lazy loading catches up, and `sidebar` re-applies the stored state on every Turbo visit; the first paint is [the sidebar's head script](layout-templates.md#the-sidebars-stored-state-is-applied-by-a-head-script-before-the-first-paint)'s.
A consuming app that leaves a block out of its `assets/controllers.json` gets no error in the page or the log, and [`sylament:check`](../support/check-command.md#a-controller-a-package-declares-and-controllersjson-lacks-renders-without-behavior) names it ([how a controller reaches an application](../../internals/assets.md#how-does-a-controller-reach-a-consuming-application)): without `sidebar` the drawer never opens and collapsed groups never restore, without support's `theme` the switcher does nothing, and without `global-search` the field renders and searches (`data-model` is what queries the server) but has no ⌘K binding, no Escape, no click-away and no arrow-key walk through the results.
The `unsaved-changes` block's omission is [its own entry](unsaved-changes-alert.md#an-app-that-omits-the-controller-block-loses-the-guard-silently).

### The sidebar controller restores only groups that have a control to reopen them

The controller owns the drawer pair (`toggle`, `close`, `closeOnEscape`), the desktop pair (`expand`, `collapse`), the per-group collapse toggle, and persistence under the localStorage key `sylament.panels.sidebar.collapsedGroups`, a JSON array of group labels read from `data-group-label`.
Every storage read and write is guarded, and an absent key, unavailable storage or an unparseable value all collapse to the same "no usable state" signal, in which case the server-rendered classes stand and the key is seeded from them, so a user who has never touched a group gets the markup's defaults instead of everything force-expanded.
The controller keeps `aria-expanded` in sync with the class it toggles, because the markup is static and nothing else updates it.
The whole restore and persist pass walks only groups holding a `.sy-pa-sidebar-group-btn[aria-expanded]`, so a non-collapsible group (same label class, no disclosure attributes; see [Layout templates](layout-templates.md)) is skipped everywhere: a stale localStorage entry can never collapse a group that has no control to reopen it.
`collapsed()` therefore decides only until the key exists, and the key carries no panel id, so panels on one origin share a group's state by label, as Filament's `filament:sidebar:collapsed_groups` does.

### The sidebar controller stores the desktop state apart from the drawer

`collapse()` and `expand()` store `sylament.panels.sidebar.desktopOpen` as a JSON boolean, toggle `sy-pa-sidebar-collapsed` on `<html>` and focus the first rendered counterpart button; the drawer's `sy-pa-sidebar-open` on the shell root is never stored, so a stored collapsed state never reaches a narrow screen, where Filament's one store needs `isMobile` and a remembered desktop value to keep them apart.
`connect()` re-applies the stored state on every Turbo visit, after the [head script](layout-templates.md#the-sidebars-stored-state-is-applied-by-a-head-script-before-the-first-paint) applied it on a full load, and clears it on a shell whose root carries neither collapsible class.
While the rail is collapsed it writes each item's label into the item's `title`, and every write it makes, titles, group classes and `aria-expanded`, happens only when the value differs, so an observer of the sidebar sees no change from a pass that changed nothing.
The key carries no panel id, as Filament's keys carry none, so panels on one origin share it.

### The sidebar controller re-applies what it writes after every morph of the live sidebar

The controller sits on the shell root, above the [live sidebar](layout-templates.md#the-topbar-and-the-sidebar-are-live-on-a-page-of-the-panel-serving-them), and connects before it, so UX's mutation tracker never records the groups it collapses from storage or the titles it writes on the rail, and a refresh would morph the server's markup over them.
A `MutationObserver` on the sidebar target re-applies the stored groups and the rail's titles after every change inside it, and each write happens only when its value differs, so the observer never feeds itself and an idle page sees no mutation.
A group the user toggled after the page loaded survives a refresh through UX's tracker as well, and both agree, since the toggle stores what it shows.

### Opening the drawer dims the topbar too

The overlay is `z-30`, Filament's own value, and it comes after the topbar in the DOM, so it paints over it and the hamburger underneath stops being clickable, as in Filament.
That is what makes the close-on-click and close-on-Escape arms the only ways out.

### The panel's font is Inter, and it is scoped to the panel's document

`.sy-pa-document`, the class the Document prints on a panel page's `<body>`, where Filament's `fi-body` sits, sets `font-(family-name:--sy-font)`, where `--sy-font` is a support-level token defaulting to `'Inter Variable', ui-sans-serif, system-ui, sans-serif`, so the face reaches every element of the page through inheritance, the notifications outlet the Document renders beside the layout included ([routing.md](routing.md#the-notifications-outlet-is-the-documents-and-the-actions-outlet-is-not)); the scoped preflight drops `font-*` from its `html` rule for that reason ([styling.md](../../internals/styling.md#why-is-preflight-scoped-to-sylament-markup)), and nothing outside a panel is touched.
The same rule sets `--_sy-font-sans` to `var(--sy-font)` on that element: `font-sans` compiles to `var(--_sy-font-sans)`, Tailwind's sans stack on `:root` ([support-bundle.md](../support/support-bundle.md#the-stylesheet-reads-tailwinds-scales-through-sylaments-tokens)), so without the scoped override a component asking for the sans family inside a panel would opt out of the panel's face and back onto the system stack.
Filament closes the same gap by folding the panel font into `--font-sans` in its theme; ours is that fold, scoped to the panel's document instead of every page the stylesheet reaches.
The drawer's width, `--sy-sidebar-width` (`18rem`, which the Document sets from [`sidebarWidth()`](panel.md#the-document-prints-the-panels-favicon-fonts-and-sidebar-width-in-its-head)), the rail's, `--sy-sidebar-collapsed-width` (`4.5rem`, from `collapsedSidebarWidth()`), and the topbar's height, `--sy-topbar-height` (`4rem`, Filament's `--topbar-height`), are tokens on `:root`, which the topbar, the sidebar's sticky offset and height, and the simple layout's header read, so a value set on `:root` or on `.sy-pa-body` reaches the whole shell.

### A custom theme is its own compiled sheet that replaces Sylament's

A custom theme is a Tailwind source of the application's own, which [`make:sylament-theme admin`](makers.md#the-theme-source-sits-outside-assetmappers-paths-unless-tailwind-bundle-compiles-it) writes as `tailwind/admin-theme.css`, outside AssetMapper's paths, or as `assets/styles/admin-theme.css` when symfonycasts/tailwind-bundle compiles it, holding an import of support's [source entry](../support/support-bundle.md#the-source-entry-is-the-precompiled-sheets-entry-and-compiles-from-a-panels-install), `@import '../vendor/sylament/support/assets/src/styles/index.css';`, then its `@theme` overrides (`@theme inline` keeps every overridden value off `:root`), its `@source` lines and its rules.
A token it sets, `--sy-sidebar-width` among them, goes unlayered or in `@layer components`, never in `@layer theme`: the Document prints the panel's own `:root` tokens in `@layer theme` after the theme, so a theme's `@layer theme` value loses to them.
The application compiles it with its own Tailwind, any CLI from 4.1 on, into `assets/styles/admin-theme.css` (`tailwindcss --input tailwind/admin-theme.css --output assets/styles/admin-theme.css --minify`), and names the compiled file to `Panel::theme('styles/admin-theme.css')` or, on its own pages, to `sylament_styles(theme: 'styles/admin-theme.css')`; either links it in place of Sylament's precompiled sheet ([panel.md](panel.md#a-panels-theme-replaces-sylaments-sheet)).
A theme reaches a panel in one of two ways: this compiled sheet named through `theme`, or [a runtime theme](#a-runtime-theme-is-plain-layered-css-a-panels-entry-loads) loaded after Sylament's sheet through the panel's entry or through `Panel::assets()`.
A third route is refused: importing Sylament's source into the application's own Tailwind entry, beside its `@import "tailwindcss"`, brings back at build time every collision the precompiled sheet avoids, the application's scale rescaling Sylament's components, its grays replacing Sylament's, Sylament's class-based `dark:` taking over the application's, and Tailwind's global preflight on top of Sylament's scoped one.
An application that wants its own utilities to follow Sylament's palettes and dark mode imports support's [`tailwind-bridge.css`](../support/support-bundle.md#the-token-bridge-maps-colors-and-the-dark-variant-only) into its own entry instead.
The theme carries no `@font-face`: `sylament_styles()` links `@sylament/support/styles/fonts.css` beside it, because the Tailwind CLI leaves the faces' relative `url()`s as written and they would not resolve from the application's directory.
symfonycasts/tailwind-bundle builds a theme with three traps: at its 1.0.0 release `tailwind:build` compiles only the first file of `input_css` unless the file is passed on the command line (its 1.x branch builds every listed file), `--watch` watches one file there too, and outputs are named by basename, so each theme lives under a distinct name (`admin-theme.css`, never two `theme.css`), is listed in `input_css`, and is passed to `tailwind:build`.

### A runtime theme is plain layered CSS a panel's entry loads

A runtime theme needs no build: tokens on `:root` (`--sy-spacing`, `--sy-radius-md`, `--sy-sidebar-width`, the `--sy-` set [stability.md](../../internals/stability.md#tokens-and-knobs) lists) and rules on `sy-` hooks, all inside `@layer components`, in a CSS file the panel's own entry imports, `importmap(['sylament', 'compact'])` with an `assets/compact.js` holding `import './styles/compact-theme.css';`.
`importmap()` prints that sheet after the ones `sylament_styles()` prints, so its layered rules beat Sylament's at equal specificity, its `:root` tokens beat both Sylament's defaults and the Document's `@layer theme` values, and an application's unlayered CSS still beats it.
It never goes through `Panel::theme()`, which replaces Sylament's sheet instead of overriding it.
Palettes stay configuration (`colors()` on the panel or `sylament.colors`), because the contrast policies pick shades from the palette `ColorManager` holds, which a CSS palette never reaches ([color-policies.md](../support/color-policies.md)).
This is the shape a theme bundle packages, which delivers its sheet through `Panel::assets()` instead of an entry ([plugins.md](plugins.md#a-theme-is-a-plugin)).

### A plugin's Tailwind sources compile into the application's custom theme

A plugin that styles with Tailwind ships its raw CSS and its templates and no compiled sheet for this route, as Filament's plugin docs ask of a plugin that uses Tailwind.
The application adds two lines to [its custom theme](#a-custom-theme-is-its-own-compiled-sheet-that-replaces-sylaments), after the source entry's import: `@import '../../vendor/acme/theme/assets/src/theme.css';` and `@source '../../vendor/acme/theme/templates';`, unless the plugin's CSS carries its own `@source`, relative to itself.
It then names the compiled file in `Panel::theme()`, and the plugin's rules compile with Sylament's tokens: an `@apply bg-primary-600 dark:bg-gray-900` reads `var(--sy-primary-600)` under the class-based dark variant, and its templates' utilities generate.
Four mistakes pass silently:
- a plugin imported before the source entry loses every override of equal specificity to the Sylament rule that follows it;
- without the `@source`, the utilities its templates name are absent;
- a plugin's own `@import "tailwindcss"` adds Tailwind's global preflight and 39 unprefixed `:root` variables to the theme, and un-inlines Sylament's values, so a plugin never writes it;
- a plain `@theme` in the plugin puts its variables on `:root`, where `@theme inline` keeps them off.

A plugin that offers both this route and a compiled sheet through `assets()` says in its README which one the application uses, so the sheet does not load twice.

### An application loads a plugin's sheet through an entry of its own

The application may load a plugin's compiled sheet through a panel entry of its own instead of the plugin's `assets()`: an `assets/<name>.js` holding `import '../vendor/acme/theme/assets/dist/theme.css';`, declared an entrypoint in `importmap.php`, and `->importmap(['sylament', '<name>'])` on the panel ([panel.md](panel.md#a-panel-page-loads-the-panels-own-entries-never-the-applications-app)).
The sheet then prints after every sheet `sylament_styles()` prints, at the application's own position, untracked for Turbo.
An import by logical path (`import '@acme/theme/theme.css';`) needs an `importmap.php` entry of `type: css`, which the plugin's `package.json` can make Flex write (`symfony.importmap`); without it AssetMapper drops the import with only a warning under its default `missing_import_mode`, and with it every page breaks once the bundle is removed, because `importmap()` resolves every entry on every render, so the relative path is the route to take.
A plugin's author offers `assets()` as the default and leaves this route to the application.

### The active sidebar item paints a fixed `primary` shade, as Filament's does

`sidebar.css` writes `text-primary-700 dark:text-primary-400` on the active item's icon and label, and only the `bg-gray-100 dark:bg-white/5` highlight on the button, which are Filament's own values (the `.fi-active` rules of [`sidebar.css`](../../../vendor/filament/filament/resources/css/components/sidebar.css)).
The sidebar has no per-instance color API — neither `NavigationItem` nor `NavigationGroup` composes `HasColor` — so no [contrast policy](../support/color-policies.md) picks a shade there, and `primary` resolves through the `--sy-primary-*` runtime tokens.
A panel's [`colors()`](panel.md#a-panels-colors-and-icons-layer-over-the-app-wide-ones-for-its-own-requests) or `sylament.colors` therefore moves the item's color, while the shade stays 700 and 400 whatever the palette, exactly as in Filament.

## Divergences

### The page's main container is a flex column where v5 gates that on a full-height page

`page.css` gives `.sy-pa-page-main` an unconditional `flex flex-col`.
Filament gives `.fi-page-main` **no base rule at all**: it becomes a flex column only under `.fi-page-has-sub-navigation`, and gains `h-full` only under `.fi-height-full` ([`page.css`](../../../vendor/filament/filament/resources/css/components/page.css)).
The consequence is one declaration further in, and it is the reason to record this rather than treat it as a formatting difference: `.fi-page-content` carries `flex-1`, which is **inert** in vendor's default page because its parent is not a flex container — where ours is live, so a short page's content container grows to fill the wrapper instead of hugging its rows.
Nothing visible differs on the shipped pages, because each fills its content anyway.

It is a deliberate simplification, not a mistake: gating a rule on a class nothing emits would be dead CSS.
**Half of that gate is live.**
[Sub-navigation](has-sub-navigation.md) ships, so `sy-pa-page-has-sub-navigation` is emitted and carries the two rules the band needs — `gap-8`, and `md:flex-row md:items-start` under the start/end modifiers — and the band behaves identically to vendor's on both edges.
What stays unconditional here is the base `flex flex-col`, which vendor gates on the same class; that half, and the `fullHeight` half beside it, revisit **at the `fullHeight` port**, where vendor's own `h-full` cascade lands on the same three elements and the difference between "always a column" and "a column when asked" starts to matter.

### The restored create-page reset has nothing to reset

Filament's script resets `isCreating` on a create page that Livewire's SPA history cache restores, because a restored `true` would block a second submit; outside SPA mode Livewire's `no-store` header keeps the page out of the back/forward cache, so the case cannot arise.
A [`spa()`](spa-mode.md) panel restores a page from Turbo's cache, and the port's [`CreateRecord`](create-record.md) carries no `isCreating` prop, so the script has no state to correct.
