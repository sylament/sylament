---
description: 'The panel shell''s Twig components (layout, topbar, sidebar, logo, user menu), the panel icon aliases and the PanelsRenderHook positions the shell renders.'
ports:
  - vendor/filament/filament/resources/views/components/layout/index.blade.php
  - vendor/filament/filament/src/View/PanelsRenderHook.php
  - vendor/filament/filament/resources/views/components/logo.blade.php
  - vendor/filament/filament/resources/views/components/sidebar/group.blade.php
  - vendor/filament/filament/resources/views/components/sidebar/item.blade.php
  - vendor/filament/filament/resources/views/components/user-menu.blade.php
  - vendor/filament/filament/resources/views/livewire/sidebar.blade.php
  - vendor/filament/filament/resources/views/livewire/topbar.blade.php
  - vendor/filament/filament/src/View/PanelsIconAlias.php
owns:
  - packages/panels/src/Twig/PanelsIconAlias.php
  - packages/panels/src/Twig/PanelsRenderHook.php
  - packages/panels/templates/components/
---
# Layout templates (panels)

The shell components render the navigation model and the chrome as static Twig; the page's own live component renders inside `Layout`'s content block.
The simple shell (`SimpleLayout`, `SimpleHeader`) is [simple-page.md](simple-page.md)'s, the page header is [custom-pages.md](custom-pages.md)'s, and the band is [has-sub-navigation.md](has-sub-navigation.md)'s.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Layout`](../../../packages/panels/templates/components/Layout/index.html.twig) — the shell root, skip link, overlay and `<main>` | [`layout/index.blade.php`](../../../vendor/filament/filament/resources/views/components/layout/index.blade.php) | done | — | [simple-page.md](simple-page.md#the-width-resolution-is-one-ladder-in-the-controller) · [custom-pages.md](custom-pages.md#every-layout-takes-one-five-prop-contract) · [diverges](#the-shells-fixed-texts-are-catalogue-keys) · [diverges](#the-shell-is-turbo-indifferent-and-worker-safe) · [semantics](#layout-assembles-the-panels-navigation-once-per-render) |
| [`Sidebar`](../../../packages/panels/templates/components/Sidebar/index.html.twig) | [`livewire/sidebar.blade.php`](../../../vendor/filament/filament/resources/views/livewire/sidebar.blade.php) | done | — | [semantics](#the-topbar-the-sidebar-and-the-user-menu-render-filaments-positions-unscoped) · [diverges](#the-shell-is-not-live) · [diverges](#the-shells-fixed-texts-are-catalogue-keys) |
| [`SidebarGroup`](../../../packages/panels/templates/components/SidebarGroup/index.html.twig) | [`sidebar/group.blade.php`](../../../vendor/filament/filament/resources/views/components/sidebar/group.blade.php) | done | — | [semantics](#a-sidebar-groups-label-is-a-disclosure-only-when-the-group-is-collapsible) · [diverges](#sidebar-group-ids-are-positional-not-derived-from-the-label) |
| [`SidebarItem`](../../../packages/panels/templates/components/SidebarItem/index.html.twig) | [`sidebar/item.blade.php`](../../../vendor/filament/filament/resources/views/components/sidebar/item.blade.php) | done | — | [semantics](#a-navigation-badge-tooltip-is-the-badges-native-title) · [semantics](#a-sidebar-item-prints-its-own-attributes-on-its-entry) |
| [`Topbar`](../../../packages/panels/templates/components/Topbar/index.html.twig) | [`livewire/topbar.blade.php`](../../../vendor/filament/filament/resources/views/livewire/topbar.blade.php) | done | — | [semantics](#the-topbar-the-sidebar-and-the-user-menu-render-filaments-positions-unscoped) · [semantics](#the-topbars-end-slot-sits-inside-its-end-group-and-panelstopbarend-after-it) · [diverges](#the-shell-is-not-live) · [diverges](#one-toggle-button-replaces-v5s-shownhidden-pair) · [diverges](#the-shells-fixed-texts-are-catalogue-keys) |
| The mobile drawer's open state | `$store.sidebar` and `fi-sidebar-open` | done | — | [diverges](#the-drawer-state-class-sits-on-the-shell-root-not-on-the-sidebar) |
| [`Logo`](../../../packages/panels/templates/components/Logo/index.html.twig) | [`logo.blade.php`](../../../vendor/filament/filament/resources/views/components/logo.blade.php) | done | — | [diverges](#the-brand-settings-thread-down-as-props-where-filaments-blades-read-the-facade) |
| [`UserMenu`](../../../packages/panels/templates/components/UserMenu/index.html.twig) — the dropdown holding the theme switcher | [`user-menu.blade.php`](../../../vendor/filament/filament/resources/views/components/user-menu.blade.php) | done | — | [semantics](#the-topbar-the-sidebar-and-the-user-menu-render-filaments-positions-unscoped) · [diverges](#the-theme-switchers-dropdown-is-not-teleported) · [diverges](#the-shells-fixed-texts-are-catalogue-keys) |
| The user menu's account half — the user name, avatar, `getUserMenuItems()` and the topbar's `auth()->check()` gate | same | blocked | auth | [detail](#the-user-menu-is-a-stub-until-auth-is-ported) |
| The theme switcher in the user menu, support's [`ThemeSwitcher`](../../../packages/support/templates/components/ThemeSwitcher/index.html.twig), behind the panel's `hasDarkMode()`, `isDarkModeForced()` and `hasThemeSwitcher()` and seeded with `getDefaultThemeMode()` | the gate in `user-menu.blade.php` and the seed in `theme-switcher/index.blade.php` | done | — | [semantics](#the-switcher-renders-behind-filaments-gate-which-the-layouts-hand-down-as-props) · [theme-switcher.md](../support/theme-switcher.md) |
| `hasDarkModeForced()` | the gate in `user-menu.blade.php` | skipped | — | [deprecated for `isDarkModeForced()`](../README.md#statuses) |
| [`PanelsIconAlias`](../../../packages/panels/src/Twig/PanelsIconAlias.php) — the constants the shell, the dashboard, global search, the band and the related-records page read | [`View/PanelsIconAlias.php`](../../../vendor/filament/filament/src/View/PanelsIconAlias.php) | done | — | [semantics](#the-shells-icons-are-overridable-aliases) |
| [`PanelsRenderHook`](../../../packages/panels/src/Twig/PanelsRenderHook.php) — the constants of every position a panels template renders | [`View/PanelsRenderHook.php`](../../../vendor/filament/filament/src/View/PanelsRenderHook.php) | done | — | [semantics](#panelsrenderhook-carries-a-constant-only-for-a-position-a-template-renders) · [semantics](#the-shell-renders-filaments-layout-positions) |
| The tenant menu's render-hook positions (`TENANT_MENU_BEFORE`, `_AFTER`) | the pair around `tenant-menu.blade.php` | blocked | tenancy | [semantics](#panelsrenderhook-carries-a-constant-only-for-a-position-a-template-renders) |
| The user menu's profile positions (`USER_MENU_PROFILE_BEFORE`, `_AFTER`) | the pairs around the profile item in `user-menu.blade.php` | blocked | auth | [semantics](#panelsrenderhook-carries-a-constant-only-for-a-position-a-template-renders) |
| The layout contract on [`Layout`](../../../packages/panels/templates/components/Layout/index.html.twig) and [`SimpleLayout`](../../../packages/panels/templates/components/SimpleLayout/index.html.twig) | the props `layout/index.blade.php` and `layout/simple.blade.php` read | done | — | [custom-pages.md](custom-pages.md#every-layout-takes-one-five-prop-contract) |
| `PanelsIconAlias::USER_MENU_TRIGGER` | no counterpart | done | — | [diverges](#user_menu_trigger-is-an-addition-not-a-rename) |
| `TOPBAR_CLOSE_SIDEBAR_BUTTON` | the same | skipped | — | [diverges](#one-toggle-button-replaces-v5s-shownhidden-pair) |
| Desktop collapse — the icon-only rail and its item tooltips | `sidebarCollapsibleOnDesktop()` / `sidebarFullyCollapsibleOnDesktop()` and their templates | todo | — | — |
| Child items under an active sidebar item | `sidebar/item.blade.php`'s `childItems` arm | in progress | — | [semantics](#a-sidebar-item-lists-its-children-while-it-has-no-link-is-current-or-holds-the-current-one) · [detail](#the-child-list-takes-the-item-styles-until-the-sidebar-stylesheet-indents-it) |
| The database-notifications triggers | `sidebar/` and `topbar/database-notifications-trigger.blade.php` | blocked | database notifications | — |
| The user and tenant avatars | `avatar/user.blade.php` / `avatar/tenant.blade.php` | blocked | auth | — |
| The tenant menu | `tenant-menu.blade.php` | blocked | tenancy | — |
| Top navigation | `topbar/item.blade.php` and the panel's `topNavigation()` | todo | — | — |
| _rest not audited yet_ | — | — | — | — |

## Blocks

An application overrides a shell component's block through its own component directory or the bundle path, and these blocks are the route for attributes on the shell's children, since no setter carries them.
`Logo`, `SidebarItem` and support's `ThemeSwitcher` declare none, because each is one region its host's block replaces: `topbar_logo`, `sidebar_logo` and `simple_header_logo` ([simple-page.md](simple-page.md)), `user_menu_theme_switcher`, and `sidebar_group_items`.
`UserMenu`'s whole body is a `Dropdown` tag, so its trigger and its list are captured before the tag and printed in its slots.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `layout_topbar` | [`Layout`](../../../packages/panels/templates/components/Layout/index.html.twig) | the topbar | the `Topbar` call | no |
| `layout_sidebar` | [`Layout`](../../../packages/panels/templates/components/Layout/index.html.twig) | the sidebar | the `Sidebar` call, after the drawer overlay | no |
| `layout_content` | [`Layout`](../../../packages/panels/templates/components/Layout/index.html.twig) | the page's content | `<main id="sy-pa-main">` inside `.sy-pa-main-ctn` | no |
| `topbar_logo` | [`Topbar`](../../../packages/panels/templates/components/Topbar/index.html.twig) | the brand | the `Logo` call inside `.sy-pa-topbar-start` | no |
| `topbar_global_search` | [`Topbar`](../../../packages/panels/templates/components/Topbar/index.html.twig) | global search | the `GlobalSearch` call inside `{% if hasGlobalSearch %}` | no |
| `topbar_user_menu` | [`Topbar`](../../../packages/panels/templates/components/Topbar/index.html.twig) | the user menu | the `UserMenu` call, last in `.sy-pa-topbar-end` | no |
| `sidebar_logo` | [`Sidebar`](../../../packages/panels/templates/components/Sidebar/index.html.twig) | the brand | `<div class="sy-pa-sidebar-header-logo-ctn">` inside `<header class="sy-pa-sidebar-header">` | no |
| `sidebar_nav` | [`Sidebar`](../../../packages/panels/templates/components/Sidebar/index.html.twig) | the navigation | `<nav class="sy-pa-sidebar-nav">` | no |
| `sidebar_group_label` | [`SidebarGroup`](../../../packages/panels/templates/components/SidebarGroup/index.html.twig) | the group's label with its icon and chevron | the `sy-pa-sidebar-group-btn` element inside `{% if group.getLabel %}` | no |
| `sidebar_group_items` | [`SidebarGroup`](../../../packages/panels/templates/components/SidebarGroup/index.html.twig) | the group's items | `<ul class="sy-pa-sidebar-group-items">` | no |
| `user_menu_trigger` | [`UserMenu`](../../../packages/panels/templates/components/UserMenu/index.html.twig) | the trigger | the `IconButton` call, printed in the `Dropdown`'s `trigger` slot | yes |
| `user_menu_theme_switcher` | [`UserMenu`](../../../packages/panels/templates/components/UserMenu/index.html.twig) | the theme switcher list | `<div class="sy-dropdown-list">` holding the `ThemeSwitcher` call inside `{% if hasThemeSwitcher %}`, printed in the `Dropdown`'s `content` slot | yes |
| `user_menu_dropdown` | [`UserMenu`](../../../packages/panels/templates/components/UserMenu/index.html.twig) | the menu | the `Dropdown` call, after the two captures | no |

## Details

### The child list takes the item styles until the sidebar stylesheet indents it

`SidebarItem` renders a parent's children in a `sy-pa-sidebar-sub-group-items` list inside the parent's entry, each child a `SidebarItem` of its own, and marks a parent holding the current page `sy-pa-sidebar-item-has-active-child-items`.
The sidebar stylesheet has no rule for either class yet, so a child draws as a sidebar item under its parent, without Filament's indent and connecting border.

### The user menu is a stub until auth is ported

`UserMenu` is a support `Dropdown` whose trigger is an `IconButton` and whose panel holds only the theme switcher.
There is no user name, no avatar, no menu items and no `getUserMenuItems()`, and no topbar `auth()->check()` gate around it, so the menu renders for an anonymous visitor too.
A panel whose switcher [Filament's gate hides](#the-switcher-renders-behind-filaments-gate-which-the-layouts-hand-down-as-props) therefore renders the trigger over an empty dropdown, where Filament's menu would still hold the account items.
The account half lands with auth.

## Semantics

### `PanelsRenderHook` carries a constant only for a position a template renders

`PanelsRenderHook` carries Filament's names and values for every position a panels template renders: the Document's, the two layouts', the shell's, the page chrome's, the band's, the simple page's and the resource tables', and `RenderHookNamesTest` fails a constant no template renders and a name no constant carries.
The positions of an unported host wait with their host, each a blocked row of the file that owns the host: the auth pages' form positions ([simple-page.md](simple-page.md)), the tenant menu's and the user menu's profile positions (above), and the page widgets' ([custom-pages.md](custom-pages.md)).
Four of Filament's constants are not shipped at all, because no Filament template or schema renders them: `RESOURCE_PAGES_LIST_RECORDS_TABS_START` and `_END` and `RESOURCE_TABS_START` and `_END`, which Filament declares and its resources' tabs component never passes to `startRenderHooks()` or `endRenderHooks()`, so a constant here would compile and render nothing.

### The shell renders Filament's layout positions

`Layout` renders `panels::topbar.before` and `.after` around the topbar, `panels::layout.start` and `.end` at the edges of `.sy-pa-layout`, `panels::content.before` and `.after` around `<main>`, `panels::content.start` and `.end` inside it around the page, and `panels::footer` after `panels::content.after`, each where `layout/index.blade.php` renders it.
Every `Layout` position passes the `renderHookScopes` prop, the page's scopes, as `layout/index.blade.php` passes `$livewire?->getRenderHookScopes()`, and the topbar's are rendered unconditionally, since the port has no `topbar(false)`.
The Document's own positions are [routing.md](routing.md#the-document-is-six-region-blocks-around-its-render-hook-positions)'s.
The simple layout's positions are [simple-page.md](simple-page.md#the-simple-layout-renders-filaments-positions-around-its-strip-and-main)'s.

### The topbar, the sidebar and the user menu render Filament's positions unscoped

`Topbar` renders `panels::topbar.start` first in the bar and `panels::topbar.end` last, after its end group, `panels::topbar.logo.before` and `.after` around the logo in its start group, and global search's pair around the search mount ([global-search.md](global-search.md#the-fields-render-hooks-sit-inside-the-live-root-and-around-the-topbar-mount)), where `livewire/topbar.blade.php` renders them.
`Sidebar` renders `panels::sidebar.start` first in its `<aside>`, `panels::sidebar.logo.before` and `.after` around the logo's container inside its header, `panels::sidebar.nav.start` and `.end` at the edges of the navigation landmark, and `panels::sidebar.footer` last, where `livewire/sidebar.blade.php` renders them; Filament's sidebar footer, with its notifications trigger and its sidebar user menu, is unported, so the position follows the navigation directly.
`UserMenu` renders `panels::user-menu.before` and `.after` around its dropdown, as `user-menu.blade.php` brackets its own, so they render wherever the menu does, in the topbar and in the simple shell's strip.
Each pair sits outside the block of the region it brackets (`topbar_logo`, `sidebar_logo`, `user_menu_dropdown`), and each start or end position inside its region's block at its edge (`sidebar_nav`), so an application overriding a region keeps every hook.
None of them passes scopes, as Filament's shell passes none, so only a hook registered without scopes renders in the shell, and the shell renders on a page GET only, since it is [not live](#the-shell-is-not-live).

### The topbar's `end` slot sits inside its end group, and `panels::topbar.end` after it

`Topbar`'s `end` slot, which a caller fills with `<twig:block name="end">`, renders inside `.sy-pa-topbar-end` after global search and ahead of the user menu, a seam Filament's topbar does not have.
`panels::topbar.end` is Filament's position after that group, the last thing in the bar, and it is the route to the bar's end on a panel page, where the layout renders `Topbar` with no slot filled: a hook adds to the end without overriding the layout, and a `layout_topbar` override that fills the slot places markup inside the group instead.

### A sidebar group's label is a disclosure only when the group is collapsible

`SidebarGroup` picks the tag (`{% set labelTag = collapsible ? 'button' : 'div' %}`) and nulls `type`, `aria-expanded`, `aria-controls` and the `sylament--panels--sidebar#toggleGroup` action on the non-collapsible arm, so a static group renders a plain labelled `<div>` with no disclosure semantics and no control to operate; only the collapsible arm gets the button, the `aria-expanded`/`aria-controls` pair pointing at `sy-pa-sidebar-group-items-<index>`, and the chevron icon.
Collapse state is markup only — the `sy-collapsed` class plus `data-group-label`, which the Stimulus controller reads and writes.

The chevron points **up** when the group is open and flips through `-rotate-180` when it collapses, which is Filament's pairing (`Heroicon::ChevronUp` plus `.fi-collapsed .fi-sidebar-group-collapse-btn { -rotate-180 }`).
A 180° turn is direction-symmetric, so the rule carries no `rtl:` arm.

### The shell's icons are overridable aliases

The group chevron, the topbar hamburger and the user-menu trigger all read [`PanelsIconAlias`](../../../packages/panels/src/Twig/PanelsIconAlias.php) constants through `constant()` the way [Modal's close button](../../../packages/support/templates/components/Modal/index.html.twig) does, so an app swaps any of them under [`sylament.icons`](../support/icon-manager.md) without touching a template.
Every value drops Filament's `panels::` prefix ([rename](../renames.md)); the constant names are Filament's, except `USER_MENU_TRIGGER`, which Filament has no equivalent for.
The switcher's three glyphs read `SupportIconAlias`, and `PanelsIconAlias` keeps Filament's three `THEME_SWITCHER_*` constants with the same values ([theme-switcher.md](../support/theme-switcher.md#the-switcher-lives-in-support-under-code-less-classes)).

### The switcher renders behind Filament's gate, which the layouts hand down as props

`UserMenu` renders its switcher list only when its `hasThemeSwitcher` prop is true, and hands the switcher its `defaultThemeMode` prop, Filament's `hasDarkMode() && ! isDarkModeForced() && hasThemeSwitcher()` and `getDefaultThemeMode()`.
`Layout` computes both from its `panel` prop and passes them through `Topbar`'s props of the same names, and `SimpleLayout` passes them to its strip's menu, the way [the brand settings thread down](#the-brand-settings-thread-down-as-props-where-filaments-blades-read-the-facade); a layout handed no panel, and a `UserMenu` rendered alone, show the switcher on the `system` default, Filament's defaults.
So the switcher follows the panel the layout was handed, which is also the panel a card builds for the demo's `PanelShellCard`, not merely the panel of the request.
A custom layout that renders `Topbar` or `UserMenu` itself passes both props from its `panel`, or the switcher renders on those defaults whatever the panel sets; [the layout contract](custom-pages.md#every-layout-takes-one-five-prop-contract) states the obligation.

### Layout assembles the panel's navigation once per render

`Layout` hands the sidebar `panel ? panel.getNavigation : []`, one call; a `panel?.getNavigation ?? []` compiles to two, which ran every navigation closure and badge query twice per page.

### A sidebar item lists its children while it has no link, is current or holds the current one

As in Filament's `sidebar/item.blade.php`, an item draws its children when it has no URL, when it is the current page, or when one of its children is; a parent holding the current child is not itself current (no `aria-current`, no `sy-active`) and carries `sy-pa-sidebar-item-has-active-child-items` instead.
A child is a `SidebarItem` of its own, so its badge, attributes and active state render as a top-level item's do.

### A navigation badge tooltip is the badge's native title

`SidebarItem` writes `getBadgeTooltip($badge)` into the badge's `title`, as support's `TabsItem` does, since the port has [no tooltip control](../support/has-tooltip.md#a-tooltip-renders-as-a-native-title-attribute); a `Markup` tooltip is flattened to its text through `sy_plain_text`, where Filament's Tippy tooltip would render the markup.

### A sidebar item prints its own attributes on its entry

An item's `extraAttributes()` print on its `<li>` after the attributes its caller passes, through `sy_attrs()`, so a class, a controller or an action is appended and any other attribute replaces the caller's.

## Divergences

### The shell is Turbo-indifferent and worker-safe

Two constraints the shell is built under, cheap to hold while the shell is small and expensive to retrofit once pages, panels and widgets hang off them.

**Turbo-indifferent.**
Every behaviour hangs off Stimulus `connect()` — never `DOMContentLoaded`, never `turbo:load`, and never an inline `<script>`.
A handler bound to first paint is dead in a Turbo-driven app from the second navigation on, and an inline script is both a CSP liability and unreachable from a re-rendered fragment.
The landmark ids the shell emits are stable — `sy-pa-sidebar`, `sy-pa-topbar`, `sy-pa-main` — so a swapped body reconnects to the same targets and the skip link keeps working.
Sidebar collapse state is restored from `localStorage` on `connect()` rather than preserved with `data-turbo-permanent`: the markup can be replaced wholesale and the state still survives, which `data-turbo-permanent` would only manage for the exact subtree it guards.

**Worker-safe.**
No mutable static per-request state anywhere in the shell.
A long-running worker (FrankenPHP, RoadRunner, Swoole) reuses the PHP process across requests, so anything static that remembers *this* request leaks into the next one — a class of bug that never shows up under php-fpm and is close to undebuggable in production.
Request awareness reaches the navigation model through evaluated closures instead — `activeWhen(fn (RequestStack $requests) => …)` — whose services [the item hands in itself](navigation-item.md#the-item-hands-its-own-services-to-evaluated-closures), and the current-panel lookup is derived from the request the same way, never held in a stateful singleton ([the lookup](panel.md#the-current-panel-is-derived-from-the-request-not-stored-on-a-manager)).

### The shell is not live

Filament v5's sidebar and topbar are Livewire components.
Ours are anonymous Twig components rendering a plain PHP navigation model, because the shell itself needs no server round-trip: navigation is a set of links, collapse state is client-side, and the interactive parts (the mobile drawer, per-group collapse, the theme switcher) are markup plus the sidebar and theme Stimulus controllers.
A live shell would buy re-rendering on the server and cost a component round-trip on every page.

[Global search](global-search.md) is the one part of the topbar that asks the server between navigations — a query in, matching records out — so the topbar carries one live root.
It is a **sibling** of the static shell rather than a wrapper around it: `Topbar` stays anonymous and renders `<twig:SylamentPanels:GlobalSearch />` inside `sy-pa-topbar-end`, which is where the live boundary begins and ends.
So the round trip is paid by the one element that needs it, and everything else in the bar renders once per page.
That component registers through its own `#[AsLiveComponent(name:, template:)]` — panels' pages are live too, but each carries a bare attribute and is registered by [a compiler pass](page.md#pages-register-as-live-components-through-a-compiler-pass-over-a-per-class-attribute).

Revisit the rest when something else in the shell must change without a navigation — the database-backed notifications trigger is the next candidate, because an unread count in the topbar is a server fact that changes between page loads.
Until then the divergence is a simplification, not a gap.

### Sidebar group ids are positional, not derived from the label

Filament's `group.blade.php` builds `fi-sidebar-group-items-<slug>-<md5 prefix>` from the group label, so the `aria-controls` target is stable per label and unique across everything on the page.
Ours is `sy-pa-sidebar-group-items-<loop index>`, assigned by `Sidebar` from the render loop.
It is stable per render and needs no label at all (a group may have none), and it rests on the shell's **single-sidebar-per-page** assumption — the same assumption the singleton ids `sy-pa-sidebar`, `sy-pa-topbar` and `sy-pa-main` already encode.
Revisit the moment two sidebars can render on one page: groups at the same index would then collide, pointing one group's button at another's item list.
The label-hash approach is the fix if that day comes — noting that collapse *persistence* is keyed the other way, on `data-group-label`, so two groups sharing a label share their stored collapse state and a renamed group loses what it had stored, which is inherent to keying on the label and a property Filament's label-slug ids carry too.
The label is the translated text the template renders, so a locale switch forgets a group's stored state as a rename does.

### The drawer state class sits on the shell root, not on the sidebar

Filament toggles `fi-sidebar-open` on the `<aside>` itself, from Alpine's `$store.sidebar`, and the closed arm is a `&:not(.fi-sidebar-open)` on the same element.
Ours toggles `sy-pa-sidebar-open` on `.sy-pa-body` — the shell root — and both the drawer and its overlay read it as a descendant selector.
The substitution is what lets **one** class drive two elements that are not nested in each other: the overlay is a sibling of the sidebar, so v5 shows and hides it with `x-show` and a transition directive on the element instead, which a static template has no equivalent for.
The cost is that the open state is only readable from the root, so anything asking "is the drawer open?" from inside the sidebar has to walk up; the Stimulus controller does exactly that by holding the root as its controller element.

### One toggle button replaces v5's shown/hidden pair

Filament's topbar renders **two** icon buttons — a bars-3 opener under `x-show="! $store.sidebar.isOpen"` and an x-mark closer under `x-show="$store.sidebar.isOpen"`, each with its own icon alias ([`livewire/topbar.blade.php:33-61`](../../../vendor/filament/filament/resources/views/livewire/topbar.blade.php)).
Ours renders one `sy-pa-topbar-open-sidebar-btn` whose `toggle` action flips the state and whose `aria-expanded` the controller keeps in sync.
Two buttons swapped by a reactive expression is an Alpine shape; a static template would have to ship both and hide one with CSS, which buys a second glyph and a second alias for a control that already announces its state to assistive technology.
The visible delta is that the open drawer's control still shows a hamburger rather than an ×, and that `TOPBAR_CLOSE_SIDEBAR_BUTTON` has no port — it returns if the pair ever does.

### The theme switcher's dropdown is not teleported

Filament's user-menu dropdown is teleported to the end of `<body>`; ours renders in place, inside `.sy-pa-topbar-end`.
That is [the same decision the dropdown primitive already carries](../support/dropdown.md), and the topbar is the one place it could plausibly clip, because `.sy-pa-topbar-ctn` sets `overflow-x-clip`.
It does not, and the distinction is exactly why that property was chosen over `hidden`: `overflow-x: hidden` beside a `visible` block axis promotes the block axis to `auto`, making the bar a scroll container that clips downward, where `clip` leaves the other axis alone.
So the menu hangs below the bar untouched and only sideways overflow is trimmed.
Revisit if the topbar ever gains a vertical clip of its own.

### The brand settings thread down as props where Filament's blades read the facade

`Layout` reads `brandName`, `brandLogo`, `darkModeBrandLogo` and `brandLogoHeight` off its `panel` prop and hands them as props down the `Topbar`/`Sidebar` → `Logo` chain, where Filament's `logo.blade.php` reads the `filament()` facade in place; a `Layout` handed no panel renders no brand, no navigation and no search.
`Logo` is rendered twice — in the topbar start and in the sidebar's own mobile header — and keeps `logo.blade.php`'s three arms: a `Markup` logo renders raw inside a `<div class="sy-pa-logo">` (Blade's `$logo instanceof Htmlable`, through support's `sy_markup` Twig test), a string one as an `<img>`, and with neither the brand name falls back as a `<span>`, rendering nothing at all when the panel has no brand name either.
The `<img>` alt is the `layout.logo.alt` message, `{name} logo`, trimmed so a panel with no brand name reads `logo`, where Filament passes `:name logo` the name untrimmed; a `Markup` brand name goes in as its text (`sy_plain_text`), where Filament's stringifies to its markup.
When `darkModeBrandLogo()` is set both renditions render, `sy-pa-logo-light` and `sy-pa-logo-dark` — Filament's `fi-logo-light`/`fi-logo-dark` pair, CSS-toggled.

### The shell's fixed texts are catalogue keys

Every fixed text the layout, the topbar, the sidebar, the user menu and the global search render is a `'<key>'|trans(domain: 'sylament-panels')` call, with Filament's key path in the catalogue's shape where Filament has one ([panel.md](panel.md#the-catalogue-is-found-by-the-bundles-translations-directory-and-holds-the-texts-panels-renders) lists the keys whose English differs).
The skip link reads one key in both shells, and the topbar's one toggle button reads [a port-added key](panel.md#the-catalogue-is-found-by-the-bundles-translations-directory-and-holds-the-texts-panels-renders).

### `USER_MENU_TRIGGER` is an addition, not a rename

Every other value in [`PanelsIconAlias`](../../../packages/panels/src/Twig/PanelsIconAlias.php) is a Filament constant with its `panels::` prefix dropped ([rename](../renames.md)).
This one has no Filament counterpart at all: v5's user-menu trigger is an `<x-filament::avatar>`, an image, so there is no icon slot to alias and its `USER_MENU_TOGGLE_BUTTON` names the *sidebar* variant's chevron instead.
Ours renders an `IconButton` holding `heroicons:user-circle` as a stand-in for the unported Avatar, sized to the avatar's 32px by a `user-menu.css` rule rather than the icon-button default's 20px, and the alias exists so an application can swap that stand-in without waiting for the avatar.
It is therefore surface a migrating user cannot have been using, and it goes away — or becomes an avatar setting — when ported auth brings a real user to render.
