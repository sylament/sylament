---
description: 'The panel shell''s Twig components (layout, topbar, sidebar, logo, user menu), its layout variants and their head script, the panel icon aliases and the PanelsRenderHook positions the shell renders.'
ports:
  - vendor/filament/filament/resources/views/components/layout/index.blade.php
  - vendor/filament/filament/src/View/PanelsRenderHook.php
  - vendor/filament/filament/resources/views/components/logo.blade.php
  - vendor/filament/filament/resources/views/components/sidebar/group.blade.php
  - vendor/filament/filament/resources/views/components/sidebar/item.blade.php
  - vendor/filament/filament/resources/views/components/topbar/item.blade.php
  - vendor/filament/filament/resources/views/components/user-menu.blade.php
  - vendor/filament/filament/resources/views/livewire/sidebar.blade.php
  - vendor/filament/filament/resources/views/livewire/topbar.blade.php
  - vendor/filament/filament/src/View/PanelsIconAlias.php
  - vendor/filament/filament/src/Livewire/Sidebar.php
  - vendor/filament/filament/src/Livewire/Topbar.php
  - vendor/filament/filament/src/Panel/Concerns/HasUserMenu.php
  - vendor/filament/filament/src/Enums/UserMenuPosition.php
  - vendor/filament/filament/src/Livewire/Concerns/HasUserMenu.php
  - vendor/filament/filament/resources/views/components/avatar/user.blade.php
owns:
  - packages/panels/src/Concerns/HasUserMenu.php
  - packages/panels/src/Concerns/RendersShellInPageRequest.php
  - packages/panels/src/Enums/UserMenuPosition.php
  - packages/panels/src/Panel/Concerns/HasUserMenu.php
  - packages/panels/src/Panel/LayoutVariant.php
  - packages/panels/src/Twig/Components/Sidebar.php
  - packages/panels/src/Twig/Components/Topbar.php
  - packages/panels/src/Twig/Components/UserMenu.php
  - packages/panels/src/Twig/PanelsIconAlias.php
  - packages/panels/src/Twig/PanelsRenderHook.php
  - packages/panels/templates/components/
  - packages/panels/templates/partials/SidebarScript/
  - packages/panels/templates/partials/UserMenu/
---
# Layout templates (panels)

