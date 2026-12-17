---
description: 'The panel definition a provider configures, the provider contract, the registry that collects panels, the current-panel lookup and the bundle wiring.'
ports:
  - vendor/filament/filament/src/Panel.php
  - vendor/filament/filament/src/Panel/Concerns/HasAssets.php
  - vendor/filament/filament/src/Panel/Concerns/HasBrandLogo.php
  - vendor/filament/filament/src/Panel/Concerns/HasBrandName.php
  - vendor/filament/filament/src/Panel/Concerns/HasBreadcrumbs.php
  - vendor/filament/filament/src/Panel/Concerns/HasColors.php
  - vendor/filament/filament/src/Panel/Concerns/HasDarkMode.php
  - vendor/filament/filament/src/Panel/Concerns/HasFavicon.php
  - vendor/filament/filament/src/Panel/Concerns/HasFont.php
  - vendor/filament/filament/src/Panel/Concerns/HasIcons.php
  - vendor/filament/filament/src/Panel/Concerns/HasId.php
  - vendor/filament/filament/src/Panel/Concerns/HasNavigation.php
  - vendor/filament/filament/src/Navigation/NavigationBuilder.php
  - vendor/filament/filament/src/Navigation/NavigationManager.php
  - vendor/filament/filament/src/Panel/Concerns/HasRenderHooks.php
  - vendor/filament/filament/src/Panel/Concerns/HasSidebar.php
  - vendor/filament/filament/src/Panel/Concerns/HasTheme.php
  - vendor/filament/filament/src/Panel/Concerns/HasTopbar.php
  - vendor/filament/filament/src/Panel/Concerns/HasTopNavigation.php
  - vendor/filament/filament/src/FontProviders/
  - vendor/filament/filament/src/Enums/ThemeMode.php
  - vendor/filament/filament/src/PanelProvider.php
  - vendor/filament/filament/src/PanelRegistry.php
  - vendor/filament/filament/src/FilamentManager.php
  - vendor/filament/filament/src/FilamentServiceProvider.php
  - vendor/filament/filament/src/Http/Middleware/SetUpPanel.php
owns:
  - packages/panels/src/CurrentPanel.php
  - packages/panels/src/CurrentPanelOverrides.php
  - packages/panels/src/Enums/ThemeMode.php
  - packages/panels/src/Exceptions/NoDefaultPanelSetException.php
  - packages/panels/src/FontProviders/
  - packages/panels/src/Icons/PanelIconFinder.php
  - packages/panels/src/Navigation/NavigationBuilder.php
  - packages/panels/src/Panel.php
  - packages/panels/src/Panel/Concerns/HasAssets.php
  - packages/panels/src/Panel/Concerns/HasBrandLogo.php
  - packages/panels/src/Panel/Concerns/HasBrandName.php
  - packages/panels/src/Panel/Concerns/HasBreadcrumbs.php
  - packages/panels/src/Panel/Concerns/HasColors.php
  - packages/panels/src/Panel/Concerns/HasDarkMode.php
  - packages/panels/src/Panel/Concerns/HasFavicon.php
  - packages/panels/src/Panel/Concerns/HasFont.php
  - packages/panels/src/Panel/Concerns/HasIcons.php
  - packages/panels/src/Panel/Concerns/HasId.php
  - packages/panels/src/Panel/Concerns/HasImportmap.php
  - packages/panels/src/Panel/Concerns/HasNavigation.php
  - packages/panels/src/Panel/Concerns/HasRenderHooks.php
  - packages/panels/src/Panel/Concerns/HasSidebar.php
  - packages/panels/src/Panel/Concerns/HasTheme.php
  - packages/panels/src/Panel/Concerns/HasTopNavigation.php
  - packages/panels/src/Panel/Concerns/HasTopbar.php
  - packages/panels/src/PanelProvider.php
  - packages/panels/src/PanelRegistry.php
  - packages/panels/src/SylamentPanelsBundle.php
  - packages/panels/src/Twig/Extension/PanelExtension.php
---
# Panel (panels)

