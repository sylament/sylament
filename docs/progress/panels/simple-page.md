---
description: 'SimplePage, the panel page rendered as a centered card with no sidebar, and the width vocabulary: the Width enum, the sy-width ladder and the panel knobs.'
ports:
  - vendor/filament/filament/src/Pages/SimplePage.php
  - vendor/filament/filament/src/Pages/Concerns/HasTopbar.php
  - vendor/filament/filament/src/Panel/Concerns/HasMaxContentWidth.php
  - vendor/filament/support/src/Enums/Width.php
  - vendor/filament/filament/resources/views/components/layout/simple.blade.php
  - vendor/filament/filament/resources/views/components/header/simple.blade.php
  - vendor/filament/filament/resources/views/components/page/simple.blade.php
  - vendor/filament/filament/src/Livewire/SimpleUserMenu.php
  - vendor/filament/filament/resources/views/livewire/simple-user-menu.blade.php
owns:
  - packages/panels/src/Pages/Concerns/HasTopbar.php
  - packages/panels/src/Pages/SimplePage.php
  - packages/panels/src/Twig/Components/SimpleUserMenu.php
  - packages/panels/src/Panel/Concerns/HasMaxContentWidth.php
  - packages/panels/templates/components/SimpleHeader/
  - packages/panels/templates/components/SimpleLayout/
  - packages/panels/templates/components/SimpleUserMenu/
  - packages/panels/templates/partials/SimplePage/
  - packages/support/src/Enums/Width.php
---
# SimplePage and the width vocabulary (panels)