The shell components render the navigation model and the chrome as Twig, and on a page of the panel serving it the topbar and the sidebar are live components that wrap the same templates; the page's own live component renders inside `Layout`'s content block.
The simple shell (`SimpleLayout`, `SimpleHeader`) is [simple-page.md](simple-page.md)'s, the page header is [custom-pages.md](custom-pages.md)'s, and the band is [has-sub-navigation.md](has-sub-navigation.md)'s.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Layout`](../../../packages/panels/templates/components/Layout/index.html.twig) — the shell root, skip link, overlay and `<main>` | [`layout/index.blade.php`](../../../vendor/filament/filament/resources/views/components/layout/index.blade.php) | done | — | [simple-page.md](simple-page.md#the-width-resolution-is-one-ladder-in-the-controller) · [custom-pages.md](custom-pages.md#every-layout-takes-one-five-prop-contract) · [diverges](#the-shells-fixed-texts-are-catalogue-keys) · [diverges](#the-shell-is-turbo-indifferent-and-worker-safe) · [semantics](#layout-assembles-the-panels-navigation-once-per-render) |
| [The layout variant](../../../packages/panels/src/Panel/LayoutVariant.php), read once from the panel's flags, and the body classes it writes | the flags `layout/index.blade.php` reads and its `fi-body-has-*` classes | done | — | [semantics](#the-layout-variant-is-one-reading-of-the-panels-flags) · [diverges](#top-navigation-without-a-topbar-is-refused) · [semantics](#the-variant-classes-are-filaments-and-two-are-sylaments-own) |
| The shell without a topbar, its sidebar carrying the logo, global search and the user menu | `layout/index.blade.php`'s and `livewire/sidebar.blade.php`'s topbar-less arms | done | — | [semantics](#without-a-topbar-the-sidebar-carries-the-logo-global-search-and-the-user-menu) |
| Top navigation in the topbar, with [`TopbarItem`](../../../packages/panels/templates/components/TopbarItem/index.html.twig) | `livewire/topbar.blade.php`'s navigation and [`topbar/item.blade.php`](../../../vendor/filament/filament/resources/views/components/topbar/item.blade.php) | done | — | [semantics](#top-navigation-draws-labeled-groups-as-dropdowns-and-loose-items-as-links) · [diverges](#a-group-with-an-icon-draws-its-items-without-icons-wherever-it-opens-as-a-dropdown) |
| The icon rail (`sidebarCollapsibleOnDesktop()`), its group dropdowns and its item titles | `sidebar/group.blade.php`'s and `sidebar/item.blade.php`'s collapsible arms | done | — | [semantics](#the-rail-shows-icons-titled-by-their-labels-and-a-group-with-an-icon-as-a-dropdown) · [diverges](#a-group-with-an-icon-draws-its-items-without-icons-wherever-it-opens-as-a-dropdown) · [diverges](#the-rails-group-dropdown-opens-to-the-end-and-flips-to-the-start-by-collision) |
| The fully collapsible sidebar (`sidebarFullyCollapsibleOnDesktop()`) | `livewire/topbar.blade.php`'s and `layout/index.blade.php`'s fully collapsible arms | done | — | [diverges](#a-fully-collapsed-sidebar-reopens-through-its-own-expand-button) |
| The collapse and expand buttons, `aria-expanded` and focus | `livewire/topbar.blade.php`'s and `livewire/sidebar.blade.php`'s button pairs | done | — | [semantics](#the-collapse-and-expand-buttons-are-a-pair-with-static-aria-expanded-and-focus-moves-to-the-counterpart) |
| [The sidebar's head script](../../../packages/panels/templates/partials/SidebarScript/index.html.twig) | the inline script after `livewire/sidebar.blade.php`'s navigation and the `x-cloak` arms of `layout/index.blade.php` | done | — | [semantics](#the-sidebars-stored-state-is-applied-by-a-head-script-before-the-first-paint) |
| The shell without navigation (`navigation(false)`) | `layout/index.blade.php`'s `hasNavigation()` arms | done | — | [semantics](#the-layout-variant-is-one-reading-of-the-panels-flags) |
| [`Sidebar`](../../../packages/panels/templates/components/Sidebar/index.html.twig) | [`livewire/sidebar.blade.php`](../../../vendor/filament/filament/resources/views/livewire/sidebar.blade.php) | done | — | [semantics](#the-topbar-the-sidebar-and-the-user-menu-render-filaments-positions-unscoped) · [semantics](#the-topbar-and-the-sidebar-are-live-on-a-page-of-the-panel-serving-them) · [diverges](#the-shells-fixed-texts-are-catalogue-keys) |
| [`SidebarGroup`](../../../packages/panels/templates/components/SidebarGroup/index.html.twig) | [`sidebar/group.blade.php`](../../../vendor/filament/filament/resources/views/components/sidebar/group.blade.php) | done | — | [semantics](#a-sidebar-groups-label-is-a-disclosure-only-when-the-group-is-collapsible) · [diverges](#sidebar-group-ids-are-positional-not-derived-from-the-label) |
| [`SidebarItem`](../../../packages/panels/templates/components/SidebarItem/index.html.twig) | [`sidebar/item.blade.php`](../../../vendor/filament/filament/resources/views/components/sidebar/item.blade.php) | done | — | [semantics](#a-navigation-badge-tooltip-is-the-badges-native-title) · [semantics](#a-sidebar-item-prints-its-own-attributes-on-its-entry) |
| [`Topbar`](../../../packages/panels/templates/components/Topbar/index.html.twig) | [`livewire/topbar.blade.php`](../../../vendor/filament/filament/resources/views/livewire/topbar.blade.php) | done | — | [semantics](#the-topbar-the-sidebar-and-the-user-menu-render-filaments-positions-unscoped) · [semantics](#the-topbars-end-slot-sits-inside-its-end-group-and-panelstopbarend-after-it) · [semantics](#the-topbar-and-the-sidebar-are-live-on-a-page-of-the-panel-serving-them) · [diverges](#one-toggle-button-replaces-v5s-shownhidden-pair) · [diverges](#the-shells-fixed-texts-are-catalogue-keys) |
| The live topbar and sidebar, [`Twig\Components\Topbar`](../../../packages/panels/src/Twig/Components/Topbar.php) and [`Sidebar`](../../../packages/panels/src/Twig/Components/Sidebar.php) as `SylamentPanels:LiveTopbar` and `SylamentPanels:LiveSidebar`, their `refresh()` under `refresh-topbar` and `refresh-sidebar`, and the window's `sy:refresh-topbar` and `sy:refresh-sidebar` | [`Livewire/Topbar.php`](../../../vendor/filament/filament/src/Livewire/Topbar.php), [`Livewire/Sidebar.php`](../../../vendor/filament/filament/src/Livewire/Sidebar.php) | done | — | [semantics](#the-topbar-and-the-sidebar-are-live-on-a-page-of-the-panel-serving-them) · [semantics](#a-refresh-renders-in-the-request-of-the-page-it-was-rendered-on) · [diverges](#an-override-of-the-live-topbar-or-sidebar-prints-the-attributes-on-its-one-root) · [semantics](#a-live-component-in-a-shell-hook-takes-a-key-of-its-own) · [routing.md](routing.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules) |
| The mobile drawer's open state | `$store.sidebar` and `fi-sidebar-open` | done | — | [diverges](#the-drawer-state-class-sits-on-the-shell-root-not-on-the-sidebar) · [semantics](#the-drawer-closes-on-an-item-on-an-unconsumed-escape-and-before-turbo-caches-the-page) |
| The mobile drawer's focus trap, its `inert` background and focus restored on close | `sidebar.js`, `sidebar-background.js` and `stores/sidebar.js` | todo | — | [detail](#the-drawer-does-not-trap-focus) |
| The logo's link home, to `getHomeUrl() ?? getUrl()`, in the topbar and the sidebar | the `filament()->getHomeUrl()` links of `livewire/topbar.blade.php` and `livewire/sidebar.blade.php`, and [`FilamentManager::getHomeUrl()`](../../../vendor/filament/filament/src/FilamentManager.php) | done | — | [diverges](#the-logo-links-to-the-panels-homeurl-or-home-on-a-page-of-the-panel-serving-it-and-only-when-it-renders-something) · [routing.md](routing.md#geturl-is-the-home-route-or-the-root-page-and-gethomeurl-only-the-panels-own-value) |
| [`Logo`](../../../packages/panels/templates/components/Logo/index.html.twig) | [`logo.blade.php`](../../../vendor/filament/filament/resources/views/components/logo.blade.php) | done | — | [diverges](#the-brand-settings-thread-down-as-props-where-filaments-blades-read-the-facade) |
| [`UserMenu`](../../../packages/panels/templates/components/UserMenu/index.html.twig) — the dropdown holding the signed-in user's account half and the theme switcher, backed by [a class](../../../packages/panels/src/Twig/Components/UserMenu.php) that renders a signed-in user's menu as its own live host | [`user-menu.blade.php`](../../../vendor/filament/filament/resources/views/components/user-menu.blade.php) | done | — | [semantics](#the-account-half-draws-for-a-signed-in-user-and-a-guest-keeps-the-theme-switcher) · [semantics](#the-items-are-actions-the-live-host-mounts-in-groups-sorted-by-their-sort) · [semantics](#the-sign-out-item-posts-the-firewalls-own-logout-form) · [semantics](#the-topbar-the-sidebar-and-the-user-menu-render-filaments-positions-unscoped) · [semantics](#the-topbars-user-menu-is-teleported-because-safari-clips-what-hangs-below-the-bar) · [diverges](#the-shells-fixed-texts-are-catalogue-keys) |
| `userMenu()`, `hasUserMenu()`, `getUserMenuPosition()` and [`UserMenuPosition`](../../../packages/panels/src/Enums/UserMenuPosition.php) | [`Panel/Concerns/HasUserMenu.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasUserMenu.php), [`Enums/UserMenuPosition.php`](../../../vendor/filament/filament/src/Enums/UserMenuPosition.php) | done | — | [semantics](#the-account-half-draws-for-a-signed-in-user-and-a-guest-keeps-the-theme-switcher) |
| [`userMenuItems()`, `getUserMenuItemGroups()` and `getUserMenuItems()`](../../../packages/panels/src/Panel/Concerns/HasUserMenu.php), with `Action` and closure items and the `profile`, `account` and `logout` keys | [`Panel/Concerns/HasUserMenu.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasUserMenu.php) | done | — | [semantics](#the-items-are-actions-the-live-host-mounts-in-groups-sorted-by-their-sort) · [semantics](#the-profile-item-is-the-menus-header-while-it-has-no-url-and-no-action) · [semantics](#the-sign-out-item-posts-the-firewalls-own-logout-form) · [edit-profile.md](edit-profile.md#the-user-menus-item-keeps-the-users-name) |
| `hasMultipleUserMenuItemGroups()` and the item groups, each a list after the theme switcher | the same, and [`Livewire/Concerns/HasUserMenu.php`](../../../vendor/filament/filament/src/Livewire/Concerns/HasUserMenu.php)'s `getUserMenuItemGroupsAfterTheme()` | done | — | [semantics](#the-items-are-actions-the-live-host-mounts-in-groups-sorted-by-their-sort) |
| The user menu as the action host of its own items, [`SimpleUserMenu`](simple-page.md#the-simple-layouts-strip-holds-a-signed-in-users-live-menu-and-a-guests-ordinary-one) wherever it is drawn, whose [host concern](../../../packages/panels/src/Concerns/HasUserMenu.php) caches the menu's actions for a signed-in user | [`Livewire/Topbar.php`](../../../vendor/filament/filament/src/Livewire/Topbar.php), [`Livewire/Sidebar.php`](../../../vendor/filament/filament/src/Livewire/Sidebar.php) and [`Livewire/Concerns/HasUserMenu.php`](../../../vendor/filament/filament/src/Livewire/Concerns/HasUserMenu.php) | done | — | [semantics](#a-menu-action-runs-on-the-menus-own-live-root-under-its-panels-home-path-and-only-for-a-signed-in-user) · [diverges](#the-topbar-and-the-sidebar-host-no-actions-the-user-menu-is-its-own-host) · [diverges](#the-host-mounts-its-own-copy-of-each-action-the-panel-holds) |
| The user menu's account half: the avatar trigger, the user's name, the items and Sign out, drawn only for a signed-in user | `user-menu.blade.php` and the topbar's `auth()->check()` gate | done | — | [semantics](#the-account-half-draws-for-a-signed-in-user-and-a-guest-keeps-the-theme-switcher) · [semantics](#the-sign-out-item-posts-the-firewalls-own-logout-form) · [diverges](#the-sidebar-trigger-has-no-chevron) |
| The theme switcher in the user menu, support's [`ThemeSwitcher`](../../../packages/support/templates/components/ThemeSwitcher/index.html.twig), behind the panel's `hasDarkMode()`, `isDarkModeForced()` and `hasThemeSwitcher()` and seeded with `getDefaultThemeMode()` | the gate in `user-menu.blade.php` and the seed in `theme-switcher/index.blade.php` | done | — | [semantics](#the-switcher-renders-behind-filaments-gate-which-the-layouts-hand-down-as-props) · [theme-switcher.md](../support/theme-switcher.md) |
| `hasDarkModeForced()` | the gate in `user-menu.blade.php` | skipped | — | [deprecated for `isDarkModeForced()`](../README.md#statuses) |
| [`PanelsIconAlias`](../../../packages/panels/src/Twig/PanelsIconAlias.php) — the constants the shell, the dashboard, global search, the band and the related-records page read | [`View/PanelsIconAlias.php`](../../../vendor/filament/filament/src/View/PanelsIconAlias.php) | done | — | [semantics](#the-shells-icons-are-overridable-aliases) |
| `SIDEBAR_COLLAPSE_BUTTON_RTL`, `SIDEBAR_EXPAND_BUTTON_RTL` | the same | todo | — | [detail](#a-right-to-left-page-mirrors-the-collapse-chevrons-and-the-rtl-aliases-wait) |
| [`PanelsRenderHook`](../../../packages/panels/src/Twig/PanelsRenderHook.php) — the constants of every position a panels template renders | [`View/PanelsRenderHook.php`](../../../vendor/filament/filament/src/View/PanelsRenderHook.php) | done | — | [semantics](#panelsrenderhook-carries-a-constant-only-for-a-position-a-template-renders) · [semantics](#the-shell-renders-filaments-layout-positions) |
| The tenant menu's render-hook positions (`TENANT_MENU_BEFORE`, `_AFTER`) | the pair around `tenant-menu.blade.php` | blocked | tenancy | [semantics](#panelsrenderhook-carries-a-constant-only-for-a-position-a-template-renders) |
| The user menu's profile positions (`USER_MENU_PROFILE_BEFORE`, `_AFTER`) | the pairs around the profile item in `user-menu.blade.php` | done | — | [semantics](#panelsrenderhook-carries-a-constant-only-for-a-position-a-template-renders) |
| The layout contract on [`Layout`](../../../packages/panels/templates/components/Layout/index.html.twig) and [`SimpleLayout`](../../../packages/panels/templates/components/SimpleLayout/index.html.twig) | the props `layout/index.blade.php` and `layout/simple.blade.php` read | done | — | [custom-pages.md](custom-pages.md#every-layout-takes-one-five-prop-contract) |
| `PanelsIconAlias::USER_MENU_TRIGGER` | no counterpart | done | — | [diverges](#user_menu_trigger-is-an-addition-not-a-rename) |
| `USER_MENU_PROFILE_ITEM`, `USER_MENU_LOGOUT_BUTTON` | the same in [`View/PanelsIconAlias.php`](../../../vendor/filament/filament/src/View/PanelsIconAlias.php) | done | — | [semantics](#the-shells-icons-are-overridable-aliases) |
| `USER_MENU_TOGGLE_BUTTON` | the same | skipped | — | [diverges](#the-sidebar-trigger-has-no-chevron) |
| `TOPBAR_CLOSE_SIDEBAR_BUTTON` | the same | skipped | — | [diverges](#one-toggle-button-replaces-v5s-shownhidden-pair) |
| Child items under an active sidebar item | `sidebar/item.blade.php`'s `childItems` arm | done | — | [semantics](#a-sidebar-item-lists-its-children-while-it-has-no-link-is-current-or-holds-the-current-one) |
| The database-notifications triggers | `sidebar/` and `topbar/database-notifications-trigger.blade.php` | blocked | database notifications | — |
| [`UserAvatar`](../../../packages/panels/templates/components/UserAvatar/index.html.twig): the signed-in user's avatar image, named by its alt | [`avatar/user.blade.php`](../../../vendor/filament/filament/resources/views/components/avatar/user.blade.php) | done | — | [semantics](#the-account-half-draws-for-a-signed-in-user-and-a-guest-keeps-the-theme-switcher) |
| The tenant avatar | `avatar/tenant.blade.php` | blocked | tenancy | — |
| The tenant menu | `tenant-menu.blade.php` | blocked | tenancy | — |
| _rest not audited yet_ | — | — | — | — |

## Blocks

An application overrides a shell component's block through its own component directory or the bundle path, and these blocks are the route for attributes on the shell's children, since no setter carries them.
`Logo`, `SidebarItem`, `TopbarItem` and support's `ThemeSwitcher` declare none, because each is one region its host's block replaces: `topbar_logo`, `sidebar_logo` and `simple_header_logo` ([simple-page.md](simple-page.md)), `user_menu_theme_switcher`, `sidebar_group_items` and `topbar_navigation`.
`UserMenu`'s whole body is a `Dropdown` tag, so its trigger and its list are captured before the tag and printed in its slots.
`UserMenu` is backed by a class, which declares its template, so its blocks are overridden through the bundle path alone, `templates/bundles/SylamentPanelsBundle/components/UserMenu/index.html.twig`, as global search's are, and a file in the application's `components/SylamentPanels/` folder is never read for it.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `layout_topbar` | [`Layout`](../../../packages/panels/templates/components/Layout/index.html.twig) | the topbar | the `LiveTopbar` call on a page of the panel serving it, else the `Topbar` call, inside the panel's `hasTopbar()` | no |
| `layout_sidebar` | [`Layout`](../../../packages/panels/templates/components/Layout/index.html.twig) | the sidebar | the `LiveSidebar` call on a page of the panel serving it, else the `Sidebar` call, after the drawer overlay, inside the panel's `hasNavigation()` | no |
| `layout_content` | [`Layout`](../../../packages/panels/templates/components/Layout/index.html.twig) | the page's content | `<main id="sy-pa-main">` inside `.sy-pa-main-ctn` | no |
| `topbar_logo` | [`Topbar`](../../../packages/panels/templates/components/Topbar/index.html.twig) | the brand | the `Logo` call, inside its home link when it has one, inside `.sy-pa-topbar-start` | no |
| `topbar_navigation` | [`Topbar`](../../../packages/panels/templates/components/Topbar/index.html.twig) | top navigation | `<ul class="sy-pa-topbar-nav-groups">` inside `{% if hasTopNavigation and hasNavigation %}` | no |
| `topbar_global_search` | [`Topbar`](../../../packages/panels/templates/components/Topbar/index.html.twig) | global search | the `GlobalSearch` call inside `{% if hasGlobalSearch %}` | no |
| `topbar_user_menu` | [`Topbar`](../../../packages/panels/templates/components/Topbar/index.html.twig) | the user menu | the `UserMenu` call inside `{% if %}` the panel's user menu position is the topbar, last in `.sy-pa-topbar-end` | no |
| `sidebar_logo` | [`Sidebar`](../../../packages/panels/templates/components/Sidebar/index.html.twig) | the brand | `<div class="sy-pa-sidebar-header-logo-ctn">`, holding the `Logo` call inside its home link when it has one, inside `<header class="sy-pa-sidebar-header">` | no |
| `sidebar_header_controls` | [`Sidebar`](../../../packages/panels/templates/components/Sidebar/index.html.twig) | Filament's `fi-sidebar-header-controls` region: global search in the sidebar, and the tenant menu once tenancy is ported | `<div class="sy-pa-sidebar-header-controls">` holding the `GlobalSearch` call inside `{% if hasGlobalSearch %}`; the collapse buttons sit in the header outside it, as Filament's do | no |
| `sidebar_nav` | [`Sidebar`](../../../packages/panels/templates/components/Sidebar/index.html.twig) | the navigation | `<nav class="sy-pa-sidebar-nav">` | no |
| `sidebar_footer` | [`Sidebar`](../../../packages/panels/templates/components/Sidebar/index.html.twig) | the sidebar's user menu | `<div class="sy-pa-sidebar-footer">` holding the `UserMenu` call inside `{% if %}` the panel's user menu draws in the sidebar (on a page without a panel, when `hasTopbar` is off) | no |
| `sidebar_group_label` | [`SidebarGroup`](../../../packages/panels/templates/components/SidebarGroup/index.html.twig) | the group's label with its icon and chevron | the `sy-pa-sidebar-group-btn` element inside `{% if group.getLabel %}` | no |
| `sidebar_group_items` | [`SidebarGroup`](../../../packages/panels/templates/components/SidebarGroup/index.html.twig) | the group's items | `<ul class="sy-pa-sidebar-group-items">` | no |
| `user_menu_trigger` | [`UserMenu`](../../../packages/panels/templates/components/UserMenu/index.html.twig) | the trigger | the avatar button of a signed-in user, else the `IconButton` call, printed in the `Dropdown`'s `trigger` slot | yes |
| `user_menu_theme_switcher` | [`UserMenu`](../../../packages/panels/templates/components/UserMenu/index.html.twig) | the theme switcher list | `<div class="sy-dropdown-list">` holding the `ThemeSwitcher` call inside `{% if hasThemeSwitcher %}`, printed in the `Dropdown`'s `content` slot | yes |
| `user_menu_dropdown` | [`UserMenu`](../../../packages/panels/templates/components/UserMenu/index.html.twig) | the menu | the `Dropdown` call, after the two captures | no |

## Contract

What application code touches on the live shell; its listeners and props are its PHP API, and the rest is Internal.

| Piece | Value |
| --- | --- |
| `sy:refresh-sidebar` | no detail, dispatched on `window`: the live sidebar re-renders, as its `refresh-sidebar` listener does ([semantics](#the-topbar-and-the-sidebar-are-live-on-a-page-of-the-panel-serving-them)) |
| `sy:refresh-topbar` | no detail, dispatched on `window`: the live topbar re-renders, as its `refresh-topbar` listener does |

Only the live topbar and sidebar listen: the static shell of a hand-built panel, or of a layout rendering the anonymous tags, hears neither event.

## Details

### The drawer does not trap focus

Filament's mobile drawer moves focus into itself when it opens, traps Tab inside it, makes the page behind it `inert` and returns focus to the opener when it closes.
Sylament's drawer is out of the tab order while closed (it is `invisible` below `lg`), and Escape and the overlay close it, but focus stays on the toggle when it opens and Tab walks out of it into the page.

### A right-to-left page mirrors the collapse chevrons, and the RTL aliases wait

Filament picks `SIDEBAR_EXPAND_BUTTON_RTL` and `SIDEBAR_COLLAPSE_BUTTON_RTL`, and a left- or right-pointing chevron, from its `layout.direction` catalogue key.
Sylament's direction comes from ICU on the request ([routing.md](routing.md)), not from a catalogue key, so the collapse and expand buttons always draw `SIDEBAR_EXPAND_BUTTON`'s right chevron and `SIDEBAR_COLLAPSE_BUTTON`'s left one, and the stylesheet mirrors both under `rtl:`.
The two `_RTL` aliases wait for a server-known direction the templates can read.

## Semantics

### `PanelsRenderHook` carries a constant only for a position a template renders

`PanelsRenderHook` carries Filament's names and values for every position a panels template renders: the Document's, the two layouts', the shell's, the page chrome's, the band's, the simple page's and the resource tables', and `RenderHookNamesTest` fails a constant no template renders and a name no constant carries.
The positions of an unported host wait with their host, each a blocked row of the file that owns the host: the auth pages' form positions ([simple-page.md](simple-page.md)), the tenant menu's and the user menu's profile positions (above), and the page widgets' ([custom-pages.md](custom-pages.md)).
Four of Filament's constants are not shipped at all, because no Filament template or schema renders them: `RESOURCE_PAGES_LIST_RECORDS_TABS_START` and `_END` and `RESOURCE_TABS_START` and `_END`, which Filament declares and its resources' tabs component never passes to `startRenderHooks()` or `endRenderHooks()`, so a constant here would compile and render nothing.

### The shell renders Filament's layout positions

`Layout` renders `panels::topbar.before` and `.after` around the topbar, `panels::layout.start` and `.end` at the edges of `.sy-pa-layout`, `panels::content.before` and `.after` around `<main>`, `panels::content.start` and `.end` inside it around the page, and `panels::footer` after `panels::content.after`, each where `layout/index.blade.php` renders it.
Every `Layout` position passes the `renderHookScopes` prop, the page's scopes, as `layout/index.blade.php` passes `$livewire?->getRenderHookScopes()`, and the topbar's two render only with the topbar, as Filament's do.
The Document's own positions are [routing.md](routing.md#the-document-is-six-region-blocks-around-its-render-hook-positions)'s.
The simple layout's positions are [simple-page.md](simple-page.md#the-simple-layout-renders-filaments-positions-around-its-strip-and-main)'s.

### The account half draws for a signed-in user, and a guest keeps the theme switcher

`UserMenu` reads the signed-in user through `CurrentUser` and the panel from the request.
For a signed-in user of a panel whose menu is on, it renders as [`SimpleUserMenu`](simple-page.md#the-simple-layouts-strip-holds-a-signed-in-users-live-menu-and-a-guests-ordinary-one), the menu's own live host, handing it its props and its caller's attributes, wherever it is drawn: in the topbar, the sidebar's footer, a simple page's strip or a template of the application's own ([semantics](#a-menu-action-runs-on-the-menus-own-live-root-under-its-panels-home-path-and-only-for-a-signed-in-user)); inside that host it draws the dropdown and reads its items from the host, the nearest action host on UX's component stack, as Blade's `$this` is Filament's Livewire host there.
For a signed-in user its trigger is the avatar in a button labelled `Open user menu`, or, in the sidebar's footer, the avatar and the user's name in a button labelled by the name, and its dropdown holds, in Filament's order, the profile header with the name, the items that sort below zero, the theme switcher and the items from zero up, Sign out last.
A guest keeps the trigger icon and the theme switcher alone, so a guest's menu on the login page is what it was before authentication.
No signed-in user's menu draws without its host, the login page's strip included ([authentication.md](authentication.md#the-login-pages-strip-holds-the-live-user-menu-whose-actions-answer-to-the-panels-rule)), so every item it lists, a link or an action, is one the host holds.
Pinned by the static topbar rendered for a signed-in user, which holds the menu's live root.
`userMenu(false)` hides the whole menu, in the topbar, the sidebar and the simple layout's strip, and `userMenu(position:)` moves it: the topbar and the sidebar draw it when their position is the panel's, which defaults to the topbar for a panel with one and the sidebar otherwise, and the simple layout's strip, which has no position, always holds it.
`UserAvatar` is the avatar image: the user's own `HasAvatar` URL, else the panel's default provider's, with the alt `Avatar of <name>`.

### The items are actions the live host mounts, in groups sorted by their sort

`userMenuItems()` takes Filament's `Action` items and closures returning one, keyed by the action's own name; `MenuItem` is `@deprecated` in Filament and is not ported.
A list of arrays is a list of groups, and a call with a flat list adds its items to the last group, so `userMenuItems([[$billing], [$help]])` makes two groups and a later `userMenuItems([$status])` joins `$help`'s.
An item that is neither, as in a list mixing items and groups, is refused with a `LogicException` naming its key, where Filament's typed closure fails with a `TypeError`, and a closure under any other key that returns no action is refused alike.
`getUserMenuItemGroups()` puts the profile item first in the first group and Sign out last in the last unless the application registered them, and `getUserMenuItems()` flattens the groups, drops the hidden items and orders the rest by their `sort()`, the profile at -1 and Sign out at `PHP_INT_MAX`.
The live host caches each visible item under its name, in the grouped look, and with more than one group draws each group's visible items from sort zero up as a list of its own after the theme switcher, as Filament's `getUserMenuItemGroupsAfterTheme()` does, while the items that sort below zero stay in one list before it.
An item that runs an action draws as an entry whose click mounts it on that host, a URL item as a link.
The `profile`, `account` and `logout` keys restyle a default item: a closure there receives it as `$action` and returns it changed, or an action of its own in its place, and one that returns null leaves the default.
The icons of the profile item and of Sign out are resolved when the item is built, under `USER_MENU_PROFILE_ITEM` and `USER_MENU_LOGOUT_BUTTON`.

### The profile item is the menu's header while it has no URL and no action

The profile item's label is the user's name, which `HasName::getSylamentName()` gives and a user without it takes from `getUserIdentifier()`, and it links to [the profile page](edit-profile.md) of a panel that offers one.
While the first item below zero has neither a URL nor an action, the profile item draws as the header Filament draws, with its pair of `USER_MENU_PROFILE_BEFORE` and `_AFTER` positions around it; with a URL, the profile page's or one the `profile` key gives, or an action, it draws as an entry of the first list with the pair around that.
The header reads `hasAction()`, which [the actions package ports](../actions/has-action.md) for it.
The header draws in gray whatever the item's `color()`, where Filament's `dropdown.header` takes the item's color, because support's `DropdownHeader` has no color yet ([dropdown.md](../support/dropdown.md#the-dropdown-header-has-no-color-until-a-caller-asks-for-one)), and this header is the caller that row waits for.
Pinned by a profile item the `profile` key gives an action, which draws as an entry mounting it on the menu's live root, with no header.

### A menu action runs on the menu's own live root under its panel's home path, and only for a signed-in user

`SimpleUserMenu` composes `HasActions` and `HasSchemas`, as Filament's `SimpleUserMenu` composes `InteractsWithActions` and `InteractsWithSchemas`, so an item's `->action()` closure runs on a live request of the menu, and an item's modal and its form open there.
The menu names `SylamentPanelsBundle::LIVE_ROUTE` and is stamped with its panel's home path, as [the global search](global-search.md#the-field-posts-under-its-panels-home-path) is, so it posts to `<home path>/_live/SylamentPanels:SimpleUserMenu/<action>` wherever it is drawn, and every menu action falls under the panel-wide `access_control` rule (`^/admin`), whichever page drew the menu: a user the panel's rule refuses meets its 403 from the menu a public page of the panel draws, and an admitted user runs the item there.
The host lists no schema of its own, since the only schemas it holds are its mounted actions'.
On every live request, before the host resolves the actions it holds mounted, `bootHasUserMenu()` caches the menu's visible actions under their names, as Filament's boot does, and only when a user is signed in and the panel has a user menu, so a guest's request finds no menu action to mount whatever name it sends.
A cached action is mounted only under the host's own [`getAction()` rules](../actions/has-actions.md#getaction-finds-an-action-by-its-method-and-mounts-it-only-under-its-own-name).
A hidden item is not drawn, because the host caches the visible items alone, and a request naming one runs nothing, which actions' own guard answers before the host's filter is reached: `CanBeDisabled::isDisabled()` counts a hidden action as disabled, and `mountAction()` refuses a disabled one.
The host caches a copy of each action ([diverges](#the-host-mounts-its-own-copy-of-each-action-the-panel-holds)).
The menu renders its action modals inside its own root, after the dropdown, as Filament's `livewire/simple-user-menu.blade.php` does, so a template that draws `<twig:SylamentPanels:UserMenu>`, an application's replacement of the whole topbar included, opens an item's confirmation with no modals tag of its own.
The root is a `<div>` drawn `display: contents`, so the dropdown lays out in the topbar's end, the sidebar's footer and the strip as the static menu does.
The menu keeps the props and the attributes it was drawn with across its own live requests, so it renders again where and as it was drawn.
Pinned by the render of a hidden item, which the menu leaves out, and by client replays of a signed-in user's menu props: the user's `mountAction` runs the item, a hidden item's name runs nothing by actions' guard, a guest replaying the same props runs nothing, and two mounts on one kernel, the first with arguments, show the second without them; by replays of an item asking for confirmation from the menu in the topbar, in the sidebar's footer and in a simple page's strip, each opening its modal inside the menu's root and running the item on `callMountedAction`; by the sidebar footer's menu, which keeps its placement and its trigger after a replay; and, on a gated panel's public page, by a refused user's replay of an item, which meets the panel's 403, by an admitted user's, which runs it, and by a guest's replay of an admitted user's menu, which meets the firewall's 401.

### The sign-out item posts the firewall's own logout form

Sign out is an `Action` named `logout` whose look is [`partials/UserMenu/Logout.html.twig`](../../../packages/panels/templates/partials/UserMenu/Logout.html.twig): the form `LogoutUrlGenerator::getLogoutForm()` gives for the request's firewall, its action, its fields and the CSRF field under the firewall's own token id, submitted by a dropdown item, so the logout is a `POST` carrying the firewall's token and the application's `logout:` configuration decides everything else.
Filament's logout item is `->url(Filament::getLogoutUrl())->postToUrl()`, a form carrying Laravel's session token; the port keeps the firewall's form, since Symfony has no application-wide token and `postToUrl()` is [not ported](../actions/can-open-url.md#post-to-url-support-is-not-ported), and sets the form's action as the item's URL, so a live request naming the item mounts nothing.
A firewall without `logout` hides the default item, because `FirewallConfig::getLogout()` is null there.
A closure under the `logout` key of `userMenuItems()` that changes the default item it receives restyles it (its label, icon, color, sort or visibility) and never gives it another target, since the look reads the firewall's form, not the item's URL.
An action of the application's own replaces Sign out, as in Filament: an `Action` named `logout` among the items, one a closure under another key returns, or one a closure under the key makes in place of the default it receives, is the application's sign-out, which for a panel that signs in elsewhere must end the application's session (a link straight to the identity provider's logout leaves the token stored; the firewall's `LogoutEvent` redirect to the provider is the safe shape), and draws as that action does, a link to its URL or an entry that mounts it, with no firewall form and whatever the firewall's `logout`.
An own sign-out that runs an `->action()` runs on [the menu's live root under the panel's home path](#a-menu-action-runs-on-the-menus-own-live-root-under-its-panels-home-path-and-only-for-a-signed-in-user), so a user the panel's rule refuses meets that rule there, the 403 or the firewall's sign-in, and is not signed out, where the default's form reaches the logout path through [a rule that admits it](authentication.md#a-user-the-panels-rule-refuses-signs-out-only-through-a-rule-that-admits-the-logout-path); a sign-out every signed-in user must reach is a link (`->url()`) to a path a rule admits them to.
The default item that its closure changed so it could not post that form, giving it another look (`->button()`, `->link()`, `->iconButton()`, `->grouped()`) or template, a URL of its own or an `->action()`, is refused with a `LogicException` when the menu's groups are built, at the menu's first render, rather than drawn as an entry that never signs anyone out, where Filament's `postToUrl()` carries a form on any look and to any URL; `postToUrl()` is [not ported](../actions/can-open-url.md#post-to-url-support-is-not-ported), so a sign-out with another look or target is an action of the application's own.
A confirmation the default item's closure asks for (`->requiresConfirmation()` under the key) is refused alike, since the form posts without mounting the item, so no modal ever opens, and the message names the logout item's restriction where actions' refusal of a confirmed link would suggest dropping its URL; one a broad `configureUsing()` spreads onto every action is left alone, which `isConfirmationRequiredByCaller()` tells apart.
The item's modal settings and `openUrlInNewTab()` do not apply to it either, since the form posts without mounting the item and names no target, as Filament's `postToUrl()` form names none; they are not refused, because nothing tells the key's own call from a broad `configureUsing()` that spreads them.
A clone of the default (`$action->getClone()`) that a closure returns is judged by what it carries, since it is another instance: one that keeps the default's look is held to the default's restriction, and one given another look still carries the default's URL, the firewall's logout path, which the next three sentences judge.
Any item named `logout` that links to its panel's own `auth.logout` route, by its path or by an absolute URL on the route's host, whatever its query, is refused with a `LogicException` naming the URL, since that route takes only a `POST` ([authentication.md](authentication.md#the-login-and-logout-routes-are-mounted-for-a-login-panel)), so the link's `GET` answers 405 and signs nobody out: a restyled clone of the default, and an application's action given `getLogoutUrl()`, the port of Filament's `->url(Filament::getLogoutUrl())` without the `postToUrl()` that made it post.
Any item named `logout` that links to the request firewall's logout path, the exact action of its logout form, while that form posts fields, the CSRF token `enable_csrf` adds, is refused alike with a `LogicException` naming the path, since a link sends no token and the firewall refuses the sign-out without it, whatever route the path names and whichever panel the firewall serves: a restyled clone of the default under a firewall whose `logout.path` names another route than its panel's `auth.logout`, on a panel without `login()` too, and an application's action given that path.
A link to a logout path whose form posts no field is not refused, since the route it names may take a `GET`, on which the firewall signs out.
Pinned by a button, a link, an icon button, the grouped look, a URL, a confirmation and an action given to the default item through the key, and a URL given to a clone of it, each refused with the message that names the restriction; by a restyled clone of the default and an application's action given the panel's logout URL, among the items or by a closure under another key, each refused as a link to the panel's logout route; by a clone of the default restyled as a button and as a link and an application's action given the firewall's logout path, behind a firewall whose `logout.path` names another route than the panel's, each refused as a link to the firewall's logout path; by an application's action that links to that route's path on another host and one that runs, each taken as the sign-out, and one a closure under another key returns, taken as the sign-out in place of the default; and by an action named `logout` among the items and another a closure under the key returns, each drawn as a link to its URL with no form.

### The topbar, the sidebar and the user menu render Filament's positions unscoped

`Topbar` renders `panels::topbar.start` first in the bar and `panels::topbar.end` last, after its end group, `panels::topbar.logo.before` and `.after` around the logo in its start group, and global search's pair around the search mount ([global-search.md](global-search.md#the-fields-render-hooks-sit-inside-the-live-root-and-around-the-topbar-mount)), where `livewire/topbar.blade.php` renders them.
`Sidebar` renders `panels::sidebar.start` first in its `<aside>`, `panels::sidebar.logo.before` and `.after` around the logo's container inside its header, `panels::sidebar.nav.start` and `.end` at the edges of the navigation landmark, and `panels::sidebar.footer` last, after the footer that holds the user menu on a panel without a topbar, where `livewire/sidebar.blade.php` renders them; Filament's footer also holds the database-notifications trigger, which waits with database notifications.
`UserMenu` renders `panels::user-menu.before` and `.after` around its dropdown, as `user-menu.blade.php` brackets its own, so they render wherever the menu does, in the topbar and in the simple shell's strip.
Each pair sits outside the block of the region it brackets (`topbar_logo`, `sidebar_logo`, `user_menu_dropdown`), and each start or end position inside its region's block at its edge (`sidebar_nav`), so an application overriding a region keeps every hook.
None of them passes scopes, as Filament's shell passes none, so only a hook registered without scopes renders in the shell, on the page GET and again on every refresh of [the live topbar or sidebar](#the-topbar-and-the-sidebar-are-live-on-a-page-of-the-panel-serving-them), whose live request boots the panel that registered it.

### The topbar's `end` slot sits inside its end group, and `panels::topbar.end` after it

`Topbar`'s `end` slot, which a caller fills with `<twig:block name="end">`, renders inside `.sy-pa-topbar-end` after global search and ahead of the user menu, a seam Filament's topbar does not have.
`panels::topbar.end` is Filament's position after that group, the last thing in the bar, and it is the route to the bar's end on a panel page, where the layout renders `Topbar` with no slot filled: a hook adds to the end without overriding the layout, and a `layout_topbar` override that fills the slot places markup inside the group instead.

### The topbar's user menu is teleported, because Safari clips what hangs below the bar

`Topbar` draws its `UserMenu` with `:teleport="true"`, as Filament's user menu teleports in its topbar position, so the open panel stays in place in the DOM and takes [the fixed strategy](../actions/action-group.md#dropdownteleport-is-a-positioning-strategy-not-a-dom-move-in-either-codebase).
The bar needs it: `.sy-pa-topbar-ctn` sets `overflow-x-clip`, which leaves the block axis alone by the specification, but Safari cuts an absolutely positioned panel just below the bar all the same.
Only the pixels its compositor draws show the cut: the panel's box, hit testing and WebKit's own snapshot, which paints in software, all answer with the whole panel, so check a change here in a real Safari window.
Whatever else opens out of the bar escapes the clip too: top navigation's groups are teleported, and global search's results, which stay absolute, carry Filament's `translateZ(0)` against [the same defect](https://github.com/filamentphp/filament/issues/8215).
The simple layout's strip clips nothing, so its menu keeps the absolute strategy, where Filament's teleports there too.

### A sidebar group's label is a disclosure only when the group is collapsible

`SidebarGroup` picks the tag (`{% set labelTag = collapsible ? 'button' : 'div' %}`) and nulls `type`, `aria-expanded`, `aria-controls` and the `sylament--panels--sidebar#toggleGroup` action on the non-collapsible arm, so a static group renders a plain labeled `<div>` with no disclosure semantics and no control to operate; only the collapsible arm gets the button, the `aria-expanded`/`aria-controls` pair pointing at `sy-pa-sidebar-group-items-<index>`, and the chevron icon.
Collapse state is markup only — the `sy-collapsed` class plus `data-group-label`, which the Stimulus controller reads and writes.

The chevron points **up** when the group is open and flips through `-rotate-180` when it collapses, which is Filament's pairing (`Heroicon::ChevronUp` plus `.fi-collapsed .fi-sidebar-group-collapse-btn { -rotate-180 }`).
A 180° turn is direction-symmetric, so the rule carries no `rtl:` arm.

### The shell's icons are overridable aliases

The group chevron, the topbar hamburger, the collapse and expand chevrons (`SIDEBAR_COLLAPSE_BUTTON`, `SIDEBAR_EXPAND_BUTTON`, which also names the hamburger of a panel without a topbar, as Filament's does), top navigation's group chevron (`TOPBAR_GROUP_TOGGLE_BUTTON`) and the user-menu trigger all read [`PanelsIconAlias`](../../../packages/panels/src/Twig/PanelsIconAlias.php) constants through `constant()` the way [Modal's close button](../../../packages/support/templates/components/Modal/index.html.twig) does, so an app swaps any of them under [`sylament.icons`](../support/icon-manager.md) without touching a template.
Every value drops Filament's `panels::` prefix ([rename](../renames.md)); the constant names are Filament's, except `USER_MENU_TRIGGER`, which Filament has no equivalent for.
The switcher's three glyphs read `SupportIconAlias`, and `PanelsIconAlias` keeps Filament's three `THEME_SWITCHER_*` constants with the same values ([theme-switcher.md](../support/theme-switcher.md#the-switcher-lives-in-support-under-code-less-classes)).

### The switcher renders behind Filament's gate, which the layouts hand down as props

`UserMenu` renders its switcher list only when its `hasThemeSwitcher` prop is true, and hands the switcher its `defaultThemeMode` prop, Filament's `hasDarkMode() && ! isDarkModeForced() && hasThemeSwitcher()` and `getDefaultThemeMode()`.
`Layout` computes both from its `panel` prop and passes them through `Topbar`'s props of the same names, the live topbar and sidebar compute them from their panel on every render, and `SimpleLayout` passes them to its strip's menu, the way [the brand settings thread down](#the-brand-settings-thread-down-as-props-where-filaments-blades-read-the-facade); a layout handed no panel, and a `UserMenu` rendered alone, show the switcher on the `system` default, Filament's defaults.
So the switcher follows the panel the layout was handed, which is also the panel a card builds for the demo's `PanelShellCard`, not merely the panel of the request.
A custom layout that renders `Topbar` or `UserMenu` itself passes both props from its `panel`, or the switcher renders on those defaults whatever the panel sets; [the layout contract](custom-pages.md#every-layout-takes-one-five-prop-contract) states the obligation.

### Layout assembles the panel's navigation once per render

`Layout` assembles `panel.getNavigation` once for the static shell, only when the panel has navigation, and hands it to the sidebar and to top navigation; a `panel?.getNavigation ?? []` would compile to two calls and run every navigation closure and badge query twice per page.
On a page of the panel serving it `Layout` assembles none: the live sidebar assembles the navigation once per render, and the live topbar once more only under top navigation, since each re-renders alone.
A `navigation()` builder closure runs five times for each GET of a page of the panel serving it, six under top navigation and four without a topbar: the [layout variant](#the-layout-variant-is-one-reading-of-the-panels-flags) is built once by the Document for its head script, once by `Layout` and once by each live component's mount, each evaluating the closure for `hasNavigation()`, as Filament's `hasNavigation()` evaluates it on every call, and the live sidebar's `getNavigation()` evaluates it once more, the live topbar's too under top navigation.
Each run builds the items the closure lists afresh, so a builder that lists a resource's items computes that resource's navigation badge, and any query behind it, on every run; a refresh of the live sidebar runs the closure once, for its `getNavigation()`, since its flags are frozen at mount.

### A sidebar item lists its children while it has no link, is current or holds the current one

As in Filament's `sidebar/item.blade.php`, an item draws its children when it has no URL, when it is the current page, or when one of its children is; a parent holding the current child is not itself current (no `aria-current`, no `sy-active`) and carries `sy-pa-sidebar-item-has-active-child-items` instead.
A child is a `SidebarItem` of its own, so its badge, attributes and active state render as a top-level item's do.
The stylesheet indents the child list and keeps an active parent's highlight on the parent's own link.
As in Filament, every child draws the grouped dot in its icon's place in the expanded sidebar, so a group with an icon never shows an item icon beside its own.
The dot carries Filament's connector line: `sy-pa-sidebar-item-grouped-border-part-not-first` above it on every item but the first of its list and `-not-last` below it on every item but the last, so the dots of a list read as one rail; the group's own items and a parent's children both take `first` and `last` from their loop, as in Filament.
A child's icon renders only in a sidebar that collapses to the rail, which shows it in the dot's place on the closed rail; the sub-navigation band, top navigation's drawer and a fully collapsible sidebar draw the dot alone.

### A navigation badge tooltip is the badge's native title

`SidebarItem` writes `getBadgeTooltip($badge)` into the badge's `title`, as support's `TabsItem` does, since the port has [no tooltip control](../support/has-tooltip.md#a-tooltip-renders-as-a-native-title-attribute); a `Markup` tooltip is flattened to its text through `sy_plain_text`, where Filament's Tippy tooltip would render the markup.

### A sidebar item prints its own attributes on its entry

An item's `extraAttributes()` print on its `<li>` after the attributes its caller passes, through `sy_attrs()`, so a class, a controller or an action is appended and any other attribute replaces the caller's.

### The layout variant is one reading of the panel's flags

An `@internal` [`LayoutVariant`](../../../packages/panels/src/Panel/LayoutVariant.php), which the panel's `@internal` `getLayoutVariant()` builds on each call, reads `hasNavigation()`, `hasTopbar()`, `hasTopNavigation()`, `isSidebarCollapsibleOnDesktop()` and `isSidebarFullyCollapsibleOnDesktop()` once and settles what they mean together, so the Document's head script and the layout's body classes cannot disagree.
Top navigation turns both collapse flags off, since its sidebar is the mobile drawer only, and the rail wins over the fully collapsible sidebar when a panel turns both on, as in Filament; a panel with its navigation off draws no sidebar, no drawer overlay, no drawer toggle and no `sidebar` controller, and its collapse flags are off too.
The variant reads the panel's flags only: the page's `hasTopbar` layout prop stays [`SimpleLayout`'s](custom-pages.md#every-layout-takes-one-five-prop-contract), as Filament's full layout reads only the panel.
A layout handed no panel draws the default shell: a topbar, an empty sidebar, no collapse.

### The variant classes are Filament's, and two are Sylament's own

`.sy-pa-body` carries `sy-pa-body-has-navigation`, `sy-pa-body-has-topbar`, `sy-pa-body-has-top-navigation`, `sy-pa-body-has-sidebar-collapsible-on-desktop` and `sy-pa-body-has-sidebar-fully-collapsible-on-desktop`, Filament's `fi-body-has-*` set, on the shell root where Filament puts them on `<body>`, whose attributes the Document owns.
The stored desktop state is `sy-pa-sidebar-collapsed` on `<html>`, a Sylament-own class where Filament keeps an Alpine store, because the head script writes it before `<body>` exists and a Turbo visit keeps `<html>`; every collapsed rule keys on it under `lg:`.
`sy-pa-sidebar-group-has-dropdown` marks a group that opens as a dropdown on the rail, another Sylament-own class standing in for Filament's `x-show` expression, and `sy-collapsible` marks a collapsible labeled group, Filament's `fi-collapsible`, which the head script selects.
The collapse buttons (`sy-pa-topbar-open-collapse-sidebar-btn`, `-close-`, their `sy-pa-sidebar-` pair), `sy-pa-topbar-nav-groups`, `sy-pa-topbar-item`, `sy-pa-sidebar-group-dropdown-trigger-btn`, `sy-pa-sidebar-item-grouped-border` with its `-part`, `-part-not-first` and `-part-not-last`, `sy-pa-sidebar-header-controls`, `sy-pa-sidebar-footer` and `sy-pa-layout-sidebar-toggle-btn` are Filament's names behind `sy-pa-`; `sy-pa-topbar-expand-sidebar-btn`, `sy-pa-layout-expand-sidebar-btn` and `sy-pa-topbar-nav-group`, the `<li>` holding a group's dropdown, are Sylament's own ([diverges](#a-fully-collapsed-sidebar-reopens-through-its-own-expand-button)).
Two sidebar hooks are renamed: Filament's `fi-sidebar-item-badge-ctn` is `sy-pa-sidebar-item-badge` and its `fi-sidebar-close-overlay` is `sy-pa-sidebar-overlay`, the sidebar's one scrim whichever way it closes.
`sy-pa-sidebar-group-chevron`, `sy-pa-sidebar-group-icon` and `sy-pa-sidebar-group-dropdown` are Sylament-only: the group button's chevron and icon, and the `Dropdown` a rail group opens.
Filament's `fi-sidebar-item-has-url`, `fi-sidebar-close-sidebar-btn` and `fi-sidebar-group-collapse-btn` have no counterpart: the port emits none of them, so a rule that selects one matches nothing.

### Without a topbar the sidebar carries the logo, global search and the user menu

On a panel with `topbar(false)`, `Layout` renders no topbar and none of its hooks, and a floating button opens the drawer below `lg`; the sidebar runs the full height, keeps its header with the logo on a wide screen, draws global search under the header (`sidebar_header_controls`) and the user menu in a footer (`sidebar_footer`), as Filament's sidebar does when its positions default away from the missing topbar.
Global search there renders without `panels::global-search.before` and `.after`, which only Filament's topbar renders.
The footer's user menu opens `top-start` and teleported, where Filament's opens `top-end` in place: a guest's trigger is an icon at the footer's start, so the panel aligns to it, and the fixed strategy keeps the rail and the drawer from clipping it.

### Top navigation draws labeled groups as dropdowns and loose items as links

Under `topNavigation()`, `Topbar` draws the navigation in a `topbar_navigation` list after the logo: a labeled group is a support `Dropdown` (`bottom-start`, teleported) whose trigger is a `TopbarItem` button with the group's icon, label and Filament's chevron, holding its items as `DropdownItem` links, one list per run of items and one per parent with its children, with each item's badge, badge tooltip, extra attributes and `aria-current`; an item of a group without a label is a `TopbarItem` link with its icon and a small badge.
The sidebar stays rendered as the mobile drawer only, hidden from `lg`.
`TopbarItem` is Filament's `topbar/item` with its props (`url`, `shouldOpenUrlInNewTab`, `active`, `icon`, `activeIcon`, `badge`, `badgeColor`, `badgeTooltip`), the label as a `label` prop where Filament takes the slot, and a `tag` prop (`li` by default) so a group's trigger renders inside the dropdown's trigger rather than as a second list entry; Filament nests its `<li>` trigger inside the dropdown's `<div>`.

### The rail shows icons titled by their labels, and a group with an icon as a dropdown

With the sidebar collapsed to the rail (`--sy-sidebar-collapsed-width`, `4.5rem` unless `collapsedSidebarWidth()` names one), an item shows its icon alone and keeps its label as screen-reader text, so the link keeps its name; group labels and badges are hidden, and an item without an icon in a labeled group shows Filament's grouped dot.
The `sidebar` controller writes each visible item's label into its `title` while the rail is collapsed and removes it otherwise, only when the value changes, since the port has [no tooltip control](../support/has-tooltip.md#a-tooltip-renders-as-a-native-title-attribute); a title shows on hover only, never on keyboard focus or touch, where Filament's Tippy tooltip shows on both.
The server writes no item `title`, because only the browser knows the stored rail state, as Filament's tooltip is the browser's alone too.
A labeled group with an icon becomes a support `Dropdown` on the rail, its trigger the group's icon named and titled by the group's label by the server, its panel headed by a `DropdownHeader` with the label and listing its items as top navigation does; its own item list is hidden there, while every other group's items stay as icons, a stored-collapsed group's included.

### The collapse and expand buttons are a pair with static `aria-expanded`, and focus moves to the counterpart

Filament's pair, `aria-controls="sy-pa-sidebar"` on both: the collapse button carries `aria-expanded="true"` and the expand button `"false"`, written by the server, and the stylesheet shows the one that applies, so no script has to keep the attribute true.
They sit at the topbar's start, or in the sidebar's header on a panel without a topbar; a fully collapsible sidebar has the collapse button only, and reopens through [its own expand button](#a-fully-collapsed-sidebar-reopens-through-its-own-expand-button).
`collapse()` and `expand()` store `sylament.panels.sidebar.desktopOpen` and toggle `sy-pa-sidebar-collapsed` on `<html>`, then focus the first rendered counterpart, so a keyboard user who collapses the sidebar lands on the button that reopens it.
The desktop state is apart from the mobile drawer's: the drawer is never stored, and a stored collapsed state never applies below `lg`.

### The sidebar's stored state is applied by a head script before the first paint

The Document includes [`partials/SidebarScript`](../../../packages/panels/templates/partials/SidebarScript/index.html.twig) after support's `ThemeScript`, nonced through the same `{% guard function csp_nonce %}`, with the variant's `isCollapsible` in its `data-collapsible`.
It sets `sy-pa-sidebar-collapsed` on `<html>` when the panel collapses its sidebar on a wide screen and the stored `sylament.panels.sidebar.desktopOpen` is `false`, and, only while `document.readyState` is `loading`, collapses each collapsible group of `#sy-pa-sidebar` named in `sylament.panels.sidebar.collapsedGroups` as the parser adds it, through a `MutationObserver` it disconnects on `DOMContentLoaded`; at 300 ms latency every painted frame shows the stored rail and group state, where without it the rail painted open and jumped.
A group's `aria-expanded` waits for the controller, which re-applies both states on every `connect()`, so a Turbo visit, which runs no head script again, shows them too.
The controller re-applies the stored groups and the rail's titles after every refresh of the live sidebar too, since the refresh morphs the server's markup over them ([assets.md](assets.md#the-sidebar-controller-re-applies-what-it-writes-after-every-morph-of-the-live-sidebar)).
Turbo de-duplicates the script by its markup with the nonce blanked, so it runs once per full load; when a flag closure answers differently on a later visit Turbo runs the new copy, which then only sets the `<html>` class, since the document is no longer loading.
Filament hides the sidebar and the content until Alpine starts instead, and seeds groups from an inline script after the navigation.

### The drawer closes on an item, on an unconsumed Escape and before Turbo caches the page

The mobile drawer closes when one of its items is clicked, as Filament's `isMobile && close()`, on an Escape no dropdown or modal already consumed (`defaultPrevented`), so one Escape closes the user menu inside the drawer and the next the drawer, and on `turbo:before-cache`, so neither a restored visit nor a bfcache back shows it open.
A closed drawer is `invisible` below `lg`, so its links leave the tab order and the accessibility tree while it is off-canvas, which Filament reaches through `inert`.

### The topbar and the sidebar are live on a page of the panel serving them

Filament's topbar and sidebar are the Livewire components `Livewire\Topbar` and `Livewire\Sidebar`, each with an exposed `refresh()` listening to `refresh-topbar` and `refresh-sidebar`.
Sylament's are the class-backed live components [`Twig\Components\Topbar`](../../../packages/panels/src/Twig/Components/Topbar.php) and [`Sidebar`](../../../packages/panels/src/Twig/Components/Sidebar.php), Filament's class names in the namespace `GlobalSearch` uses, registered as `SylamentPanels:LiveTopbar` and `SylamentPanels:LiveSidebar` because the anonymous templates own `SylamentPanels:Topbar` and `SylamentPanels:Sidebar`, the names an application overrides, and a class-backed component of the same name would shadow the template.
Each renders its anonymous template with the live root's attributes merged onto the attributes that template prints on its root, so the shell's markup on a page equals the static shell's apart from those attributes and the logo's home link, and every block, hook and override of the anonymous template applies to the live one.
`Layout` renders them only when its panel is the registered panel serving the request (`panel is same as(sy_current_panel())`); a hand-built panel, such as the demo's shell card, or a panel rendered outside its own routes draws the static shell, and the live components never fall back to the default panel, throwing when no panel serves the request.
They take no required prop: each derives its panel, the [layout variant](#the-layout-variant-is-one-reading-of-the-panels-flags)'s flags and the page's URI at mount from the request, whatever `panelId` or `pageUri` the caller passes, the flags frozen for the page's life as the body classes are, and the navigation, the brand, global search and the theme switcher on every render; the sidebar keeps `sy-pa-sidebar` as its id unless the caller passes another, since the topbar's drawer toggle, the collapse buttons and the head script name it.
A page refreshes them with `$this->emit('refresh-sidebar')` from an action or a live action, an action with `->dispatch('refresh-sidebar')`, and application JavaScript with `window.dispatchEvent(new CustomEvent('sy:refresh-sidebar'))` ([contract](#contract)), the topbar alike; each refresh is a live request of its own, and nothing re-renders without one.
Both name `SylamentPanelsBundle::LIVE_ROUTE` in their `#[AsLiveComponent]`, so a refresh posts under the path of the page that drew them, where that page's `access_control` rules hold for it ([routing.md](routing.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules)).
A layout of an application's own, or a `layout_topbar` or `layout_sidebar` override, renders `<twig:SylamentPanels:LiveTopbar />` and `<twig:SylamentPanels:LiveSidebar />` to keep the refresh, as a Filament custom layout renders `@livewire(filament()->getTopbarLivewireComponent())`; one rendering the anonymous tags gets the static shell, which no refresh reaches.
`Topbar`'s `end` slot is a seam of the static topbar only, because a live component cannot carry its caller's block across a re-render; inside the live topbar, the `panels::topbar.end` and `panels::global-search.after` hooks extend the bar.
The theme switcher's pressed state and an open dropdown survive a refresh only under an eager `live` controller, as the [theme switcher](../support/theme-switcher.md#the-switchers-pressed-state-is-client-only-and-survives-a-refresh-under-an-eager-live-controller) records.
A page Turbo restores from its cache shows its badges as they were when it was left, until its next refresh or load, because a restore fetches nothing.
Filament's `sidebarLivewireComponent()` and `topbarLivewireComponent()` are not ported: an application replaces either component by decorating its class, as every class-backed component is replaced ([diverges](panel.md#the-live-shells-components-are-replaced-by-decoration-not-by-a-setter)).

### A refresh renders in the request of the page it was rendered on

A refresh is a live request to the live route under the page's path, not to the page's own route, so a navigation item's active-state closure would read the live route and mark nothing active.
Around the render of a refresh, the [`@internal` trait](../../../packages/panels/src/Concerns/RendersShellInPageRequest.php) re-matches the page's URI, stored at mount, through the router, pushes that request on the `RequestStack`, and stamps the main request's `_route` and `_route_params` with the page's, restoring both in a `finally`, so a closure reading the current request or the main one answers for the page.
A query string the client rewrote after the page loaded is not seen, since the URI is the one the page was rendered with.
Filament reaches the same end through `original_request()`, a request it rebuilds from the page's path.
Because the refresh posts under the page's path, the page's own firewall restores the signed-in user for it, so the user menu's avatar, name and Sign out survive the refresh, the sign-out naming that firewall's logout.
The menu the refresh draws again is still [its own live host](#a-menu-action-runs-on-the-menus-own-live-root-under-its-panels-home-path-and-only-for-a-signed-in-user), stamped with its panel's home path and posting under it, whichever page's path the refresh posted under.
Pinned by a client replay of both refreshes, from the page's props, for a user signed in behind a firewall with a logout, the topbar's from the panel's home and from a page that is not its home.

### A live component in a shell hook takes a key of its own

A live component an application renders from a shell hook renders inside the live topbar or sidebar, so it is a live child of it, and UX matches it across a refresh by its id.
Give it a `key` unique on the page and free of dots: one template rendered at two hook positions without a key trades ids between them on a refresh and resets its state, and UX builds a `#id` selector from the key, so a dot in it fails the refresh.

## Divergences

### An override of the live topbar or sidebar prints the attributes on its one root

Filament's Livewire views wrap the shell in a `<div>` of their own, so an override of the inner view cannot lose the component's root.
Sylament adds no wrapper, which would break an application's direct-child CSS, so an override of `Topbar` or `Sidebar` must print `{{ attributes }}` on its one root element: without them the root never refreshes, and anything else at the root breaks the refresh in the browser or never updates.
After rendering, the live component parses its output with `\Dom\HTMLDocument` (panels requires `ext-dom`) and requires exactly one root element, whitespace and comments around it allowed, carrying `live` in `data-controller` and its own `data-live-name-value`; otherwise it throws a `Twig\Error\RuntimeError` with the override's source, so the error page shows the override, and the message `The "SylamentPanels:Sidebar" component cannot be refreshed by "SylamentPanels:LiveSidebar": its root <div> does not print the component's attributes. Render one root element that prints {{ attributes }}, and nothing but whitespace or comments around it ("<path>").`, the problem reading `it renders 2 root nodes (<aside>, <script>)` or `it renders no root element` for the other shapes.
The check runs always, at a fraction of a millisecond per render, and refuses trailing text too, which the browser would drop silently; an override that `{% extends '@!SylamentPanels/…' %}` and changes a block passes, since the shipped root keeps printing the attributes.

### Top navigation without a topbar is refused

`topNavigation()` with `topbar(false)` throws a `LogicException` naming both setters when the variant is read, because top navigation lives in the topbar: Filament renders it there only, hides its sidebar on a wide screen, and so leaves such a panel with no navigation at all.

### A group with an icon draws its items without icons wherever it opens as a dropdown

A group with an icon draws its items' icons nowhere when it opens as a dropdown, on the rail or under top navigation: not in its sidebar list, the drawer's included, and not in its dropdown, so a group's icon and its items' icons never sit side by side; elsewhere it throws Filament's `LogicException` ([navigation-group.md](navigation-group.md#a-group-with-an-icon-refuses-items-with-icons-of-their-own)).
Filament nulls them in the sidebar list only when the group opens as a rail dropdown, keeps them in both dropdowns, and throws for its top-navigation drawer.

### The rail's group dropdown opens to the end and flips to the start by collision

Filament places a rail group's dropdown `right-start`, or `left-start` when its `layout.direction` key reads `rtl`.
Sylament places it `right-start` always and lets the dropdown's `flip` middleware move it: on a right-to-left page the rail sits at the viewport's right edge, so there is no room to its right and the panel opens to its left.

### A fully collapsed sidebar reopens through its own expand button

Filament reopens a fully collapsed sidebar with the topbar's hamburger, which its store routes to the desktop state on a wide screen.
Sylament's hamburger toggles the mobile drawer alone, so a fully collapsible panel renders a second, `sy-pa-topbar-expand-sidebar-btn` (or `sy-pa-layout-expand-sidebar-btn` without a topbar), shown only on a wide screen while the sidebar is collapsed, and calling `expand()`.

### The shell is Turbo-indifferent and worker-safe

Two constraints the shell is built under, cheap to hold while the shell is small and expensive to retrofit once pages, panels and widgets hang off them.

**Turbo-indifferent.**
Stimulus carries the behavior: every behavior hangs off a controller's `connect()`, never `turbo:load`; the only head scripts are support's theme script and the [sidebar script](#the-sidebars-stored-state-is-applied-by-a-head-script-before-the-first-paint), both nonced, which apply stored state before the first paint and leave everything after it to the controllers.
A handler bound to first paint is dead in a Turbo-driven app from the second navigation on, which is why the sidebar script's observer works only while the document loads and the controller re-applies the same state on every visit; an inline script in the body is a CSP liability and unreachable from a re-rendered fragment.
The landmark ids the shell emits are stable — `sy-pa-sidebar`, `sy-pa-topbar`, `sy-pa-main` — so a swapped body reconnects to the same targets and the skip link keeps working.
Sidebar collapse state is restored from `localStorage` on `connect()` rather than preserved with `data-turbo-permanent`: the markup can be replaced wholesale and the state still survives, which `data-turbo-permanent` would only manage for the exact subtree it guards.
The whole of this holds whatever the panel's mode: [`spa()`](spa-mode.md) only decides whether Turbo Drive visits happen at all, and the shell is the same in both, a body the next visit replaces wholesale.
The skip link, and every other `href="#…"` the shell renders, carries `data-turbo="false"`: Turbo 8.0.23 makes a same-page fragment link a Drive visit, which would refetch the page and discard a dirty form's edits.
The attribute stops that visit, not the Back after the link, which is a Turbo restoration visit with no request: in a panel that is not `spa()` the [`spa` controller](spa-mode.md#a-panel-without-spa-makes-every-page-visit-a-full-load) reloads the page there, so a dirty form prompts, and in a `spa()` panel Back restores Turbo's snapshot of the same page and a dirty form silently loses its edits, part of [the recorded divergence on Back and Forward](spa-mode.md#back-and-forward-are-turbos).
The one `data-turbo-permanent` the shell prints is the [global search](global-search.md#the-search-field-is-permanent-under-spa-and-the-rest-of-the-topbar-end-is-not), in a `spa()` panel, because the field is the one piece of shell state that is not stored anywhere else.

**Worker-safe.**
No mutable static per-request state anywhere in the shell.
A long-running worker (FrankenPHP, RoadRunner, Swoole) reuses the PHP process across requests, so anything static that remembers *this* request leaks into the next one — a class of bug that never shows up under php-fpm and is close to undebuggable in production.
Request awareness reaches the navigation model through evaluated closures instead — `activeWhen(fn (RequestStack $requests) => …)` — whose services [the item hands in itself](navigation-item.md#the-item-hands-its-own-services-to-evaluated-closures), and the current-panel lookup is derived from the request the same way, never held in a stateful singleton ([the lookup](panel.md#the-current-panel-is-derived-from-the-request-not-stored-on-a-manager)).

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

Filament's topbar renders **two** icon buttons — a bars-3 opener under `x-show="! $store.sidebar.isOpen"` and an x-mark closer under `x-show="$store.sidebar.isOpen"`, each with its own icon alias ([`livewire/topbar.blade.php`](../../../vendor/filament/filament/resources/views/livewire/topbar.blade.php)).
Ours renders one `sy-pa-topbar-open-sidebar-btn` whose `toggle` action flips the state and whose `aria-expanded` the controller keeps in sync.
Two buttons swapped by a reactive expression is an Alpine shape; a static template would have to ship both and hide one with CSS, which buys a second glyph and a second alias for a control that already announces its state to assistive technology.
The visible delta is that the open drawer's control still shows a hamburger rather than an ×, and that `TOPBAR_CLOSE_SIDEBAR_BUTTON` has no port — it returns if the pair ever does.

### The logo links to the panel's `homeUrl()`, or home on a page of the panel serving it, and only when it renders something

The live topbar and sidebar hand the static `Topbar` and `Sidebar` a `homeUrl` prop, `getHomeUrl() ?? getUrl()` of their panel evaluated on every render, so a `homeUrl()` closure is read again on a refresh; both wrap their logo in `<a href="…">` with it, as Filament's blades wrap `filament()->getHomeUrl()`.
The live components render only for the registered panel serving the request ([semantics](#the-topbar-and-the-sidebar-are-live-on-a-page-of-the-panel-serving-them)), and only they fall back to `getUrl()`: the static shell `Layout` renders for any other panel passes that panel's own `getHomeUrl()` and leaves the logo unlinked when it is `null`, since a panel off its own routes has no root to fall back to, where Filament's `getHomeUrl()` falls back to the default panel's.
A custom layout rendering the static `Topbar` or `Sidebar` passes its own `homeUrl`.
The simple page's header draws its logo unlinked ([simple-page.md](simple-page.md#the-simple-headers-logo-is-no-link-as-filaments)).
A logo that renders nothing, on a panel with neither a logo nor a brand name, gets no link, because an empty link is a tab stop with no name; Filament's logo always renders, falling back to the application's name, which Sylament's panel has none of ([panel.md](panel.md#getbrandname-returns-null-where-filament-falls-back-to-the-app-name)).
The link is a plain `href`, where Filament's `generate_href_html()` adds `wire:navigate` for its SPA mode; in a `spa()` panel Turbo Drive takes the click as it takes any other link, and elsewhere it is a full load ([spa-mode.md](spa-mode.md#turbo-drive-navigates-every-link-in-a-spa-panel-so-no-component-renders-a-per-link-attribute)).

### The brand settings thread down as props where Filament's blades read the facade

`Layout`, or the live topbar and sidebar on every render, read `brandName`, `brandLogo`, `darkModeBrandLogo` and `brandLogoHeight` off the panel and hand them as props down the `Topbar`/`Sidebar` → `Logo` chain, where Filament's `logo.blade.php` reads the `filament()` facade in place; a `Layout` handed no panel renders no brand, no navigation and no search.
`Logo` is rendered twice — in the topbar start and in the sidebar's own mobile header — and keeps `logo.blade.php`'s three arms: a `Markup` logo renders raw inside a `<div class="sy-pa-logo">` (Blade's `$logo instanceof Htmlable`, through support's `sy_markup` Twig test), a string one as an `<img>`, and with neither the brand name falls back as a `<span>`, rendering nothing at all when the panel has no brand name either.
The `<img>` alt is the `layout.logo.alt` message, `{name} logo`, trimmed so a panel with no brand name reads `logo`, where Filament passes `:name logo` the name untrimmed; a `Markup` brand name goes in as its text (`sy_plain_text`), where Filament's stringifies to its markup.
When `darkModeBrandLogo()` is set both renditions render, `sy-pa-logo-light` and `sy-pa-logo-dark` — Filament's `fi-logo-light`/`fi-logo-dark` pair, CSS-toggled, and with only `darkModeBrandLogo()` set light mode shows the brand name, as Filament's does.
A string logo's `<img>` `src` goes through `asset()` unless it is a `data:` URI, as `favicon()` does ([panel.md](panel.md#the-document-prints-the-panels-favicon-fonts-and-sidebar-width-in-its-head)), where Filament prints it as written: a provider has no `asset()` helper to call itself, so an AssetMapper logical path such as `images/logo.svg` reaches the page at its versioned URL, and an absolute URL or a root-relative path stays as it is.

### The shell's fixed texts are catalogue keys

Every fixed text the layout, the topbar, the sidebar, the user menu and the global search render is a `'<key>'|trans(domain: 'sylament-panels')` call, with Filament's key path in the catalogue's shape where Filament has one ([panel.md](panel.md#the-catalogue-is-found-by-the-bundles-translations-directory-and-holds-the-texts-panels-renders) lists the keys whose English differs).
The skip link reads one key in both shells, the drawer's one toggle button reads [a port-added key](panel.md#the-catalogue-is-found-by-the-bundles-translations-directory-and-holds-the-texts-panels-renders), and the collapse and expand buttons read Filament's `layout.actions.sidebar.collapse.label` and `.expand.label`.

### The topbar and the sidebar host no actions: the user menu is its own host

Filament's `Livewire\Topbar` and `Livewire\Sidebar` compose `HasUserMenu` with `InteractsWithActions`, so the menu drawn in either runs its items' actions on it, and render the modals at their end; its `SimpleUserMenu` hosts the menu of the simple layout alone.
Sylament's live topbar and sidebar compose neither and render no modals, and `SimpleUserMenu` hosts the menu wherever it is drawn ([semantics](#a-menu-action-runs-on-the-menus-own-live-root-under-its-panels-home-path-and-only-for-a-signed-in-user)).
A shell's live request posts under the path of the page that drew it, so a menu action hosted there would answer to that page's `access_control` rule: on a public page of a gated panel, a user the panel refuses would run the panel's menu actions.
The menu's own host posts under its panel's home path, so every menu action answers to the panel-wide rule wherever the menu is drawn, while the shell's refresh keeps its page's path and rule.
A `mountAction` replayed on the live topbar or sidebar finds no action to run.
Pinned by a refused user's replay of a menu item on the live topbar and sidebar of a gated panel's public page, which runs nothing.

### The host mounts its own copy of each action the panel holds

Filament's host caches the very `Action` instances the panel holds; ours caches a copy of each, made once per request so the flat list and the groups after the theme switcher share it.
A panel outlives its request in a long-running worker (FrankenPHP, RoadRunner, Swoole), and mounting merges a request's arguments into the action and binds its record, data and status, so the panel's own instance would carry them into the next request, another user's included.
The copy is as shallow as `getClone()`: an action the item holds as an object, such as a modal action registered as an instance rather than built by a closure, is still the panel's, and a mount of it keeps its state on that shared object.

### The sidebar trigger has no chevron

Filament's sidebar trigger ends in a chevron under `USER_MENU_TOGGLE_BUTTON`; ours shows the avatar and the name alone, and the alias is not ported.

### `USER_MENU_TRIGGER` is an addition, not a rename

Every other value in [`PanelsIconAlias`](../../../packages/panels/src/Twig/PanelsIconAlias.php) is a Filament constant with its `panels::` prefix dropped ([rename](../renames.md)).
This one has no Filament counterpart at all: v5's user-menu trigger is an `<x-filament::avatar>`, an image, so there is no icon slot to alias and its `USER_MENU_TOGGLE_BUTTON` names the *sidebar* variant's chevron instead.
Ours renders an `IconButton` holding `heroicons:user-circle` as a stand-in for a guest's missing avatar, sized to the avatar's 32px by a `user-menu.css` rule rather than the icon-button default's 20px, and the alias exists so an application can swap that stand-in without waiting for the avatar.
It is therefore surface a migrating user cannot have been using; it now draws for a guest only, because a signed-in user's trigger is the avatar.