`Sylament\Panels\Panel` is the definition a [`PanelProvider`](../../../packages/panels/src/PanelProvider.php) configures; [`PanelRegistry`](../../../packages/panels/src/PanelRegistry.php) collects the panels and [`CurrentPanel`](../../../packages/panels/src/CurrentPanel.php) finds the one serving the request.
A trait whose code another file explains is documented there: [`HasComponents`](discovery.md), [`HasGlobalSearch`](global-search.md), [`HasMaxContentWidth`](simple-page.md#the-width-resolution-is-one-ladder-in-the-controller), [`HasPlugins`](plugins.md), [`HasRoutes`](routing.md), [`HasSpaMode`](spa-mode.md), [`HasSubNavigation`](has-sub-navigation.md) and [`HasUnsavedChangesAlerts`](unsaved-changes-alert.md).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Panel::make()`](../../../packages/panels/src/Panel.php) | [`Panel::make()`](../../../vendor/filament/filament/src/Panel.php) | done | — | [semantics](#a-panelconfigureusing-closure-runs-inside-id) · [semantics](#a-decorated-panel-replaces-every-panel) |
| [`default()` / `isDefault()`](../../../packages/panels/src/Panel.php) | the same pair | done | — | — |
| [`boot()` / `bootUsing()`](../../../packages/panels/src/Panel.php) | [`Panel::boot()` / `bootUsing()`](../../../vendor/filament/filament/src/Panel.php) | done | — | [semantics](#the-current-panel-boots-once-per-request-before-the-page-is-built) · [diverges](#only-plugins-register-at-runtime-and-boot-runs-the-plugins-boot-then-its-callbacks) · [plugins.md](plugins.md#plugins-boot-before-the-panels-callbacks-once-per-request) |
| A per-panel locale, set by a `bootUsing()` callback on `LocaleSwitcher` and the main request | no Filament counterpart: a Filament panel has no locale setter | done | — | [semantics](#a-panel-takes-its-own-locale-from-a-boot-callback-on-the-switcher-and-the-main-request) · [semantics](#an-applications-own-live-component-in-a-panel-page-carries-the-panel-through-its-live-requests) |
| `register()` | `Panel::register()` | skipped | — | [diverges](#only-plugins-register-at-runtime-and-boot-runs-the-plugins-boot-then-its-callbacks) |
| [`HasId`](../../../packages/panels/src/Panel/Concerns/HasId.php): `id()` / `getId()` | [`Panel/Concerns/HasId.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasId.php) | done | — | [semantics](#a-panelconfigureusing-closure-runs-inside-id) |
| [`HasNavigation`](../../../packages/panels/src/Panel/Concerns/HasNavigation.php): `navigationGroups()`, an enum class among them, / `navigationItems()` / their getters / `getNavigation()` | [`Panel/Concerns/HasNavigation.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasNavigation.php) and [`NavigationManager.php`](../../../vendor/filament/filament/src/Navigation/NavigationManager.php) | done | — | [semantics](#getnavigation-merges-every-source-before-it-sorts-and-buckets) · [diverges](#navigation-is-assembled-on-the-panel-not-by-a-navigationmanager) · [diverges](#the-brand-name-and-a-registered-navigation-group-may-be-messages) · [diverges](#resource-navigation-is-pulled-through-the-registry-not-pushed-by-the-resource) · [semantics](#a-new-built-panel-cannot-assemble-resource-navigation) · [diverges](#groups-follow-their-registration-then-enum-cases-in-case-order-then-the-remaining-names) · [diverges](#a-name-and-an-enum-case-of-that-name-stay-two-groups) · [diverges](#a-child-whose-parent-its-group-does-not-hold-and-a-registered-group-that-holds-items-are-refused) |
| [`HasNavigation`](../../../packages/panels/src/Panel/Concerns/HasNavigation.php): `navigation()` / `buildNavigation()` / `hasNavigation()` / `hasNavigationBuilder()`, and [`NavigationBuilder`](../../../packages/panels/src/Navigation/NavigationBuilder.php) | [`Panel/Concerns/HasNavigation.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasNavigation.php) and [`Navigation/NavigationBuilder.php`](../../../vendor/filament/filament/src/Navigation/NavigationBuilder.php) | done | — | [semantics](#the-navigation-builder-replaces-the-derived-navigation-built-once-per-assembly) · [semantics](#a-page-or-resource-you-do-not-own-is-tweaked-by-its-setters-the-builder-or-a-decorator) · [diverges](#the-builder-filters-a-clone-of-each-group-it-was-given) |
| `NavigationBuilder::when()` / `unless()` | Laravel's `Conditionable` on [`NavigationBuilder.php`](../../../vendor/filament/filament/src/Navigation/NavigationBuilder.php) | todo | — | [detail](#navigationbuilderwhen-waits-on-a-conditionable-port) |
| [`HasSidebar`](../../../packages/panels/src/Panel/Concerns/HasSidebar.php): `collapsibleNavigationGroups()` / `hasCollapsibleNavigationGroups()` | [`Panel/Concerns/HasSidebar.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasSidebar.php) | done | — | [navigation-group.md](navigation-group.md) |
| [`HasSidebar`](../../../packages/panels/src/Panel/Concerns/HasSidebar.php): `sidebarWidth()` / `getSidebarWidth()` | [`Panel/Concerns/HasSidebar.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasSidebar.php) | done | — | [semantics](#the-document-prints-the-panels-favicon-fonts-and-sidebar-width-in-its-head) · [diverges](#the-sidebar-is-18rem-wide-by-default-where-filaments-is-20rem) |
| [`HasSidebar`](../../../packages/panels/src/Panel/Concerns/HasSidebar.php): `sidebarCollapsibleOnDesktop()` / `sidebarFullyCollapsibleOnDesktop()` / `collapsedSidebarWidth()` / `isSidebarCollapsibleOnDesktop()` / `isSidebarFullyCollapsibleOnDesktop()` / `getCollapsedSidebarWidth()` | [`Panel/Concerns/HasSidebar.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasSidebar.php) | done | — | [layout-templates.md](layout-templates.md#the-layout-variant-is-one-reading-of-the-panels-flags) · [layout-templates.md](layout-templates.md#the-rail-shows-icons-titled-by-their-labels-and-a-group-with-an-icon-as-a-dropdown) · [semantics](#the-document-prints-the-panels-favicon-fonts-and-sidebar-width-in-its-head) |
| `sidebarLivewireComponent()` / `getSidebarLivewireComponent()` | [`Panel/Concerns/HasSidebar.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasSidebar.php) | skipped | — | [diverges](#the-live-shells-components-are-replaced-by-decoration-not-by-a-setter) |
| [`HasTopbar`](../../../packages/panels/src/Panel/Concerns/HasTopbar.php): `topbar()` / `hasTopbar()` | [`Panel/Concerns/HasTopbar.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasTopbar.php) | done | — | [layout-templates.md](layout-templates.md#without-a-topbar-the-sidebar-carries-the-logo-global-search-and-the-user-menu) · [layout-templates.md](layout-templates.md#top-navigation-without-a-topbar-is-refused) |
| `topbarLivewireComponent()` / `getTopbarLivewireComponent()` | [`Panel/Concerns/HasTopbar.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasTopbar.php) | skipped | — | [diverges](#the-live-shells-components-are-replaced-by-decoration-not-by-a-setter) |
| [`HasTopNavigation`](../../../packages/panels/src/Panel/Concerns/HasTopNavigation.php): `topNavigation()` / `hasTopNavigation()` | [`Panel/Concerns/HasTopNavigation.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasTopNavigation.php) | done | — | [layout-templates.md](layout-templates.md#top-navigation-draws-labeled-groups-as-dropdowns-and-loose-items-as-links) |
| [`HasRenderHooks`](../../../packages/panels/src/Panel/Concerns/HasRenderHooks.php): `renderHook()` | [`Panel/Concerns/HasRenderHooks.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasRenderHooks.php) | done | — | [semantics](#a-panels-hooks-render-wherever-it-is-the-current-panel) · [diverges](#panel-hooks-stay-on-the-panel-not-pushed-at-boot) |
| [`HasBrandName`](../../../packages/panels/src/Panel/Concerns/HasBrandName.php) | [`Panel/Concerns/HasBrandName.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasBrandName.php) | done | — | [diverges](#getbrandname-returns-null-where-filament-falls-back-to-the-app-name) · [diverges](#the-brand-name-and-a-registered-navigation-group-may-be-messages) |
| [`HasBrandLogo`](../../../packages/panels/src/Panel/Concerns/HasBrandLogo.php) | [`Panel/Concerns/HasBrandLogo.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasBrandLogo.php) | done | — | [layout-templates.md](layout-templates.md) · [semantics](#a-logo-may-be-a-template-rendered-once-per-request) |
| [`HasDarkMode`](../../../packages/panels/src/Panel/Concerns/HasDarkMode.php): `darkMode()` / `themeSwitcher()` / `hasDarkMode()` / `isDarkModeForced()` / `hasThemeSwitcher()`; [`HasTheme`](../../../packages/panels/src/Panel/Concerns/HasTheme.php): `defaultThemeMode()` / `getDefaultThemeMode()`, over the [`ThemeMode`](../../../packages/panels/src/Enums/ThemeMode.php) enum | [`Panel/Concerns/HasDarkMode.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasDarkMode.php), [`Panel/Concerns/HasTheme.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasTheme.php), [`Enums/ThemeMode.php`](../../../vendor/filament/filament/src/Enums/ThemeMode.php) | done | — | [semantics](#a-panels-dark-mode-settings-reach-html-the-first-paint-script-and-the-switcher) · [theme-switcher.md](../support/theme-switcher.md#nothing-writes-the-stored-choice-at-load) |
| [`HasTheme`](../../../packages/panels/src/Panel/Concerns/HasTheme.php): `theme(string\|Theme $theme)` / `getTheme(): Theme` | [`Panel/Concerns/HasTheme.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasTheme.php) | done | — | [diverges](#a-panels-theme-replaces-sylaments-sheet) |
| [`getDefaultTheme()`](../../../packages/panels/src/Panel/Concerns/HasTheme.php) | [`Panel/Concerns/HasTheme.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasTheme.php) | done | — | [diverges](#a-panels-theme-replaces-sylaments-sheet) |
| [`HasAssets`](../../../packages/panels/src/Panel/Concerns/HasAssets.php): `assets(array $assets, string $package = 'app')` / `getAssets()` | [`Panel/Concerns/HasAssets.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasAssets.php) | done | — | [semantics](#getassets-groups-the-sheets-by-package-each-package-where-it-was-first-named) · [diverges](#assets-refuses-a-theme-and-any-asset-that-is-no-stylesheet) · [diverges](#a-plugins-sheet-prints-after-the-theme-where-filament-prints-plugin-styles-before-it) · [assets.md](../support/assets.md) |
| `HasAssets`: `registerAssets()` | [`Panel/Concerns/HasAssets.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasAssets.php) | skipped | — | [diverges](#a-panels-sheets-are-a-panel-value-the-document-reads-at-render) |
| `viteTheme()` / `getViteTheme()` | [`Panel/Concerns/HasTheme.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasTheme.php) | skipped | — | [diverges](#a-panels-theme-replaces-sylaments-sheet) |
| [`HasImportmap`](../../../packages/panels/src/Panel/Concerns/HasImportmap.php): `importmap()` / `getImportmapEntrypoints()` | — (Sylament addition) | done | — | [semantics](#a-panel-page-loads-the-panels-own-entries-never-the-applications-app) |
| [`HasFavicon`](../../../packages/panels/src/Panel/Concerns/HasFavicon.php): `favicon()` / `getFavicon()` | [`Panel/Concerns/HasFavicon.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasFavicon.php) | done | — | [semantics](#the-document-prints-the-panels-favicon-fonts-and-sidebar-width-in-its-head) |
| [`HasFont`](../../../packages/panels/src/Panel/Concerns/HasFont.php): `font()` / `monoFont()` / `serifFont()` and their getters | [`Panel/Concerns/HasFont.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasFont.php) | in progress | — | [detail](#the-default-inter-preload-goes-unused-in-chromium-which-fetches-the-font-a-second-time) · [semantics](#the-document-prints-the-panels-favicon-fonts-and-sidebar-width-in-its-head) · [diverges](#the-default-font-preload-is-an-assetmapper-path) |
| [Font providers](../../../packages/panels/src/FontProviders): `FontProvider`, `BunnyFontProvider`, `GoogleFontProvider`, `LocalFontProvider` | [`FontProviders/`](../../../vendor/filament/filament/src/FontProviders) | done | — | [semantics](#the-document-prints-the-panels-favicon-fonts-and-sidebar-width-in-its-head) |
| `hasDarkModeForced()` | [`Panel/Concerns/HasDarkMode.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasDarkMode.php) | skipped | — | [deprecated for `isDarkModeForced()`](../README.md#statuses) |
| [`HasBreadcrumbs`](../../../packages/panels/src/Panel/Concerns/HasBreadcrumbs.php): `breadcrumbs(bool\|Closure $condition = true)` / `hasBreadcrumbs()` | [`Panel/Concerns/HasBreadcrumbs.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasBreadcrumbs.php) | done | — | [custom-pages.md](custom-pages.md#a-panel-without-breadcrumbs-renders-none-on-its-pages) |
| `breadcrumbs(hasNavigationHierarchy:)` / `hasNavigationHierarchyInBreadcrumbs()` | [`Panel/Concerns/HasBreadcrumbs.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasBreadcrumbs.php) | todo | — | [page.md](page.md#the-navigation-hierarchy-breadcrumbs-wait-on-the-panels-breadcrumb-settings) |
| [`HasColors`](../../../packages/panels/src/Panel/Concerns/HasColors.php): `colors()` / `getColors()` | [`Panel/Concerns/HasColors.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasColors.php) | done | — | [semantics](#a-panels-colors-and-icons-layer-over-the-app-wide-ones-for-its-own-requests) · [semantics](#an-applications-own-live-component-in-a-panel-page-carries-the-panel-through-its-live-requests) |
| [`HasIcons`](../../../packages/panels/src/Panel/Concerns/HasIcons.php): `icons()` / `getIcons()` | [`Panel/Concerns/HasIcons.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasIcons.php) | done | — | [semantics](#a-panels-colors-and-icons-layer-over-the-app-wide-ones-for-its-own-requests) · [semantics](#an-applications-own-live-component-in-a-panel-page-carries-the-panel-through-its-live-requests) · [diverges](#icons-keeps-an-alias-as-written) · [diverges](#icons-takes-a-template-rendered-whenever-the-map-is-read) |
| [`PanelIconFinder`](../../../packages/panels/src/Icons/PanelIconFinder.php): every panel's `icons()` values for `ux:icons:lock` | no Filament counterpart | done | — | [icon-manager.md](../support/icon-manager.md#the-icon-lock-sees-every-icon-sylament-names) |
| The other `Panel/Concerns` traits no Sylament code composes: tenancy and the rest | [`Panel/Concerns/`](../../../vendor/filament/filament/src/Panel/Concerns) | todo | — | — |

## Surface — PanelProvider

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`panel()`](../../../packages/panels/src/PanelProvider.php) | [`PanelProvider::panel()`](../../../vendor/filament/filament/src/PanelProvider.php) | done | — | [diverges](#panels-are-collected-from-tagged-providers-not-registered-imperatively) |
| `register()` | `PanelProvider::register()` | skipped | — | [diverges](#panels-are-collected-from-tagged-providers-not-registered-imperatively) |

## Surface — PanelRegistry

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`all()`](../../../packages/panels/src/PanelRegistry.php) | [`PanelRegistry::all()`](../../../vendor/filament/filament/src/PanelRegistry.php) | done | — | [diverges](#panels-are-collected-from-tagged-providers-not-registered-imperatively) · [diverges](#panelregistrypanels-is-a-private-memo-where-filaments-is-a-public-array) · [plugins.md](plugins.md#the-panels-refuse-to-be-read-while-they-are-built) |
| [`get()`](../../../packages/panels/src/PanelRegistry.php) | `PanelRegistry::get()` | done | — | [diverges](#panelregistryget-has-no-fuzzy-arm) |
| [`getDefault()`](../../../packages/panels/src/PanelRegistry.php) | `PanelRegistry::getDefault()` | done | — | — |
| [`getProviderClass()`](../../../packages/panels/src/PanelRegistry.php) | no Filament counterpart | done | — | [routing.md](routing.md#panelrouteloader-mounts-the-whole-panel-surface-in-one-pass-over-the-panel-registry) |
| `register()` | `PanelRegistry::register()` | skipped | — | [diverges](#panels-are-collected-from-tagged-providers-not-registered-imperatively) |

## Surface — CurrentPanel

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`CurrentPanel::get()`](../../../packages/panels/src/CurrentPanel.php) | [`FilamentManager`](../../../vendor/filament/filament/src/FilamentManager.php)'s current panel and [`SetUpPanel`](../../../vendor/filament/filament/src/Http/Middleware/SetUpPanel.php) | done | — | [diverges](#the-current-panel-is-derived-from-the-request-not-stored-on-a-manager) |
| [`CurrentPanel::boot()`](../../../packages/panels/src/CurrentPanel.php) | `FilamentManager::bootCurrentPanel()` | done | — | [semantics](#the-current-panel-boots-once-per-request-before-the-page-is-built) |
| `getCurrentOrDefaultPanel()` | `FilamentManager::getCurrentOrDefaultPanel()` | skipped | — | [diverges](#the-current-panel-is-derived-from-the-request-not-stored-on-a-manager) |
| [`sy_current_panel()`](../../../packages/panels/src/Twig/Extension/PanelExtension.php) | `filament()` in Filament's Blade views | done | — | [diverges](#a-template-reads-its-panel-through-sy_current_panel-not-a-global-helper) |
| [`sy_current_page_path()`](../../../packages/panels/src/Twig/Extension/PanelExtension.php) | no Filament counterpart: Livewire's updates post to one route whatever page drew them | done | — | [routing.md](routing.md#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules) |
| [`sy_current_user()`](../../../packages/panels/src/Twig/Extension/PanelExtension.php), [`sy_user_name()`](../../../packages/panels/src/Twig/Extension/PanelExtension.php), [`sy_user_avatar_url()`](../../../packages/panels/src/Twig/Extension/PanelExtension.php) | `filament()->auth()->user()`, `filament()->getUserName()` and `filament()->getUserAvatarUrl()` in Filament's Blade views | done | — | [authentication.md](authentication.md#surface) |
| [`sy_logout_form()`](../../../packages/panels/src/Twig/Extension/PanelExtension.php) | `filament()->getLogoutUrl()` in the user menu's Blade view | done | — | [authentication.md](authentication.md#the-logout-url-answers-null-for-a-panel-without-a-login) |
| _rest not audited yet_ | — | — | — | — |

## Surface — SylamentPanelsBundle

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`SylamentPanelsBundle`](../../../packages/panels/src/SylamentPanelsBundle.php): autoconfiguration tags, compiler passes, services and the `@sylament/panels` AssetMapper path | [`FilamentServiceProvider.php`](../../../vendor/filament/filament/src/FilamentServiceProvider.php) | done | — | [diverges](#panels-are-collected-from-tagged-providers-not-registered-imperatively) |
| [`make:sylament-panel`, `-resource`, `-page`, `-relation-manager` and `-theme`, registered behind `hasKernelBundle()`](../../../packages/panels/src/SylamentPanelsBundle.php) | [`FilamentServiceProvider.php`](../../../vendor/filament/filament/src/FilamentServiceProvider.php) — `hasCommands()` | done | — | [makers.md](makers.md) |
| `MakeClusterCommand`, `MakeUserCommand`, `CacheComponentsCommand` and `ClearCachedComponentsCommand` | [`FilamentServiceProvider.php`](../../../vendor/filament/filament/src/FilamentServiceProvider.php) — `hasCommands()` | todo | — | — |
| [Translations (`hasTranslations()`) — the `sylament-panels` catalogue](../../../packages/panels/translations/sylament-panels+intl-icu.en.yaml) | [`FilamentServiceProvider.php`](../../../vendor/filament/filament/src/FilamentServiceProvider.php), [`resources/lang/en/`](../../../vendor/filament/filament/resources/lang/en) | done | — | [diverges](#the-catalogue-is-found-by-the-bundles-translations-directory-and-holds-the-texts-panels-renders) |
| _rest not audited yet_ | — | — | — | — |

## Details

### `NavigationBuilder::when()` waits on a `Conditionable` port

Filament's builder uses Laravel's `Conditionable`, so `$builder->when($condition, fn ($builder) => …)` adds items conditionally inside one fluent chain.
No Sylament class composes a `Conditionable` port, so the builder has neither `when()` nor `unless()`; a closure branches with a plain `if` around the builder calls until the trait is ported for every class Filament gives it.

### The default Inter preload goes unused in Chromium, which fetches the font a second time

The Document preloads `asset('@sylament/support/styles/fonts/inter-latin-wght-normal.woff2')`, which AssetMapper answers as `/assets/@sylament/support/styles/fonts/inter-latin-wght-normal-<digest>.woff2`.
The fonts sheet at `/assets/@sylament/support/styles/fonts-<digest>.css` names the same file relatively (`url("fonts/inter-latin-wght-normal-<digest>.woff2")`), and Chromium's font loader requests it with the `@` percent-encoded (`/assets/%40sylament/…`), although `new URL()` on the same page resolves the reference with a literal `@`.
The two spellings are two cache entries, so the preload never serves the face: Chromium downloads the file twice and warns that the preloaded resource was not used within a few seconds of the load event.
This was observed in Chromium on a panel page served by AssetMapper's compiled assets; Firefox and Safari are unchecked.
The gap closes once the preload and the face request one URL, through a preload href in the form the font loader requests or an asset path without the `@`, checked in each engine before it lands.

## Semantics

### `getNavigation()` merges every source before it sorts and buckets

`getNavigation()` collects every item each registered page contributes, then every item each registered resource contributes, then the panel's own `navigationItems()`, clones each with its child items, drops the hidden ones, sorts by `getSort()`, and buckets what is left by `getGroup()`: a string, an enum case, or none.
All three sources land in one list before that pass, so a resource item sorts and groups against the page items rather than trailing them; source order decides ties alone, `usort` being stable.
In each bucket an item naming a parent by key or label is folded into that parent's `childItems()`, sorted, as Filament's `NavigationManager` folds it; a child whose parent its bucket holds only hidden is dropped silently, as in Filament, one whose parent sits in another group or matches no entry [is refused](#a-child-whose-parent-its-group-does-not-hold-and-a-registered-group-that-holds-items-are-refused), and `key()`, which a page or resource item fills with its class, is the [spelling that holds in every locale](navigation-item.md#an-item-is-keyed-by-its-label-unless-it-names-a-key-and-a-page-or-resource-item-by-its-class).
An item with neither a URL nor children is then dropped, as Filament drops it, so assembly reads every root item's URL.
The ungrouped bucket becomes the leading label-less group; a registration claims a bucket by key, by value or by label, an enum case by its name, and the group drawn is a clone of a registered `NavigationGroup`, or one made from the registered name; an enum case no `NavigationGroup` claims is labeled and iconed from its `HasLabel` and `HasIcon` (or, being a message, [by its translation](navigation-group.md#an-enum-case-that-is-a-message-labels-its-group-by-its-translation)), not collapsed from its `Collapsible`, as in Filament.
`navigationGroups(MyGroup::class)` registers [`NavigationGroup::fromEnum()`](navigation-group.md#fromenum-reads-a-cases-label-icon-and-collapsed-state-off-its-contracts) for each case, keyed by its name, and refuses a class that is no enum with Filament's `LogicException`.
Groups are ordered as [the divergence below](#groups-follow-their-registration-then-enum-cases-in-case-order-then-the-remaining-names) says, a group with no items is never built, and every group that comes out, a builder's too, is stamped with `collapsibleFallback($this->hasCollapsibleNavigationGroups())`.
Cloning at both ends is what makes the method idempotent: `items()` and `childItems()` mutate, and the registered objects are the panel's, not the render's.
A resource's items are built fresh on every call, so cloning them is not needed for that, and it is done anyway: it keeps the three loops identical to read, and a memoization inside `getNavigationItems()` could not leak one render's [destructive `isActive()`](#navigation-is-assembled-on-the-panel-not-by-a-navigationmanager) into the next.

### The navigation builder replaces the derived navigation, built once per assembly

`navigation(Closure|bool)` takes Filament's builder closure: `getNavigation()` evaluates it with a fresh `NavigationBuilder` and the panel injected by type, once per call, and draws what `NavigationBuilder::getNavigation()` returns in place of the derived navigation, unsorted, with no parent folding, its hidden items and emptied groups dropped and its loose items first, as Filament's builder answers.
The panel clones the groups and items the builder returns, child items included, so an item built outside the closure, on the provider, settles its active state afresh on every request.
Any other service reaches the closure through the provider's constructor, since `evaluate()` hands a closure no private service; a page's items come from `MyPage::getNavigationItems($panel)` and a resource's from the registry's instance, `$this->articles->getNavigationItems($panel)`, where Filament's are parameterless statics.
A closure answering `false`, or `navigation(false)`, makes `hasNavigation()` false, and one answering `true` keeps the derived navigation; `hasNavigation()` and `hasNavigationBuilder()` evaluate the closure each time they are asked, as Filament's do.
`NavigationBuilder` is a plain class the panel builds with `new`, so the bundle's `Navigation/` services glob excludes it.

### A page or resource you do not own is tweaked by its setters, the builder or a decorator

Four routes reach a plugin's page or resource without editing it:
- the static setters (`PluginPage::navigationGroup('Content')`, `navigationParentItem()`, `navigationIcon()`, `navigationLabel()`, `navigationSort()`), called once per boot from a `ConfiguresDefaults` service, app-wide; a call on a class that does not [redeclare the static it writes](page.md#a-navigation-setter-refuses-a-page-that-does-not-declare-its-static) throws, so a plugin's class must redeclare the statics an application may set, while `Page::` and `Resource::` are the base-wide call;
- the [builder](#the-navigation-builder-replaces-the-derived-navigation-built-once-per-assembly), per panel, for anything else, removal included, at the cost of listing every item;
- `NavigationItem::configureUsing()`, for what survives the factory's chain: it runs inside `make()`, before a page's or resource's `->group()->icon()->sort()->badge()->url()`, which overwrite whatever it set, important or not, as in Filament, so it can change the label, the visibility, the new tab and the badge color, which [`badge()` keeps](navigation-item.md#badge-preserves-a-badge-color-set-before-it);
- an `#[AsDecorator]` of a resource, whose overridden getters reach the item because the panel takes resources from the registry; a decorator whose slug would derive from its own class name [is refused](resource.md#a-resource-decorator-keeps-the-resources-slug-unless-it-declares-one), so it keeps the resource's route; its entry, drawn or withheld, is keyed by the class `resources()` lists, which `getNavigationItems()` reads off `ResourceRegistry::getRegisteredClass()` where Filament keys by `static::class`, the decorator's own class here, so an entry naming the decorated class as its parent still nests under it.

A page decorator changes no navigation, because the panel calls the static getters on the class `pages()` names.

### A logo may be a template, rendered once per request

`brandLogo()` and `darkModeBrandLogo()` take a [`Template`](../support/component.md) (`brandLogo(template('brand/logo.html.twig'))`) beside Filament's string and markup arms, and `getBrandLogo()` renders it through the panel's template renderer, once in a request and afresh on the next, so a logo that needs the container's services is a Twig file; a closure answering one is injected with the panel.

### A `new`-built panel cannot assemble resource navigation

A registered resource is a class-string, and turning it into the instance whose `getNavigationItems($this)` answers means going through [`ResourceRegistry`](resource.md), so `HasNavigation` takes one through a `#[Required] setResourceRegistry()` setter, as [`NavigationItem`](navigation-item.md#the-item-hands-its-own-services-to-evaluated-closures) takes its three services.
`Panel` is a `sylament.component`-tagged, container-built, non-shared service, so the setter fires on every `Panel::make()`.
A panel built with `new` holds no registry, and `getNavigation()` then throws *"Resource navigation needs the container-built panel"* the moment it reaches a registered resource — the same [fail-fast](resource.md#a-new-built-resource-fails-fast-rather-than-degrading) shape `Resource`'s own service set uses, rather than silently dropping half the navigation.
A `new`-built panel that registers no resource still assembles normally, because the loop body is what needs the registry.
The registry is asked before any item's URL is read, so the refusal comes first; a panel whose routes are not mounted (an id no provider registers) then fails on the router's `RouteNotFoundException` as its page items' URLs are read.

### A `Panel::configureUsing()` closure runs inside `id()`

`Panel::make()` returns the container's panel and configures nothing; `HasId::id()` assigns the id and then calls `configure()`, as Filament's does.
So a `Panel::configureUsing()` closure reads `getId()`, and a closure keyed on it, `fn (Panel $panel) => $panel->getId() === 'admin' ? $panel->maxContentWidth(Width::Full) : null`, configures one panel.
The closures run where `->id()` sits in the provider's chain: a setter called before `->id()` may be overwritten by a closure, and a setter called after it wins.
A panel whose provider never calls `id()` is never configured, and the registry refuses it for the missing id.

### The current panel boots once per request, before the page is built

`Panel::bootUsing()` appends a callback, ignoring a `null` one, which Filament appends and would fail calling; `Panel::boot()` calls each plugin's `boot()` ([plugins.md](plugins.md#plugins-boot-before-the-panels-callbacks-once-per-request)), then each callback with the panel, in registration order.
`CurrentPanel::boot()` boots the current panel at most once per main request: it records the booted panel's id as the main request's `_sylament_booted_panel` attribute, and runs `boot()` inside the component manager's `withinRequest()`.
So a `configureUsing()` a callback makes lands in [the request layer](../support/component-manager.md#a-per-request-layer-replaces-the-scoped-clone), applies to every component built for the rest of the request, and is gone when a worker's next main request starts.
On a page load, and on every other route carrying `_sylament_panel` (the `home` route and a route a panel's `routes()` adds), [`BootCurrentPanelListener`](routing.md#every-panel-route-boots-its-panel-before-its-controller-runs) boots the panel on `kernel.controller`, before the controller runs, so every component the page builds sees the defaults; `PageController`'s own call then finds it booted.
Resolving the panel builds every panel once per process first, with its providers' navigation items, as Filament registers every panel before any boots.
On a live request the page, relation manager, global search, user menu, live sidebar or live topbar boots the panel it was rendered in while [its panel prop hydrates](page.md#the-panel-prop-names-and-boots-the-panel-while-it-hydrates), before any component is built.
Outside a panel nothing boots, where Filament's `bootCurrentPanel()` boots the default panel.
A callback configures components through `configureUsing()` and reads the panel; it writes no static ([where a default lives](../../internals/php.md#where-a-default-lives)) and calls no `Panel` setter, because the panel is built once per process and its list setters (`pages()`, `resources()`, `navigationGroups()`, `navigationItems()`, `renderHook()`) append, so a setter called there grows on every request of a worker.
Nothing guards against either.

### A panel takes its own locale from a boot callback on the switcher and the main request

A panel has no locale setter, as Filament's has none; a provider holding `LocaleSwitcher` and `RequestStack` in its constructor sets one in two lines of a boot callback:

```php
$panel->bootUsing(function (): void {
    $this->localeSwitcher->setLocale('sk');
    $this->requestStack->getMainRequest()?->setLocale('sk');
});
```

The first line sets the translator, PHP's default `\Locale` and the router context, and since [the panel boots](#the-current-panel-boots-once-per-request-before-the-page-is-built) before the page is built, on a page load and on a live re-render, every text of the page and [the document's `lang` and `dir`](routing.md#the-documents-lang-and-dir-follow-the-locale-switcher-and-dir-comes-from-icu-not-a-catalogue-key) follow it.
The second line is for a live `_batch`: Symfony's `LocaleAwareListener` sets every locale-aware service, the switcher and the translator among them, to a sub-request's own locale when it starts and restores them when it ends, and a `_batch` sub-request duplicates the main request, so with the switcher alone an action's text inside it comes out in the request's negotiated locale.
With the main request's locale set too, each sub-request carries the panel's, and `Request::getLocale()`, `app.request.locale` and `Content-Language` agree with the page.

### A panel's hooks render wherever it is the current panel

`Panel::renderHook()` keeps Filament's signature and stores the hook on the panel, under the global scope when `$scopes` is `null`.
Panels answers support's `@internal` `CurrentOverrides` contract from `CurrentPanel::get()` (`CurrentPanelOverrides`, which decorates support's null implementation, so it takes over whichever bundle loads first), so [`ViewManager`](../support/view-manager.md#hooks-render-global-scope-first-app-wide-before-the-current-panels) renders the current panel's hooks after the app-wide ones of each scope, and no other panel's.
A hook renders on a page load, on a live re-render of a page, relation manager, global search, user menu, live sidebar or live topbar, whose [panel prop](page.md#the-panel-prop-names-and-boots-the-panel-while-it-hydrates) restores the panel before anything renders, on a live re-render of [an application's own live component](#an-applications-own-live-component-in-a-panel-page-carries-the-panel-through-its-live-requests), and inside each action of a live `_batch`, whose sub-requests fall back to the main request's panel.
Outside a panel no panel hook renders.

### A panel's colors and icons layer over the app-wide ones for its own requests

`colors()` appends a set and `getColors()` evaluates the sets in order, a later one winning per palette name; `icons()` merges by alias, the later call winning, as Filament's do.
`CurrentPanelOverrides` answers the current panel's colors and icons, and its scope key `panel:<id>`, to support's `CurrentOverrides` contract, and its inner service's answer when no panel is current.
[`ColorManager`](../support/color-manager.md#a-scopes-colors-layer-over-the-registered-ones-under-its-own-cache-key) layers them over the shipped defaults and the `sylament.colors` sets, and [`IconManager`](../support/icon-manager.md#the-current-scopes-icon-wins-per-alias) reads them before the registered aliases, so contrast policies, icons and `sylament_styles()`'s palette follow the panel of the request with nothing registered at boot.
That holds on a page load, a live re-render of a page, relation manager, global search, live sidebar or live topbar, and each action of their `_batch`, whose sub-requests fall back to the main request's panel; outside a panel the app-wide values apply.
A color closure is evaluated once per request per panel: `ColorManager` keeps a panel's palettes until `kernel.reset`, as Filament evaluates its panel's colors on every boot.
While `PanelRegistry` builds the panels, the contract answers app-wide: a provider whose `panel()` reads a color or an icon would otherwise ask the current panel, which builds the panels again, and recurse until PHP crashes; Filament's providers likewise run before any panel boots.

### An application's own live component in a panel page carries the panel through its live requests

A page, a relation manager, the global search, the user menu and the live sidebar and topbar carry the panel as [a `LiveProp` that boots it while it hydrates](page.md#the-panel-prop-names-and-boots-the-panel-while-it-hydrates), so their live requests, which go to the panels' live route, `sylament_live`, and carry no `_sylament_panel` attribute, still know their panel.
An application's own live component declares no such prop, so [`RestoreLiveComponentPanelListener`](../../../packages/panels/src/EventListener/RestoreLiveComponentPanelListener.php), an `@internal` listener, carries the panel for it.
When a live component that composes no `BelongsToPanel` mounts while a panel is current, the listener adds that panel's id to the component's attributes as `data-sy-panel`, and UX signs the attributes into the props the browser sends back, so the id reaches the live request under the checksum.
The root element does not print the attribute, which a `PreRenderEvent` listener drops once UX has put the props into `data-live-props-value`, so no markup name is promised.
On the live request, a `kernel.controller` listener at priority 9, behind UX's hydration, reads the id from the hydrated attributes, writes it onto the request, boots the panel and refuses a host the panel is not served on, through the `@internal` `CurrentPanel::restore()` that `hydratePanelId()` shares.
A `_batch` takes the same path on its main request, and its sub-requests fall back to that request's panel.
So what the component reads while it renders and while one of its own live actions runs, its contrast policies, icons, palette, `bootUsing()` callbacks, [per-panel locale](#a-panel-takes-its-own-locale-from-a-boot-callback-on-the-switcher-and-the-main-request), minted URLs, plugin `get()` and panel [render hooks](#a-panels-hooks-render-wherever-it-is-the-current-panel), follows the panel on its live requests as on its first render, as Filament's persistent `SetUpPanel` middleware gives a Livewire component.
The panel boots after UX has hydrated the component, so what the hydration runs sees no panel, where `BelongsToPanel` boots it first, while the props hydrate.
That is a `#[PostHydrate]` method or an `onUpdated` hook of the component's own, and the hooks of the shipped host traits: `HasFilters` builds the table, and so runs `table()`, to build the filter form of a filterable table in a schema host, `HasActions` resolves the mounted actions, and the table behind a row action, whenever a modal is open, and `HasSchemas` builds its cached schemas and runs the fields' `afterStateUpdated` closures.
A plugin `get()`, a URL minted eagerly or a locale-dependent value read there answers app-wide, and `get()` throws, and the table or schema built there keeps that value for the rest of the request.
What the component reads while it renders follows the panel: a render hook, a color or an icon, and a closure the render evaluates, such as a column's `state()`.
The case builds a filterable table through that hydration and pins that its `table()` sees no panel while a hook of the same table, drawn at the re-render, follows it.
A component mounted with no panel current (a test's mount, another page) carries none and answers app-wide on its live requests.
A component that composes `BelongsToPanel` keeps its own prop and is never stamped.
The listener carries `ux.twig_component.scoped_listener` with `metadata: live`, as [the notifications subscriber](../notifications/notifications-bundle.md#the-subscriber-is-a-scoped-listener-so-only-a-live-components-render-dispatches-to-it) does, so ux-twig-component dispatches `PostMountEvent` and `PreRenderEvent` only for a live component and an anonymous or plain class component keeps its fast path.

### A panel page loads the panel's own entries, never the application's `app`

The Document renders `importmap(panel.getImportmapEntrypoints)`, one importmap whose module script imports each entry the panel names, `['sylament']` unless `importmap()` replaces the list.
`sylament` is the application's own `assets/sylament.js`, which imports `./stimulus_bootstrap.js` and is declared as an entrypoint in `importmap.php`, so a panel page starts Stimulus and every controller `controllers.json` lists, while the application's `app.js` and the CSS it imports reach a panel only when the panel names `app`.
`sylament:install --panels` writes that file and declares the entrypoint ([panel-installer.md](panel-installer.md#the-entrypoint-is-declared-through-importmaprequires-writer)).
Sylament ships no entry module: its JS is Stimulus controllers and the shared `@sylament/support` module they import ([javascript-module.md](../support/javascript-module.md)), and neither could import an application's bootstrap by a stable path.
A panel loads more by naming more: `importmap(['sylament', 'admin'])` with an `assets/admin.js` that imports the CSS or JS that panel alone needs, a runtime theme included ([assets.md](assets.md#a-runtime-theme-is-plain-layered-css-a-panels-entry-loads)).
A missing entry fails in AssetMapper (`The entrypoint "sylament" does not exist in "importmap.php"`), while a missing `stimulus_bootstrap.js` behind it renders a page whose controllers never start, with only a warning in the `asset_mapper` log channel.
Filament has no counterpart, because its panels load Filament's own scripts through `@filamentScripts`.

### The Document prints the panel's favicon, fonts and sidebar width in its head

`favicon()` prints `<link rel="icon">` after the viewport meta, its URL through `asset()`, which leaves an absolute URL as it is, and a `data:` URI as written, which `asset()` would prefix with the base path.
After `sylament_styles()`, the head prints a `<link rel="preload" as="font" type="font/woff2" crossorigin>` for every URL `getFontPreload()`, `getMonoFontPreload()` and `getSerifFontPreload()` answer, then each family's provider HTML, then a `<style>` holding `@layer theme { :root { … } }`, Filament's order.
`getFontPreload()` answers Sylament's latin Inter file while the panel names no family, as Filament preloads its latin Inter only, since an English page fetches no other subset, and `crossorigin` is what lets the face reuse the preloaded file instead of fetching it again.
`font()`, `monoFont()` and `serifFont()` keep Filament's signature and repeated-call semantics: a call replaces the family, URL and preload, and the provider only when given one.
The provider is built with `new` from its class string, `BunnyFontProvider` by default for a custom family and `LocalFontProvider` otherwise, which prints a stylesheet link only when handed a URL; Bunny's and Google's providers link stylesheets on their own origins, which a CSP must allow in `style-src` and `font-src`.
Bunny's and Google's providers preconnect to their origin whatever url they are handed, and a custom family defaults to Bunny, so a self-hosted stylesheet takes `provider: LocalFontProvider::class`, or the page still contacts fonts.bunny.net; `font(null)` after an explicit provider keeps it, so it loads the default Inter through that provider.
The `<style>` sets `--sy-sidebar-width` from `getSidebarWidth()` and `--sy-sidebar-collapsed-width` from `getCollapsedSidebarWidth()` (Filament's `4.5rem` unless `collapsedSidebarWidth()` names one) always, and `--sy-font`, `--sy-font-mono` and `--sy-font-serif` for each family the panel names, the family CSS-escaped and quoted ahead of a generic fallback; it sits in `@layer theme`, after Sylament's sheet, so it beats Sylament's own default but loses to a theme's layered `:root` override in `@layer components`, where an unlayered `<style>` would beat every layered token a theme sets.
The palette `<style>` stays unlayered, so a configured palette still beats one written in CSS ([color-manager.md](../support/color-manager.md#sylament_styles-emits-only-the-delta-over-the-shipped-css-floor)).
The body carries `sy-panel-<id>` beside `sy`, a hook a stylesheet shared by several panels selects one of them by.

### A panel's dark-mode settings reach `<html>`, the first-paint script and the switcher

`darkMode()` and `themeSwitcher()` keep Filament's signatures, a call replacing what it sets, and `defaultThemeMode()` takes Filament's `ThemeMode`, `System` by default.
`PageController` adds `dark` to the Document's `htmlAttributes` when `hasDarkMode()` and `isDarkModeForced()` both hold, Filament's condition, ahead of any class the page's `getExtraHtmlAttributes()` sets, so a forced panel is dark from the server.
The Document includes support's [`ThemeScript` partial](../support/theme-switcher.md#the-first-paint-is-one-script-and-it-agrees-with-the-controller) after the title with `defaultMode`, `isEnabled` and `isForced` from the panel, so a disabled or forced panel prints no script and any other panel applies the visitor's stored choice, then its default mode.
The shell renders the switcher only behind Filament's `hasDarkMode() && ! isDarkModeForced() && hasThemeSwitcher()`, seeded with the default mode ([layout-templates.md](layout-templates.md#the-switcher-renders-behind-filaments-gate-which-the-layouts-hand-down-as-props)).
Filament's deprecated `hasDarkModeForced()` is not ported.

### `getAssets()` groups the sheets by package, each package where it was first named

`assets()` keeps Filament's storage, a list per package, and sets each sheet's package, so a sheet registered with `assets([$sheet], 'acme/blog')` answers `getPackage()` with `acme/blog`.
`getAssets()`, a Sylament addition because Filament reads the property only in `registerAssets()`, flattens that storage in the order `renderStyles()` flattens Filament's registry: package by package, each package where `assets()` first named it even when that call carried no sheet, and each package's sheets in the order registered.
So `assets([$a], 'x')`, `assets([$b], 'y')`, `assets([$c], 'x')` print `a`, `c`, `b`: a plugin that registers under its own package keeps its sheets together, and plugins print in `plugins()` order.

### A decorated `Panel` replaces every panel

`#[AsDecorator(decorates: Panel::class)]` on a `Panel` subclass makes every provider's panel an instance of it, because `PanelRegistry` hands each provider `Panel::make()`, which resolves through the class-keyed component locator, and support's resolver pass makes the decorator non-shared, so each provider gets its own object.
A provider sees the parameter typed `Panel`, so it reaches a method only the subclass adds after an `assert($panel instanceof MyPanel)`; `panel(MyPanel $panel)` is no compatible signature.

## Divergences

### Groups follow their registration, then enum cases in case order, then the remaining names

Filament sorts the groups by an `array_search()` over the registered values, or over the keys and then the labels when the first registration is a `NavigationGroup`, and lets an enum case's index replace that position.
Its index arithmetic has two quirks: with objects registered first, a group no registration names sorts before the registered ones, and with a string registered first, a group registered under a key is never found and sorts after every registered one.
Ours keeps one walk: the ungrouped group first; then each group a registration claims, in registration order, which for `navigationGroups(MyGroup::class)` is case order; then the groups of enum cases no registration claims, enum by enum in the order their first item sorts, each enum's by case index; then the remaining named groups, in the order their first item sorts.
A case registered under its name out of case order (`['Shop' => …, 'Content' => …]`) keeps its registration position, where Filament's case index would win.

### The builder filters a clone of each group it was given

Filament's `NavigationBuilder::getNavigation()` replaces the items of each group it was given with the visible ones, so a group built outside the closure, on the provider, loses for good an item hidden on the first request that asks.
Ours sets the visible items on a clone of the group, so that group answers each request with the items visible then.

### A name and an enum case of that name stay two groups

Filament matches a registration to an enum bucket by the case's name, so a string group `'Content'` and a case `Content` both claim the `NavigationGroup` registered as `'Content'`, and the second `items()` call replaces the first: the string's items are lost and the case's are drawn twice.
Ours clones the registered group for each bucket, so the two are drawn as two groups of one label, each with its own items.

### A child whose parent its group does not hold, and a registered group that holds items, are refused

Filament's `NavigationManager` drops a child whose parent sits in another group, or in none, or matches no item, without a word, and replaces the `items()` of a registered `NavigationGroup` with the entries that name it.
Ours throws a `LogicException` from `getNavigation()` for the child, naming it, its parent, and the group the parent sits in and the child does not, or saying that no entry of the panel has the parent; a parent that is there in the child's own group but hidden still drops the child, since a user's permission may hide it.
`navigationGroups()` throws for a registered group whose `getItems()` is not empty, since the panel fills the group with the entries that name it; the check evaluates a closure given to `items()` when the group is registered.
The parent is searched among every item the panel collects, hidden ones included, so a parent's visibility does not decide whether a visible child throws.
The same holds for a parent whose page or resource does not register navigation (`shouldRegisterNavigation()`, which may read the signed-in user): it counts by its key, label and group alone, so such a parent drops its child and never makes it throw, and its badge, icon and sort are never built.
A child hidden from the user is not checked, and a parent named by a label the user's locale words differently counts as no entry, so what throws can depend on the locale.
A page or resource that two panels list, whose parent only one of them draws, names the parent on that panel only, by overriding `getNavigationItems()` (a page's static takes the panel, a resource's instance method takes it too) and calling `parentItem()` on the entry it returns only where `getPages()` or `getResources()` holds the parent.
The builder of `navigation()` nests no parent and registers no group by `navigationGroups()`, so neither check reaches it.

### A panel's theme replaces Sylament's sheet

`theme()` takes an AssetMapper path or a `Theme`, the compiled theme an application builds from Sylament's source entry ([assets.md](assets.md#a-custom-theme-is-its-own-compiled-sheet-that-replaces-sylaments)), and the Document passes `getTheme()` to `sylament_styles(theme:)`, which links it in place of Sylament's sheet, as Filament's panel links its theme instead of the default one.
`getTheme()` answers the `Theme` the panel was given, a path wrapped as `Theme::make('app', path: $theme)`, Filament's fallback arm, or `getDefaultTheme()`, the `Theme` for `@sylament/support/styles/index.css`.
Filament's signature is `theme(string|Htmlable|Theme $theme)`; the `Htmlable` arm, which carries Vite output, is not ported, and neither is the lookup of a string as the id of a theme `FilamentAsset` registered, since no registry holds themes here, so a string is always a path.
A remote URL prints unchanged, by [the path rule](../support/color-manager.md#a-stylesheet-path-assetmapper-does-not-know-fails-loudly-and-a-remote-url-prints-unchanged) every sheet follows.
A runtime theme, plain CSS with no build, is never named here: it loads after Sylament's sheet through the panel's entry or through `assets()`, because `theme()` would replace the sheet it overrides.
`viteTheme()` is not ported, because Vite has no counterpart: an AssetMapper path is what `theme()` already takes.

### A panel's sheets are a panel value the Document reads at render

Filament's `registerAssets()` pushes a panel's sheets into the `FilamentAsset` registry from `boot()` on every request, before the plugins boot, and from `register()` only in the console, and `@filamentStyles` prints them from there.
Here a panel's sheets stay on the panel, and the Document passes them to `sylament_styles(assets: panel.getAssets)` when it renders the head, so nothing registers them and support's function reads no panel state.
The sheets are a static value of the panel, set while the provider builds it, so every page of one panel prints the same tracked `<link>`s, which [the Turbo rule](routing.md#a-panel-head-is-tracked-for-turbo-and-an-application-page-is-not) needs, and a plugin calls `assets()` from `register()`, never from `boot()`.

### `assets()` refuses a theme and any asset that is no stylesheet

Filament's `assets()` stores whatever `Asset` it is handed, and `FilamentAsset::register()` files a `Theme` among the themes.
Here a theme replaces Sylament's sheet through `theme()`, so `assets()` throws a `LogicException` for a `Theme` naming `Panel::theme()`, and for any asset that is no `Css`, since Sylament registers no other kind.

### A plugin's sheet prints after the theme, where Filament prints plugin styles before it

Filament's panel layout prints `@filamentStyles`, the plugin sheets, before `getTheme()->getHtml()`.
Sylament's order is Sylament's sheet or the theme that replaces it, then the plugin sheets, then the application's CSS (row S9 in [stability.md](../../internals/stability.md#layers-and-the-importants-that-stay)), so a plugin's layered rule beats the theme's at equal specificity, as it beats Sylament's own sheet.

### The default font preload is an AssetMapper path

Filament's `getFontPreload()` answers a public URL it globs from the published font directory; Sylament's answers the logical path `@sylament/support/styles/fonts/inter-latin-wght-normal.woff2`, and the Document passes every preload entry through `asset()`, which resolves a logical path to the URL the fonts sheet references and leaves a URL a panel passes as it is.
The font files live in support's AssetMapper directory, so no published path exists to glob.
Filament's `@internal` `getFontPreloadHtml()`, `getMonoFontPreloadHtml()` and `getSerifFontPreloadHtml()` are not ported: the Document prints the preload links itself, where it can pass each entry through `asset()`.

### The live shell's components are replaced by decoration, not by a setter

Filament's `sidebarLivewireComponent()` and `topbarLivewireComponent()` name the Livewire class a panel renders its sidebar and topbar with.
Sylament replaces a class-backed component through `#[AsDecorator]`, the one route for every shipped component ([component.md](../support/component.md)), and an application restyles the anonymous `Sidebar` and `Topbar` through their template overrides and blocks ([layout-templates.md](layout-templates.md#blocks)), so the two setters and their getters are not ported.

### The sidebar is 18rem wide by default where Filament's is 20rem

`getSidebarWidth()` answers Sylament's existing `18rem`, the `--sy-sidebar-width` default in support's stylesheet, where Filament's default is `20rem`; a panel that wants Filament's width calls `sidebarWidth('20rem')`.

### Panels are collected from tagged providers, not registered imperatively

Filament's `PanelProvider` extends Laravel's `ServiceProvider` and its `register()` calls `Filament::registerPanel(fn () => $this->panel(Panel::make()))`, so a panel exists because a provider imperatively pushed it into the manager.
Symfony has no service-provider tier to hook: ours is a plain abstract class carrying `panel()` alone, autoconfigured with `sylament.panels.panel_provider` by `SylamentPanelsBundle`, and `PanelRegistry` receives the tagged iterator and builds each panel once, on the first `all()`, keyed by id.
The user-facing shape is unchanged — write a `PanelProvider` subclass with a `panel()` method — while registration becomes container wiring, the same trade `AsController`/`AsEventListener` make.

The tag buys one behavior Filament's registry has no place for: two providers claiming the same id throw naming both classes, where Filament's `$this->panels[$panel->getId()] = $panel` silently overwrites the first.

### The current panel is derived from the request, not stored on a manager

Filament holds `?Panel $currentPanel` on the `FilamentManager` singleton and `Http\Middleware\SetUpPanel` assigns it per request.
That is exactly the mutable static per-request state [the shell is worker-safe](layout-templates.md#the-shell-is-turbo-indifferent-and-worker-safe) forbids: a long-running worker would leak one request's panel into the next.
`CurrentPanel` stores nothing — it reads the `_sylament_panel` request attribute through `RequestStack` on every call, from the current request or, in a sub-request without it, from the main request, so the answer belongs to the request being served and a worker has nothing to reset.
An id the registry does not know is a `LogicException` rather than a silent null, since only our own routing writes that attribute.

What statelessness buys is visible in Filament's own code.
`FilamentManager` carries a second piece of remembered state beside the panel — `protected bool $isCurrentPanelBooted = false`, guarding `bootCurrentPanel()` ([`FilamentManager.php`](../../../vendor/filament/filament/src/FilamentManager.php)) — and nothing ever sets it back to `false`.
Under php-fpm that is invisible, because the manager dies with the request.
Under a long-running worker the second request onwards finds the flag already true and skips booting its panel entirely, so the colors, icons and render hooks of whichever panel happened to be served first are the ones every later request gets.
The port keeps its boot marker on the main request ([semantics](#the-current-panel-boots-once-per-request-before-the-page-is-built)), so the next request starts unbooted and there is no flag to forget to reset.

Filament's `getCurrentOrDefaultPanel()` fallback is not ported: `get()` returns `null` outside a panel, and a caller that wants the default asks `PanelRegistry::getDefault()` for it.

### Panel hooks stay on the panel, not pushed at boot

Filament's `registerRenderHooks()` pushes a panel's hooks into the global `FilamentView` registry when the panel boots; it is not ported.
The panel is built once per process, so a push at boot would add its hooks to the shared `ViewManager` again on every request of a worker and leave one panel's hooks in the next panel's pages; the hooks stay on the panel and the manager reads the current panel's at render.

### A template reads its panel through `sy_current_panel()`, not a global helper

Filament's views read the current panel through `filament()`, which delegates to the manager's current-or-default panel.
`sy_current_panel()` (panels' `@internal` `PanelExtension`, over an injected `CurrentPanel`) returns the current `Panel` or `null` outside a panel, so a partial or a custom field's template reads `sy_current_panel().getBrandName` with no default-panel fallback; a page template keeps `this.getPanel`.

### `PanelRegistry::$panels` is a private memo where Filament's is a public array

Filament's `public array $panels` is the registry's store, filled as each provider registers its panel, so reading it is reading the registry.
Ours is `private ?array $panels`, `null` until the first lookup builds every panel from the tagged providers, so a direct read before that would see nothing and a write would bypass the duplicate-id check.
`all()` is the read Filament's property gives, and the tagged providers are the write.

### `PanelRegistry::get()` has no fuzzy arm

Filament's `get(?string $id, bool $isStrict = true)` can lower-case and strip dashes/underscores from every registered id to match a sloppy one.
Ours takes the id alone and matches exactly.
Nothing calls the fuzzy arm with `$isStrict: false` except Filament's own artisan commands resolving a panel from console input, which has no counterpart here; a normalizing lookup that silently answers for a panel the caller did not name is worth having only once something needs it.

### Navigation is assembled on the panel, not by a `NavigationManager`

Filament's `Panel::getNavigation()` resolves a `NavigationManager` out of the container, hands itself to it via a `$navigationManager` property the registration setters then redirect to, and reads the result back — a round trip that buys a per-request scratch object (it clones the panel's groups and items in its constructor) which `navigationGroups()`/`navigationItems()` can still be called on *while* the navigation is being built, the seam plugins register through.
Ours does the assembly in `HasNavigation::getNavigation()` directly.
The panel already holds every input (its pages, groups and items), the method needs no service beyond the resource registry, and the manager's mid-build registration arm has no caller here: a plugin adds its groups and items through `navigationGroups()` and `navigationItems()` in its `register()`, while the provider builds the panel, before any navigation is assembled.
The piece worth keeping from it is the cloning discipline, which ours has: groups, items and the items' children are cloned on the way out, so repeated calls neither accumulate items on a registered group nor let one render's mutation reach the next.

That discipline covers `getNavigation()` and nothing else.
`getNavigationItems()` hands back the registered items and `getNavigationGroups()` hands back each registered `NavigationGroup` itself (a bare message comes back as its translation), and `PanelRegistry` builds each panel once and memoizes it — so under a long-running worker those objects are the same instances for every request the process serves.
Read against them, [`NavigationItem::isActive()`](navigation-item.md) is destructive: it overwrites its `activeWhen()` closure with the boolean the first evaluation produced, so a raw item asked once whether it is active answers that way for the life of the process, on every request, whatever the route.
Navigation is read through `getNavigation()`, whose clones absorb exactly that; the getters are registration-time composition surface — what a provider reads to add to what an earlier call registered — and are not a render path.

### Resource navigation is pulled through the registry, not pushed by the resource

Filament's `Resource::registerNavigationItems()` is a `void` static that reaches `Filament::getCurrentOrDefaultPanel()` and **pushes** its items onto the panel with `->navigationItems(...)`; `NavigationManager::mountNavigation()` calls it once per registered page and resource, then reads the accumulated list back off itself.
Both halves of that are forced by the same thing: a Filament resource is a static class with no panel in hand, so it needs the facade to find one, and pushing onto the real panel would accumulate items across requests, so it needs the manager's per-request scratch lists to push *into* — two arrays seeded by cloning the panel's own, which `Panel::navigationItems()` redirects into for as long as a manager is set.

Ours pulls.
`getNavigation()` resolves each registered class-string through [`ResourceRegistry`](resource.md) and calls `getNavigationItems($this)` on the instance — the panel is handed over, not looked up, the same inversion [`Page::getNavigationItems(Panel)`](page.md#getnavigationitems-takes-the-panel-rather-than-reaching-a-facade) uses — and merges the returned array locally.
Nothing mutates the panel, so there is no accumulation to clone away and no scratch object to own the result.
The one thing the push model buys that this does not is a third party queueing items into a build already under way; a plugin needs none of it, because its `register()` calls `navigationItems()` on the panel while the provider builds it, like any provider.

So `registerNavigationItems()` has no port, and its four early returns are distributed rather than dropped: `getParentResourceRegistration()` is consulted first by the panel-side loop — a [nested resource](nested-resources.md) is skipped there and nowhere else, so it still answers `getNavigationItems()` when something asks it directly and is never a withheld parent candidate — and the ported `shouldRegisterNavigation()` after it, the reverse of Filament's order, because a resource that registers no navigation is kept as a parent candidate for [the orphan check](#a-child-whose-parent-its-group-does-not-hold-and-a-registered-group-that-holds-items-are-refused).
`getCluster()` guards an unported subsystem; `canAccess()` waits on authorization.
Each of those lands in the loop when its subsystem does, not back inside the resource — a resource that answers `getNavigationItems()` with an array cannot also decide it should not have been asked.

### Only plugins register at runtime, and `boot()` runs the plugins' `boot()` then its callbacks

Filament's `Panel::register()` queues the panel's Livewire components, registers persistent middleware, sets a tenant route pattern and registers assets when running in console; it is not ported.
Component registration is a **container** concern, done once at compile time by [`PageComponentPass`](page.md#pages-register-as-live-components-through-a-compiler-pass-over-a-per-class-attribute), so a panel has nothing to register at runtime.
What registers at runtime is a plugin: its `register()` runs inside `plugin()`, while the provider builds the panel ([plugins.md](plugins.md#register-runs-while-the-provider-builds-the-panel)).

Filament's `boot()` also installs per-request global state before it boots the plugins and runs its callbacks: `bootTenancy()`, `registerAssets()`, `FilamentColor::register()`, `FilamentIcon::register()`, `FilamentView::spa()`, the render hooks, and an `Action::configureUsing()` for database transactions.
Ours boots the plugins and calls the callbacks alone, in Filament's order.
The mode Filament pushes with `FilamentView::spa()` is a Panel value here, [`spa()`](spa-mode.md), which the Document reads when it renders.
Pushing a request's panel colors and icons into process-wide registries is the mutable global state [the shell is worker-safe](layout-templates.md#the-shell-is-turbo-indifferent-and-worker-safe) forbids, undebuggable once two panels share a worker.
Ours are container configuration instead — [`sylament.colors` and `sylament.icons`](../support/icon-manager.md) are read into `ColorManager`/`IconManager` at container build and never rewritten — and a panel's own colors and icons stay `Panel` values, which the managers read at render through support's `CurrentOverrides` contract ([semantics](#a-panels-colors-and-icons-layer-over-the-app-wide-ones-for-its-own-requests)).
Middleware is unported surface that will answer the same question when it lands: *configure at build, do not install at boot*, as [render hooks](#panel-hooks-stay-on-the-panel-not-pushed-at-boot) and [stylesheets](#a-panels-sheets-are-a-panel-value-the-document-reads-at-render) already do.

### `icons()` keeps an alias as written

Filament's `icons()` runs each alias through `IconManager::normalizeAlias()`, which maps its deprecated alias names onto their replacements.
Sylament has no deprecated alias, so `icons()` stores the alias as given.

### `icons()` takes a `Template`, rendered whenever the map is read

Filament's `icons()` takes `array<string, string | BackedEnum>`; Sylament's takes a `Markup` and a [`Template`](../support/helpers.md#template-names-a-template-that-a-getter-renders-once-per-request) too, as every map a component takes does, so a panel can give an alias inline SVG or a Twig file.
`getIcons()` renders each `Template` through the panel's template renderer, so [`IconManager`](../support/icon-manager.md#the-current-scopes-icon-wins-per-alias) and every other reader receive a name, an enum case or a `Markup`.
The panel keeps no rendered map, since it lives for the process: the renderer's memo renders each template once in a request and afresh on the next, as [a template logo](#a-logo-may-be-a-template-rendered-once-per-request) does.
`IconManager` reads the whole map for each alias it resolves, so the first icon a request resolves renders every template icon of its panel, used on the page or not.
[`PanelIconFinder`](../support/icon-manager.md#the-icon-lock-sees-every-icon-sylament-names) reads the map unrendered, through the `@internal` `getRawIcons()`, because it runs at cache warm-up, outside any request, and needs only the names.

### `getBrandName()` returns null where Filament falls back to the app name

Filament's `getBrandName()` ends `?? config('app.name')`, so an unconfigured panel still prints *Laravel* in its `<title>` and brand slot.
Symfony has no framework-owned application name to fall back to — there is no `framework.name`, and `kernel.project_dir`'s basename is a directory, not a product — so ours returns `null` and the [document template](routing.md) drops the title suffix entirely rather than printing a placeholder.
A consumer who wants one calls `brandName()`, which is the call a Filament user makes anyway the first time they see the default.
No configuration tree supplies one either: a panel is configured through its own setters, so an application-wide name is a `Panel::configureUsing()` registered from a `ConfiguresDefaults` service, which a panel's own `brandName()` after `id()` overrides.

### The brand name and a registered navigation group may be messages

`brandName()` and `globalSearchFieldSuffix()` take a `TranslatableInterface` beside the arms they already had (Filament's are `string | Htmlable | Closure | null` and `string | Closure | null`), and their getters keep returning `string|Markup|null` and `?string`, translated through the panel's own translator, so the document title, the logo and the search field read text.
`navigationGroups()` takes a message for a bare registered group, and `getNavigation()` matches its translation, read from `getNavigationGroups()`, against the items' translated groups; the array key stays the identity that matches by key, and a message cannot be a key.
`getNavigation()` buckets items by their translated group, so the translated text is a group's identity, as Filament's `__()`-translated group is, and two groups that translate to one text merge; a registered group's array key is the identity a user keeps stable across locales.
`getNavigationGroups()` answers a bare message as its translation, so its return is Filament's `array<string | int, NavigationGroup | string>`; a `NavigationGroup` comes back as registered, answering translated text from `getLabel()`, and the getter is the registration-time surface [`getNavigation()` reads](#navigation-is-assembled-on-the-panel-not-by-a-navigationmanager).
A panel built with `new` has no translator, so a message throws a `LogicException` naming the class, while a string renders as it is.
A closure answering a `Markup` for the suffix is a `TypeError`, as strict types make it; Filament's coerces it to an escaped string.

### The catalogue is found by the bundle's translations directory and holds the texts panels renders

`hasTranslations()` registers Filament's `filament-panels` namespace; the port [registers nothing](../../internals/i18n.md#every-package-ships-its-catalogue-in-translations-which-loads-with-no-wiring), and [`translations/sylament-panels+intl-icu.en.yaml`](../../../packages/panels/translations/sylament-panels+intl-icu.en.yaml) is the `sylament-panels` domain.
The unported surface's keys (authentication, tenancy, widgets, database notifications, `create_another`, the dashboard filter and the view page) join it with their code.
Two texts have no Filament key and take port-added keys in the catalogue's shape: `layout.actions.sidebar.toggle.label` for the mobile drawer's one toggle button, where Filament's topbar labels a pair by its expand and collapse keys, which the port uses for the desktop collapse buttons, and `global_search.result.detail_label`, which [global-search.md](global-search.md#a-result-title-or-detail-value-may-be-a-message-and-the-component-translates-it) records.
Four texts keep the port's English under Filament's key: `layout.navigation.label` (`Navigation`, Filament `Sidebar navigation`), `layout.actions.open_user_menu.label` (`Open user menu`, Filament `User menu`), `resources.pages.edit_record.form.actions.save.label` (`Save`, Filament `Save changes`) and `global_search.field.instructions`, whose arrow sentence [global-search.md](global-search.md#the-keyboard-instructions-say-the-arrows-stop-on-result-actions) records.
The ` — ` title separator is a literal, not a text key; the document's `lang` and `dir` are [routing.md](routing.md#the-documents-lang-and-dir-follow-the-locale-switcher-and-dir-comes-from-icu-not-a-catalogue-key)'s.