[`SimplePage`](../../../packages/panels/src/Pages/SimplePage.php) renders as a centered card on an empty ground: no sidebar, no navigation, an optional top strip holding the user menu, and a header of logo, heading and subheading above whatever the page's `content()` returns.
It picks that shell through the [`getLayout()` seam](custom-pages.md#every-layout-takes-one-five-prop-contract).

This file is also the home of the width vocabulary: support's [`Width`](../../../packages/support/src/Enums/Width.php) enum, the `sy-width-<token>` ladder both `<main>` elements read, the page-level `$maxContentWidth`, and the two panel knobs [`maxContentWidth()`](../../../packages/panels/src/Panel/Concerns/HasMaxContentWidth.php) and `simplePageMaxContentWidth()`.

A simple page sets its width through `$maxContentWidth` and `getMaxContentWidth()`, as every page does.
Filament's page-tier `HasMaxWidth` trait (`$maxWidth`, `getMaxWidth()`) is `@deprecated` for them and is not ported, so `SimplePage::getLayoutData()` reads `getMaxContentWidth()` alone, where Filament's still prefers `getMaxWidth()` when a page sets it.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`SimplePage extends Page`](../../../packages/panels/src/Pages/SimplePage.php) | `SimplePage extends BasePage` | done | — | [diverges](#simplepage-extends-page-so-it-is-routable-and-hides-itself-from-navigation) |
| [`SimplePage::LAYOUT`](../../../packages/panels/src/Pages/SimplePage.php) + `$layout` | `protected static string $layout = 'filament-panels::components.layout.simple'` | done | — | [custom-pages.md](custom-pages.md#every-layout-takes-one-five-prop-contract) |
| [`$template`](../../../packages/panels/templates/partials/SimplePage/index.html.twig) | `protected string $view = 'filament-panels::pages.simple'` | done | — | [semantics](#the-simple-page-partial-copies-the-guard-preamble-rather-than-extending-the-base) |
| [`hasLogo()`](../../../packages/panels/src/Pages/SimplePage.php) | the same | done | — | — |
| [`getLayoutData()`](../../../packages/panels/src/Pages/SimplePage.php) | the same | done | — | [diverges](#getlayoutdata-answers-two-keys-where-filaments-answers-three) |
| [`$shouldRegisterNavigation = false`](../../../packages/panels/src/Pages/SimplePage.php) | no counterpart — Filament's `SimplePage` is unroutable | done | — | [diverges](#simplepage-extends-page-so-it-is-routable-and-hides-itself-from-navigation) |
| [`Pages\Concerns\HasTopbar`](../../../packages/panels/src/Pages/Concerns/HasTopbar.php) — `$hasTopbar` + `hasTopbar()` | [`Pages/Concerns/HasTopbar.php`](../../../vendor/filament/filament/src/Pages/Concerns/HasTopbar.php) | done | — | [semantics](#a-simple-pages-hastopbar-is-the-simple-layouts-and-the-panels-topbar-the-shells) |
| [`SimpleLayout`](../../../packages/panels/templates/components/SimpleLayout/index.html.twig) | [`layout/simple.blade.php`](../../../vendor/filament/filament/resources/views/components/layout/simple.blade.php) | done | — | [diverges](#the-simple-layouts-strip-holds-a-signed-in-users-live-menu-and-a-guests-ordinary-one) |
| [`SimpleHeader`](../../../packages/panels/templates/components/SimpleHeader/index.html.twig) | [`header/simple.blade.php`](../../../vendor/filament/filament/resources/views/components/header/simple.blade.php) | done | — | [semantics](#the-simple-headers-logo-is-no-link-as-filaments) |
| The simple page's render-hook positions (`panels::simple-page.start`, `.end`) | `page/simple.blade.php`'s `FilamentView::renderHook()` calls | done | — | [semantics](#the-simple-page-renders-filaments-positions-at-its-roots-edges) |
| The simple layout's render-hook positions (`panels::simple-layout.start`, `panels::footer`, `panels::simple-layout.end`) | `layout/simple.blade.php`'s `FilamentView::renderHook()` calls | done | — | [semantics](#the-simple-layout-renders-filaments-positions-around-its-strip-and-main) |
| [`Support\Enums\Width`](../../../packages/support/src/Enums/Width.php) | [`support/Enums/Width.php`](../../../vendor/filament/support/src/Enums/Width.php) | done | — | — |
| [`Page::$maxContentWidth`](../../../packages/panels/src/Pages/Page.php) + `getMaxContentWidth()` | [`BasePage`](../../../vendor/filament/filament/src/Pages/BasePage.php)'s pair | done | — | [semantics](#the-width-resolution-is-one-ladder-in-the-controller) · [diverges](#the-width-default-keys-on-the-layout-name) |
| [`Panel\Concerns\HasMaxContentWidth`](../../../packages/panels/src/Panel/Concerns/HasMaxContentWidth.php) — `maxContentWidth()` / `simplePageMaxContentWidth()` and their getters | [`Panel/Concerns/HasMaxContentWidth.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasMaxContentWidth.php) | done | — | [semantics](#the-width-resolution-is-one-ladder-in-the-controller) |
| The `sy-width-<token>` ladder in [`layout.css`](../../../packages/panels/assets/src/styles/components/layout.css) | the `fi-width-*` rules in Filament's `layout/index.blade.php` | done | — | [semantics](#the-ladder-shares-one-class-vocabulary-with-schemas-and-cannot-collide) |
| A raw string emitted verbatim as the consumer's own class | the same escape hatch | done | — | [semantics](#the-width-resolution-is-one-ladder-in-the-controller) |
| [`SimpleUserMenu`](../../../packages/panels/src/Twig/Components/SimpleUserMenu.php) and [its template](../../../packages/panels/templates/components/SimpleUserMenu/index.html.twig), the one live user menu, in the strip, the topbar and the sidebar's footer | [`Livewire/SimpleUserMenu.php`](../../../vendor/filament/filament/src/Livewire/SimpleUserMenu.php), [`livewire/simple-user-menu.blade.php`](../../../vendor/filament/filament/resources/views/livewire/simple-user-menu.blade.php) | done | — | [diverges](#the-simple-layouts-strip-holds-a-signed-in-users-live-menu-and-a-guests-ordinary-one) · [layout-templates.md](layout-templates.md#a-menu-action-runs-on-the-menus-own-live-root-under-its-panels-home-path-and-only-for-a-signed-in-user) |
| The strip's database-notifications trigger | the `@livewire('database-notifications')` arm | blocked | database notifications | [diverges](#the-simple-layouts-strip-holds-a-signed-in-users-live-menu-and-a-guests-ordinary-one) |
| The `auth()->check()` gates on the strip | the same two | done | — | [diverges](#the-simple-layouts-strip-holds-a-signed-in-users-live-menu-and-a-guests-ordinary-one) |
| The login page's render-hook positions (`AUTH_LOGIN_FORM_BEFORE`, `AUTH_LOGIN_FORM_AFTER`) | the `RenderHook` pair in the login page's `content()` | done | — | [authentication.md](authentication.md#surface) |
| The other auth pages' render-hook positions (`AUTH_REGISTER_FORM_*`, `AUTH_PASSWORD_RESET_REQUEST_FORM_*`, `AUTH_PASSWORD_RESET_RESET_FORM_*`) | the `RenderHook` pairs in the auth pages' `content()` | blocked | panel authentication | [layout-templates.md](layout-templates.md#panelsrenderhook-carries-a-constant-only-for-a-position-a-template-renders) |
| _rest not audited yet_ | — | — | — | — |

## Blocks

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `simple_page_header` | [`partials/SimplePage/index.html.twig`](../../../packages/panels/templates/partials/SimplePage/index.html.twig) | the page header | the `SimpleHeader` call inside `{% if heading is sy_filled or hasLogo or subheading is sy_filled %}` | no |
| `simple_page_content` | [`partials/SimplePage/index.html.twig`](../../../packages/panels/templates/partials/SimplePage/index.html.twig) | the page body | `sy_render_schema('content')` inside `.sy-pa-simple-page-content` | no |
| `simple_header_logo` | [`SimpleHeader`](../../../packages/panels/templates/components/SimpleHeader/index.html.twig) | the brand | the `Logo` call inside `{% if logo %}` | no |
| `simple_header_heading` | [`SimpleHeader`](../../../packages/panels/templates/components/SimpleHeader/index.html.twig) | the heading | `<h1 class="sy-pa-simple-header-heading">` inside `{% if heading is sy_filled %}` | no |
| `simple_header_subheading` | [`SimpleHeader`](../../../packages/panels/templates/components/SimpleHeader/index.html.twig) | the subheading | `<p class="sy-pa-simple-header-subheading">` inside `{% if subheading is sy_filled %}` | no |
| `simple_layout_header` | [`SimpleLayout`](../../../packages/panels/templates/components/SimpleLayout/index.html.twig) | the strip holding the user menu | `<div class="sy-pa-simple-layout-header">` inside `{% if hasTopbar %}` | no |
| `simple_layout_content` | [`SimpleLayout`](../../../packages/panels/templates/components/SimpleLayout/index.html.twig) | the page's content | `<main id="sy-pa-main">` | no |

## Semantics

### A simple page's `hasTopbar` is the simple layout's, and the panel's `topbar()` the shell's

`Pages\Concerns\HasTopbar` gives a simple page its own `$hasTopbar`, which reaches `SimpleLayout` through `getLayoutData()` and decides its header strip alone.
The panel's `topbar()` ([panel.md](panel.md)) is another trait of the same name in `Panel\Concerns`, read only by the full shell's [layout variant](layout-templates.md#the-layout-variant-is-one-reading-of-the-panels-flags), so a panel without a topbar leaves its simple pages' strip as they set it, as Filament's two traits do.

### The width resolution is one ladder in the controller

[`PageController`](routing.md) resolves exactly one value per request and threads it through the Document into the shell as `maxContentWidthClass`:

1. `getLayoutData()['maxContentWidth']` — which only `SimplePage` fills, from `getMaxContentWidth()`;
2. the page's own `getMaxContentWidth()`;
3. the panel's — `getSimplePageMaxContentWidth() ?? Width::Large` for the simple shell, `getMaxContentWidth() ?? Width::SevenExtraLarge` for the ordinary one.

`resolveMaxContentWidthClass()`, a private instance method on the controller, then turns that into a class: a string is first coerced with `Width::tryFrom($width) ?? $width`, and a `Width` becomes `sy-width-<value>` while **anything else is emitted verbatim** — Filament's escape hatch, so a consumer can hand a page `'max-w-[42rem]'` and get their own class on `<main>` with no ladder prefix at all.
Both `Layout` and `SimpleLayout` declare a default prop (`sy-width-7xl` / `sy-width-lg`), so a bare `<twig:SylamentPanels:Layout>` in a showcase or a test still renders a width.

`.sy-pa-main` carries no max-width of its own, which makes the class the single source: a page whose width resolves to `none` genuinely gets none.

### The ladder shares one class vocabulary with schemas, and cannot collide

The rungs are nested under `.sy-pa-main, .sy-pa-simple-main` in [`layout.css`](../../../packages/panels/assets/src/styles/components/layout.css), each a single `@apply`, including `@apply container` and the `max-w-screen-*` family.

The `sy-width-*` name is deliberately shared with schemas' `sy-width-full`: that rule is compound-scoped under `.sy-sc-actions-ctn` and can never match a `<main>`, and Filament likewise shares one `fi-width-*` vocabulary across its emitters.

### The simple page partial copies the guard preamble rather than extending the base

[`partials/SimplePage/index.html.twig`](../../../packages/panels/templates/partials/SimplePage/index.html.twig) repeats the base partial's three unsaved-changes `{% set %}` lines and its sentinel block **byte for byte**, including reading `this.getPanel` a second time in the same template.
That is a deliberate copy, not an oversight: a simple page has no header band, no breadcrumbs and no sub-navigation, so a `{% extends %}` would inherit a chrome whose every element the child would then have to empty, and the two templates would be coupled through blocks that exist only to be blanked.
What they genuinely share is the guard, and the alternative — a third partial holding just the guard, included by both — trades a duplicated fragment for an indirection that is harder to read than the fragment.

The copy is verbatim on purpose: the two must agree, and a *reworded* copy is what would let them drift.
If the guard grows a fourth value, both templates change together.

### The simple page renders Filament's positions at its root's edges

The simple page partial renders `panels::simple-page.start` first in its root and `panels::simple-page.end` after the modals outlet, before the unsaved-changes marker, each passing `this.getRenderHookScopes`, where `page/simple.blade.php` renders them.

### The simple layout renders Filament's positions around its strip and main

`SimpleLayout` renders `panels::simple-layout.start` after its skip link and before its header strip, outside the `hasTopbar` condition as Filament's does, and `panels::footer` then `panels::simple-layout.end` at its end.
Each position passes the `renderHookScopes` prop, the page's scopes, as `layout/simple.blade.php` passes `$renderHookScopes`.

### The simple header's logo is no link, as Filament's

`SimpleHeader` draws the logo unlinked, as `header/simple.blade.php` renders `<x-filament-panels::logo />` bare, where the topbar and the sidebar wrap theirs in a link home ([layout-templates.md](layout-templates.md#the-logo-links-to-the-panels-homeurl-or-home-on-a-page-of-the-panel-serving-it-and-only-when-it-renders-something)).
A simple page is the login and registration shape, where the visitor often has no home to reach yet.

## Divergences

### `SimplePage extends Page`, so it is routable and hides itself from navigation

Filament's `SimplePage extends BasePage` — the render half, with no panel awareness — and cannot be registered through `pages()` at all; its only consumers are the auth and tenancy pages, which the framework routes itself.
Ours extends `Pages\Page`, so `pages([Welcome::class])` mounts it like any other page, it carries a slug, a route name and [the panel prop](page.md#the-panel-prop-names-and-boots-the-panel-while-it-hydrates), and it can host actions and schemas.
Its partial renders the actions its `content()` declares and their modals, but no breadcrumbs and no header actions, as Filament's simple page renders neither.

That is a **strictly larger** surface, and the cost of it is one line: `protected static bool $shouldRegisterNavigation = false`, so a simple page stays out of the sidebar unless it asks to be there.
Without the default, every routable simple page would appear in the navigation of the shell it deliberately does not render.

The `BasePage` split is deferred until auth is ported, the first thing that needs a page knowing no panel.

### The width default keys on the layout name

A page in `SimplePage::LAYOUT` gets the simple default and any other layout, a `SimplePage` subclass's own included, the ordinary one, where Filament's default lives in each layout view; a custom layout that wraps the simple shell and forwards `maxContentWidthClass` therefore gets `7xl` unless the page sets `$maxContentWidth` or its layout data does.

### `getLayoutData()` answers two keys where Filament's answers three

Filament's `SimplePage::getLayoutData()` returns `hasTopbar`, `maxContentWidth` **and** `maxWidth` — the last one assigned from the same expression as the second, an alias its simple layout reads under a different name.
Ours returns `hasTopbar` and `maxContentWidth` only: our [`SimpleLayout`](../../../packages/panels/templates/components/SimpleLayout/index.html.twig) takes one `maxContentWidthClass` prop that [the controller resolves](#the-width-resolution-is-one-ladder-in-the-controller), so a second key naming the same value would be read by nobody.

`getLayoutData()` is also **public** here where Filament's is protected: the controller reads it off the page rather than the page merging it into its own `render()`.

### The simple layout's strip holds a signed-in user's live menu, and a guest's ordinary one

Filament's `layout/simple.blade.php` gates its top strip twice on `auth()->check()` and fills it with database notifications and `SimpleUserMenu`, a Livewire component that draws the user menu and its action modals.
Ours gates the strip on `hasTopbar()` alone, so a guest on the login page still has the theme switcher: a simple page has no topbar, so without the strip it would have no theme affordance at all.
The strip holds `UserMenu`, handed the theme switcher's gate and default mode from the layout's panel, which for a signed-in user of a panel whose user menu is on renders as [`SimpleUserMenu`](../../../packages/panels/src/Twig/Components/SimpleUserMenu.php), a live component that composes the user menu's host concern and posts under its panel's home path, so its items' actions run on it under the panel-wide rule ([semantics](layout-templates.md#a-menu-action-runs-on-the-menus-own-live-root-under-its-panels-home-path-and-only-for-a-signed-in-user)); its root holds the menu and its action modals after it, as `simple-user-menu.blade.php` does.
`SimpleUserMenu` is the one live user menu: `UserMenu` renders as it in the topbar and the sidebar's footer too, so it takes the menu's position, placement, teleport and theme switcher as props, where Filament's draws the topbar position alone, and the live topbar and sidebar host no action ([layout-templates.md](layout-templates.md#the-topbar-and-the-sidebar-host-no-actions-the-user-menu-is-its-own-host)).
One class serves every position because each would compose the same host concern and post under the same home path, and the strip is no different from the topbar there; Filament's class name is kept, since it is the one Filament gives the menu as its own Livewire host.
Its root is a `<div>` drawn `display: contents` with no class, ahead of any `style` the caller gives the tag, so the dropdown lays out in each position as the static menu does; Filament's inner `fi-simple-user-menu-ctn` container has no `sy-` twin, since a box around the dropdown would change the sidebar footer's layout.
A guest's strip, or one of a page whose layout data sets `hasLiveUserMenu` to false, as [the login page's does](authentication.md#the-login-pages-strip-holds-the-ordinary-user-menu-whoever-is-signed-in), holds the ordinary [`UserMenu`](layout-templates.md) with its theme switcher, which mounts nothing: the layout passes that key to the menu's `live` prop.
The login page keeps the ordinary menu because a user reaches it signed in only when the firewall merely remembers them, sends them to sign in again, or holds one the panel refuses, and the panel-wide rule a menu action answers to may refuse each of them, so an item that runs an action there could only answer with a refusal or a redirect back to the form.
`hasLiveUserMenu` is the one layout-data key `SimpleLayout` reads, and is promised as `maxContentWidth` and `hasTopbar` are ([stability.md](../../internals/stability.md)).
The switcher renders behind Filament's gate, `hasDarkMode() && ! isDarkModeForced() && hasThemeSwitcher()` ([semantics](layout-templates.md#the-switcher-renders-behind-filaments-gate-which-the-layouts-hand-down-as-props)), so on a panel whose dark mode is off or forced, or whose switcher is off, a guest's strip menu opens empty.
The database notifications trigger waits on the notifications-persistence surface it belongs to, not on this shell.
Pinned by a client replay of a signed-in user's strip menu, under its panel's home path, whose item's action runs, by a guest's strip, which holds no live root, by the login page's strip for a user who reaches it signed in, which holds the ordinary menu, and by the tag drawn with a style of the caller's, whose root keeps `display: contents` before it.
