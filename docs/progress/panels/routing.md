---
description: 'The panel route loader, the page controller every panel route points at, the home route, the listener that boots a panel route''s panel, and the document template the controller renders.'
ports:
  - vendor/filament/filament/routes/web.php
  - vendor/filament/filament/src/Panel/Concerns/HasRoutes.php
  - vendor/filament/filament/src/Panel/Concerns/HasMiddleware.php
  - vendor/filament/filament/src/Pages/Concerns/HasRoutes.php
  - vendor/filament/filament/src/Resources/Resource/Concerns/HasRoutes.php
  - vendor/filament/filament/src/Http/Controllers/RedirectToHomeController.php
  - vendor/filament/filament/resources/views/components/layout/base.blade.php
owns:
  - packages/panels/src/Controllers/PageController.php
  - packages/panels/src/Controllers/RedirectToHomeController.php
  - packages/panels/src/EventListener/
  - packages/panels/src/Panel/Concerns/HasRoutes.php
  - packages/panels/src/Routing/
  - packages/panels/src/Testing/
  - packages/panels/templates/partials/Document/index.html.twig
---
# Routing (panels)

[`PanelRouteLoader`](../../../packages/panels/src/Routing/PanelRouteLoader.php) turns every registered panel into routes, [`PageController`](../../../packages/panels/src/Controllers/PageController.php) is the action each of them points at, and the [Document template](../../../packages/panels/templates/partials/Document/index.html.twig) is the `<html>` shell the controller renders around the page.
The page chrome the page's own component renders is [custom-pages.md](custom-pages.md#the-block-contract-is-the-page-bodys-public-api)'s.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`HasRoutes`](../../../packages/panels/src/Panel/Concerns/HasRoutes.php): `path()` / `getPath()` | [`Panel/Concerns/HasRoutes.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasRoutes.php) | done | — | [diverges](#the-route-import-carries-no-prefix-because-the-panel-path-is-authoritative) |
| [`HasRoutes`](../../../packages/panels/src/Panel/Concerns/HasRoutes.php): `domain()` / `domains()` / `getDomains()` | [`Panel/Concerns/HasRoutes.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasRoutes.php) | done | — | [diverges](#a-domain-is-a-literal-host-and-the-routes-keep-the-one-they-were-built-with) · [semantics](#a-panel-on-a-domain-mounts-before-a-panel-on-none-and-two-panels-on-one-host-and-path-throw) |
| [`HasRoutes`](../../../packages/panels/src/Panel/Concerns/HasRoutes.php): `generateRouteName()` / `route()` / `registerRoutesForDomain()` | [`Panel/Concerns/HasRoutes.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasRoutes.php) and `FilamentManager::getCurrentDomain()` | done | — | [semantics](#a-panel-on-two-or-more-domains-mounts-one-route-set-per-domain-named-after-it) · [diverges](#the-current-domain-is-the-first-wherever-the-host-is-none-of-the-panels-domains) · [diverges](#route-takes-an-array-of-parameters-and-geturl-and-getredirecturl-take-no-tenant) |
| [`HasRoutes`](../../../packages/panels/src/Panel/Concerns/HasRoutes.php): `routes()` / `getRoutes()` | [`Panel/Concerns/HasRoutes.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasRoutes.php) and [`routes/web.php`](../../../vendor/filament/filament/routes/web.php)'s `getRoutes()` loop | done | — | [diverges](#a-routes-closure-builds-on-symfonys-routingconfigurator-and-mounts-before-the-pages) |
| [`HasRoutes`](../../../packages/panels/src/Panel/Concerns/HasRoutes.php): `homeUrl()` / `getHomeUrl()`, `getUrl()` and `getRedirectUrl()` | [`Panel/Concerns/HasRoutes.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasRoutes.php) | done | — | [semantics](#geturl-is-the-home-route-or-the-root-page-and-gethomeurl-only-the-panels-own-value) · [diverges](#route-takes-an-array-of-parameters-and-geturl-and-getredirecturl-take-no-tenant) |
| [`RedirectToHomeController`](../../../packages/panels/src/Controllers/RedirectToHomeController.php) and the `home` route | [`Http/Controllers/RedirectToHomeController.php`](../../../vendor/filament/filament/src/Http/Controllers/RedirectToHomeController.php) and [`routes/web.php`](../../../vendor/filament/filament/routes/web.php)'s `home` route | done | — | [diverges](#the-home-route-answers-404-where-filament-would-redirect-it-to-itself) |
| [`BootCurrentPanelListener`](../../../packages/panels/src/EventListener/BootCurrentPanelListener.php): every panel route boots its panel | [`Http/Middleware/SetUpPanel.php`](../../../vendor/filament/filament/src/Http/Middleware/SetUpPanel.php) on the panel's route group | done | — | [semantics](#every-panel-route-boots-its-panel-before-its-controller-runs) |
| [`RestoreLiveComponentPanelListener`](../../../packages/panels/src/EventListener/RestoreLiveComponentPanelListener.php): an application's own live component keeps its panel through its live requests | [`Http/Middleware/SetUpPanel.php`](../../../vendor/filament/filament/src/Http/Middleware/SetUpPanel.php) as the persistent middleware [`FilamentServiceProvider.php`](../../../vendor/filament/filament/src/FilamentServiceProvider.php) registers | done | — | [semantics](panel.md#an-applications-own-live-component-in-a-panel-page-carries-the-panel-through-its-live-requests) |
| A test reaching a panel on domains | no Filament counterpart: Laravel's test client takes its host from `APP_URL` | done | — | [semantics](#a-test-reaches-a-panel-on-domains-through-a-client-given-one-of-them) |
| A test driving a component on the live route: [`LivePagePathPreparer`](../../../packages/panels/src/Testing/LivePagePathPreparer.php) stamps its mount with its page and gives the tester that page's prefix | no Filament counterpart: Livewire's tester posts to Livewire's one update route | done | — | [semantics](#a-test-drives-a-panel-components-live-requests-under-the-page-it-belongs-to) |
| [`PanelRouteLoader`](../../../packages/panels/src/Routing/PanelRouteLoader.php), the page family | [`routes/web.php`](../../../vendor/filament/filament/routes/web.php)'s page loop and [`Pages/Concerns/HasRoutes.php`](../../../vendor/filament/filament/src/Pages/Concerns/HasRoutes.php)' `registerRoutes()` / `routes()` | done | — | [semantics](#panelrouteloader-mounts-the-whole-panel-surface-in-one-pass-over-the-panel-registry) · [diverges](#the-route-import-carries-no-prefix-because-the-panel-path-is-authoritative) |
| [`PanelRouteLoader`](../../../packages/panels/src/Routing/PanelRouteLoader.php), the resource family and its nesting | [`Resources/Resource/Concerns/HasRoutes.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasRoutes.php)' `registerRoutes()` / `routes()` | done | — | [semantics](#panelrouteloader-mounts-the-whole-panel-surface-in-one-pass-over-the-panel-registry) · [nested-resources.md](nested-resources.md) |
| [`PanelRouteLoader`](../../../packages/panels/src/Routing/PanelRouteLoader.php), the route-name and literal-path collision guard | no Filament counterpart | done | — | [diverges](#two-mounts-deriving-one-route-name-or-one-literal-path-throw-and-placeholder-equivalent-paths-stay-unguarded) |
| [`PanelRouteLoader`'s placeholder guard](../../../packages/panels/src/Routing/PanelRouteLoader.php) | no Filament counterpart | done | — | [diverges](#the-loader-refuses-a-placeholder-the-page-cannot-mount-which-filament-does-not) · [diverges](#the-loader-narrows-a-record-placeholder-a-separator-follows-because-the-compilers-default-excludes-it) |
| [`PageController`](../../../packages/panels/src/Controllers/PageController.php) | no Filament counterpart: a Filament page is its own route action | done | — | [diverges](#a-panel-page-is-rendered-by-a-controller-not-routed-to-directly) · [semantics](#the-controller-reads-the-document-values-off-the-un-mounted-page) |
| [`PageController`](../../../packages/panels/src/Controllers/PageController.php), the route parameters as component props | no Filament counterpart | done | — | [semantics](#componentprops-hands-the-page-every-route-parameter-not-starting-with-_) |
| [`PageController`](../../../packages/panels/src/Controllers/PageController.php), the mount-time HTTP exception unwrap | no Filament counterpart | done | — | [diverges](#a-mount-time-http-exception-is-unwrapped-from-twigs-render-error) |
| [Document template](../../../packages/panels/templates/partials/Document/index.html.twig) | [`components/layout/base.blade.php`](../../../vendor/filament/filament/resources/views/components/layout/base.blade.php) | in progress | — | [detail](#the-document-carries-the-panels-head-but-not-its-csrf-meta-or-broadcasting) · [diverges](#the-document-calls-importmap-unguarded) |
| The document's panel head: the favicon, the panel marker, `sylament_styles(theme:, assets:)`, the font preloads and provider HTML, the `:root` style, the panel's entries and the `sy-panel-<id>` body class | `base.blade.php`'s favicon, theme, font and `:root` lines and its `fi-panel-<id>` class | done | — | [panel.md](panel.md#the-document-prints-the-panels-favicon-fonts-and-sidebar-width-in-its-head) · [panel.md](panel.md#a-panel-page-loads-the-panels-own-entries-never-the-applications-app) |
| The document's Turbo tracking of the panel head | no Filament counterpart: Livewire's `wire:navigate` replaces Turbo Drive | done | — | [semantics](#a-panel-head-is-tracked-for-turbo-and-an-application-page-is-not) |
| The document's regions, `document_head` and `document_body`, and its four inner blocks | no Filament counterpart: a Blade layout has no blocks | done | — | [semantics](#the-document-is-six-region-blocks-around-its-render-hook-positions) |
| The document's `@stack('styles')` and `@stack('scripts')` and its `x-cloak` style | `base.blade.php`'s stacks and `[x-cloak]` rules | done | — | [semantics](#the-document-is-six-region-blocks-around-its-render-hook-positions) · [support-bundle.md](../support/support-bundle.md#the-base-layer-is-scoped-to-sy-and-adds-the-cloak-and-color-scheme-rules) |
| The document's render-hook positions, scoped to the page | `base.blade.php`'s `FilamentView::renderHook()` calls | done | — | [semantics](#the-document-is-six-region-blocks-around-its-render-hook-positions) · [diverges](#the-scripts-hooks-sit-around-the-importmap-in-head) |
| The document's layout dispatch over `layoutProps` | Livewire's `->layout($this->getLayout(), …)` | done | — | [custom-pages.md](custom-pages.md#every-layout-takes-one-five-prop-contract) |
| The document's `<html>` attributes from `getExtraHtmlAttributes()` | no Filament counterpart | done | — | [page.md](page.md#getextrahtmlattributes-sets-the-documents-root-attributes-beside-its-lang) |
| The document's first-paint theme script, support's `ThemeScript` partial with the panel's dark-mode settings | `base.blade.php`'s dark-mode scripts | done | — | [panel.md](panel.md#a-panels-dark-mode-settings-reach-html-the-first-paint-script-and-the-switcher) · [theme-switcher.md](../support/theme-switcher.md#the-first-paint-is-one-script-and-it-agrees-with-the-controller) |
| The sidebar's first-paint head script, panels' `SidebarScript` partial with the variant's `isCollapsible` | the inline script after `livewire/sidebar.blade.php`'s navigation | done | — | [layout-templates.md](layout-templates.md#the-sidebars-stored-state-is-applied-by-a-head-script-before-the-first-paint) |
| The document's CSP nonce on its script and style sinks | `Vite::cspNonce()` on the scripts of `base.blade.php`; its `<style>` sinks carry no nonce there | done | — | [semantics](#a-panel-page-runs-under-a-nonce-policy-with-strict-dynamic-and-inline-style-attributes) |
| The document's notifications outlet | `@livewire(Notifications::class)` in `base.blade.php` | done | — | [semantics](#the-notifications-outlet-is-the-documents-and-the-actions-outlet-is-not) |
| The document `<title>` reduces a `Markup` page title and brand name to their text | [`base.blade.php`](../../../vendor/filament/filament/resources/views/components/layout/base.blade.php)'s `trim(strip_tags(…))` | todo | — | [detail](#the-document-title-prints-a-markup-page-title-or-brand-name-raw) |
| The document's `lang` and `dir` from the locale switcher's locale | [`base.blade.php`](../../../vendor/filament/filament/resources/views/components/layout/base.blade.php)'s `<html lang dir>` | done | — | [diverges](#the-documents-lang-and-dir-follow-the-locale-switcher-and-dir-comes-from-icu-not-a-catalogue-key) |
| Access control on a panel's live requests: the live route, [`LivePagePathListener`](../../../packages/panels/src/EventListener/LivePagePathListener.php) and [`LivePagePathGuard`](../../../packages/panels/src/EventListener/LivePagePathGuard.php) | [`Panel/Concerns/HasMiddleware.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasMiddleware.php)'s `authMiddleware()` and persistent middleware | done | — | [semantics](#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules) · [semantics](#a-live-request-runs-only-where-its-own-panel-answers-its-pages-path) · [page.md](page.md#a-live-request-is-refused-on-a-host-that-is-none-of-its-panels-domains) |
| `authenticatedRoutes()`, `getAuthenticatedRoutes()` and the loop of `routes/web.php` that runs them | [`Panel/Concerns/HasRoutes.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasRoutes.php) and [`routes/web.php`](../../../vendor/filament/filament/routes/web.php) | skipped | — | [diverges](resource.md#route-middleware-is-the-applications-firewall-and-path-rules) |
| The panel's route middleware, `getMiddleware()` | [`routes/web.php`](../../../vendor/filament/filament/routes/web.php) | todo | — | [panel.md](panel.md#surface) |
| The `auth.login` and `auth.logout` routes of `routes/web.php` | [`routes/web.php`](../../../vendor/filament/filament/routes/web.php) | done | — | [authentication.md](authentication.md#surface) |
| The `auth.` routes of the account pages in `routes/web.php`: password reset, registration, profile, email verification and email-change verification | [`routes/web.php`](../../../vendor/filament/filament/routes/web.php) | done | — | [semantics](account-pages.md#the-account-pages-are-mounted-for-a-panel-that-calls-their-methods) |
| The `auth.multi-factor-authentication.set-up-required` route | [`routes/web.php`](../../../vendor/filament/filament/routes/web.php) | blocked | multi-factor authentication | [authentication.md](authentication.md#surface) |
| `getAuthMiddleware()` | [`HasMiddleware`](../../../vendor/filament/filament/src/Panel/Concerns/HasMiddleware.php) | skipped | — | [authentication.md](authentication.md#a-firewall-authenticates-keeps-the-session-and-saves-the-target-path) |
| A page's `$routeMiddleware` / `$withoutRouteMiddleware`, `getRouteMiddleware()` and `getWithoutRouteMiddleware()` | [`Pages/Concerns/HasRoutes.php`](../../../vendor/filament/filament/src/Pages/Concerns/HasRoutes.php) | skipped | — | [diverges](resource.md#route-middleware-is-the-applications-firewall-and-path-rules) |
| The tenancy arms of `routes/web.php` and of a page's `routes()`: `tenantRoutes()` / `authenticatedTenantRoutes()` with their getters, the tenant prefix or domain group, tenant billing and profile routes, `RedirectToTenantController`, the root page's `fallback()` and the tenant-subscription gates of a page and of a resource (`getTenantSubscribedMiddleware()`, `isTenantSubscriptionRequired()`) | [`routes/web.php`](../../../vendor/filament/filament/routes/web.php), [`Pages/Concerns/HasRoutes.php`](../../../vendor/filament/filament/src/Pages/Concerns/HasRoutes.php) and [`Resources/Resource/Concerns/HasRoutes.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasRoutes.php) | blocked | panel tenancy | — |
| A page's [`isEmailVerificationRequired()`](../../../packages/panels/src/Pages/Page.php) | [`Pages/Concerns/HasRoutes.php`](../../../vendor/filament/filament/src/Pages/Concerns/HasRoutes.php) | done | — | [email-verification.md](email-verification.md#an-unverified-user-is-held-on-a-page-load-and-on-every-live-request-under-its-path) |
| A page's `getEmailVerifiedMiddleware()` | [`Pages/Concerns/HasRoutes.php`](../../../vendor/filament/filament/src/Pages/Concerns/HasRoutes.php) | skipped | — | [email-verification.md](email-verification.md#the-gate-is-a-request-listener-and-takes-no-middleware-name) |
| A page's multi-factor gate: `getMultiFactorAuthenticationRequiredMiddleware()` and `isMultiFactorAuthenticationRequired()` | [`Pages/Concerns/HasRoutes.php`](../../../vendor/filament/filament/src/Pages/Concerns/HasRoutes.php) | blocked | multi-factor authentication | [authentication.md](authentication.md#surface) |
| The page and resource configuration loops of `routes/web.php`, with the `page-configuration:` and `resource-configuration:` route middleware | [`routes/web.php`](../../../vendor/filament/filament/routes/web.php) | blocked | clusters | [custom-pages.md](custom-pages.md#the-configuration-object-is-not-ported) |

## Blocks

An application overrides a block from `templates/bundles/SylamentPanelsBundle/partials/Document/index.html.twig` with `{% extends '@!SylamentPanels/partials/Document/index.html.twig' %}`, and `{{ parent() }}` keeps what the block holds.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `document_head` | [`partials/Document/index.html.twig`](../../../packages/panels/templates/partials/Document/index.html.twig) | the `<head>` | everything inside `<head>`, from `panels::head.start` to `panels::head.end` | no |
| `document_title` | [`partials/Document/index.html.twig`](../../../packages/panels/templates/partials/Document/index.html.twig) | the document title | the text of `<title>`: the page title, then the brand name when the panel has one | no |
| `document_stylesheets` | [`partials/Document/index.html.twig`](../../../packages/panels/templates/partials/Document/index.html.twig) | the stylesheets | `sylament_styles()` with the panel's theme, the panel's `assets()` sheets and the Turbo tracking, the font preloads and provider HTML, and the panel's `:root` style, the palette and `:root` styles nonced under `{% guard function csp_nonce %}`, between `panels::styles.before` and `panels::styles.after` | no |
| `document_javascripts` | [`partials/Document/index.html.twig`](../../../packages/panels/templates/partials/Document/index.html.twig) | the scripts | `document_importmap`, between `panels::scripts.before` and `panels::scripts.after` | no |
| `document_importmap` | [`partials/Document/index.html.twig`](../../../packages/panels/templates/partials/Document/index.html.twig) | the importmap | `importmap()` of the panel's entries, with the script nonce under `{% guard function csp_nonce %}` | no |
| `document_body` | [`partials/Document/index.html.twig`](../../../packages/panels/templates/partials/Document/index.html.twig) | the `<body>` content | `panels::body.start`, the layout dispatch, the notifications outlet and `panels::body.end` | no |

## Details

### The document title prints a `Markup` page title or brand name raw

Filament builds the document `<title>` from `trim(strip_tags($livewire->getTitle()))` and `trim(strip_tags(filament()->getBrandName()))` (`base.blade.php`'s `<title>`), so a title or brand name given as `Htmlable` reads as its text in the browser tab.
The port's [`Document`](../../../packages/panels/templates/partials/Document/index.html.twig) prints `pageTitle` and `panel.getBrandName` with `{{ }}` in its `document_title` block, which renders a `Markup` raw, and a `<title>` shows its tags as text.
Next step: pass both through `sy_plain_text` (support's `MarkupExtension`) and trim them, and pin a `Markup` title with an entity.

### The document carries the panel's head but not its CSRF meta or broadcasting

`Document/index.html.twig` renders the title (the page title, then the brand name when the panel has one), the panel's favicon and marker, the `csp-nonce` and `turbo-prefetch` metas, the first-paint theme script, the sidebar's [first-paint script](layout-templates.md#the-sidebars-stored-state-is-applied-by-a-head-script-before-the-first-paint), the panel's stylesheets, fonts and `:root` style ([panel.md](panel.md#the-document-prints-the-panels-favicon-fonts-and-sidebar-width-in-its-head)), the importmap of the panel's entries, a `<body>` carrying the `sy` marker, [`sy-pa-document`](assets.md#the-panels-font-is-inter-and-it-is-scoped-to-the-panels-document), `sy-panel-<id>` and whatever [`getExtraBodyAttributes()`](custom-pages.md#the-document-body-always-carries-the-sy-marker) answered, then the [`sylament--panels--spa` controller](spa-mode.md#the-spa-controller-is-eager-and-sits-last-on-the-body), the page's layout with the page's live component in its content block, and the notifications outlet, in the regions [the region table](#the-document-is-six-region-blocks-around-its-render-hook-positions) lists.
The layout is the component the page's [`getLayout()`](custom-pages.md#every-layout-takes-one-five-prop-contract) names, handed the `maxContentWidthClass` the controller [resolved for this request](simple-page.md#the-width-resolution-is-one-ladder-in-the-controller) among its five props.

Filament's `base.blade.php` also carries what the unported panel traits configure: the CSRF meta tag and broadcasting.
Each lands with the `Panel/Concerns` trait that configures it, in the region the table names.

## Semantics

### A page's live requests go to its own path, under the application's path rules

Every page names the live route, `SylamentPanelsBundle::LIVE_ROUTE` (`sylament_live`), in its tag ([`PageComponentPass`](page.md#pages-register-as-live-components-through-a-compiler-pass-over-a-per-class-attribute)), and UX serves a component only on the route its tag names, so a page's props answer 404 on `/_components`.
So does every other live component Sylament draws on a page: a relation manager in the tag [`RelationManagerComponentPass`](relation-manager.md#a-manager-must-carry-aslivecomponent-and-the-pass-enforces-it) writes, the [global search](global-search.md#the-field-posts-under-its-panels-home-path), the [user menu](layout-templates.md#a-menu-action-runs-on-the-menus-own-live-root-under-its-panels-home-path-and-only-for-a-signed-in-user) and the [live sidebar and topbar](layout-templates.md#the-topbar-and-the-sidebar-are-live-on-a-page-of-the-panel-serving-them) in their `#[AsLiveComponent]`.
An application's own live component used in panel pages opts in by naming the route in its own `#[AsLiveComponent(route:)]`, and is then stamped and posts under its page's path like Sylament's.
One that keeps UX's `ux_live_component` route boots its page's panel through its signed `data-sy-panel` ([semantics](panel.md#an-applications-own-live-component-in-a-panel-page-carries-the-panel-through-its-live-requests)), while its live requests go to UX's prefix (`/_components` in the recipe), where only a rule on that prefix covers them, and `sylament:check` notes such a rule ([panel-checks.md](panel-checks.md#a-rule-on-_components-is-a-note-since-it-covers-only-the-applications-own-components)).
[`PanelRouteLoader`](../../../packages/panels/src/Routing/PanelRouteLoader.php) mounts that route after every panel's routes at `/{_sylament_live_prefix}/{_live_component}/{_live_action}`, so a live request of the page at `/admin/settings` posts to `/admin/settings/_live/<component>/<action>`: the page's path, the segment `_live`, then UX's own two parts.
The segment is Sylament's own rather than UX's `_components`, so a page at the site root, which every panel without `path()` has, posts to `/_live/…` beside UX's route rather than onto it.
The prefix's requirement admits only a path under a registered panel's path, so the route never claims an application URL that merely holds the segment; once a panel sits at the root, every path is under it, on every host, since one route serves every panel.

[`LivePagePathListener`](../../../packages/panels/src/EventListener/LivePagePathListener.php) fills the prefix as `LocaleListener` fills `_locale`: right after the router, it puts it on the router context, so every URL generated for the page (its root's `data-live-url-value`, `component_url()`, the root element of a response that skips the render) is the page's path followed by the segment.
On a page load it takes the prefix the router matches for a live `POST` under the request's path, which leaves out any prefix the application imports `sylament_panels.yaml` with (`/en`, a localized prefix, `/{_locale}`), so the URL is `/en/admin/settings/_live/…` and never names the import prefix twice; on a live request it takes the route's own variable.
It removes the parameter at every main request and puts back its parent request's on `kernel.finish_request`, so a worker carries no page's prefix into the next request and a sub-request leaves its parent's in place; outside a page, generating the route throws `MissingMandatoryParametersException`.

The listener also records the page's path on the request: decoded, without a trailing slash, `/` for the site root, and on a live request the path up to the segment.
A template reads it through [`sy_current_page_path()`](../../../packages/panels/src/Twig/Extension/PanelExtension.php), the current request's, else the main request's, as the stamp below reads it, so a sub-request that names no page of its own keeps its page's, and `null` outside a page.
[`RestoreLiveComponentPanelListener`](../../../packages/panels/src/EventListener/RestoreLiveComponentPanelListener.php) stamps it into every component on the route as it mounts, under `data-sy-page`, which UX signs into the props and the listener hides from the root element, as it does an application component's panel; a child mounted during a live request takes that request's page path, which is its page's.
[`LivePagePathGuard`](../../../packages/panels/src/EventListener/LivePagePathGuard.php) runs after the firewall (priority 8) and before UX's own `kernel.request` listener (0, which hydrates a `_batch`), so a guest meets the firewall's answer first, and answers 404 to a request on the route whose raw props (the `props` query parameter, else the `data` body field, as UX reads them) carry no stamp, or one that is not exactly the request's page path.
It only compares what the props say, because they are unverified there: UX verifies their checksum, which covers the stamp, before it sets any prop, so a forged stamp dies before anything hydrates.
It checks the main request alone, since a sub-request on the route is UX's batch running one action of a request it already checked.
A page whose URL holds `%252F`, for a parameter whose value is a literal `%2F`, answers 404 to its own live requests: Symfony's URL generator writes the sequence back as `%2F`, which reads as a slash, so the live URL names another path than the stamp.
A value with a percent sign elsewhere, a space, `?`, `#` or a letter outside ASCII keeps its path.

So props a page handed out run only under that page's path: an anonymous replay meets the firewall's rule on that path, a replay under another page's or panel's path meets the guard, a rule on one page (`^/admin/settings`) holds for its live requests, and a guest page's live requests fall under its own `PUBLIC_ACCESS` rule.
Those of the shell a page draws are its own too, so a public page in a gated panel serves a guest the refresh of the live sidebar and topbar, whose navigation and badges its page load already draws, under its public rule.
The global search and the user menu are the components that post under no page's path: each is stamped with its panel's home path, the path of the panel's `home` route written as a page's stamp is, and posts to `<home path>/_live/…` wherever it is drawn, so its live requests fall under the panel-wide rule and the guard compares its stamp with that path ([global-search.md](global-search.md#the-field-posts-under-its-panels-home-path)).
`LivePagePathListener` puts the home's prefix on the router context while UX writes the root element of either, and the page's back once the write is done; when the write throws, the listener after it never runs, so on `kernel.exception`, ahead of the listeners that render the failure, it puts back the failed request's own prefix, else its main request's, and an error page drawn for the failure posts its live components under the page their stamps name.
A failure the application catches before it reaches the kernel leaves the rest of that request's live URLs under the home path, where their page stamps fail the guard, so it fails closed.
A search answers what no page load draws, the records of every resource the panel registers, so a guest on a public page of a gated panel meets the panel-wide rule there, and a panel no rule gates keeps its search for a guest.
The user menu's items run the panel's own actions, which a public page's rule must not open to a user the panel refuses, so such a user meets the panel-wide rule when an item of the menu that page draws is clicked ([layout-templates.md](layout-templates.md#a-menu-action-runs-on-the-menus-own-live-root-under-its-panels-home-path-and-only-for-a-signed-in-user)).
Only a prefix-shaped rule holds: one anchored with `$`, or keyed on `route`, `attributes` or `methods`, draws another answer for the live URL than for the page URL, which `sylament:check` reports as an error for each such page ([panel-checks.md](panel-checks.md#a-rule-must-hold-for-a-pages-live-requests-as-for-the-page)).
Filament applies a panel's `authMiddleware()` to every Livewire update as persistent middleware ([`HasMiddleware.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasMiddleware.php)); here the application's `access_control` reaches the same requests by their path.
UX's props checksum still binds no user, session or time, so the path's rules, not the props, decide who a live request runs for, and a table action's record key, which travels in the action's arguments outside the checksum, has authorization check the record itself on every call.

### A live request runs only where its own panel answers its page's path

[A panel on a domain mounts before one on none](#a-panel-on-a-domain-mounts-before-a-panel-on-none-and-two-panels-on-one-host-and-path-throw), so on that domain it answers a path both have, under whatever rules the application gives that host.
The path does not say whose page handed the props out, so [`LivePagePathGuard`](../../../packages/panels/src/EventListener/LivePagePathGuard.php) also matches it as a page load on the request's host, and answers 404 when the route is another panel's than the one the raw props name: the id stamped into an application's component, else the `panelId` prop.
Without that, the props of a gated panel's search, which a public page of that panel hands a guest, would run under the rules of the panel that answers its home path there, and so would those of a page or a user menu.
The id is as unverified as the stamp, and a forged or removed one fails UX's checksum before anything runs.

Two requests have nothing to compare and go on.
Props that name no panel are none a page hands out: a component takes its page's stamp only in a request a panel serves, which names that panel in the same props.
Where no panel's route answers the path, either the host is none of the domains of the props' panel, or it serves that panel and a route of the application's own stands on the path there.
In the first case the panel is [refused on the host](page.md#a-live-request-is-refused-on-a-host-that-is-none-of-its-panels-domains) with a 404, a component with the `panelId` prop while that prop hydrates, before any `onUpdated` or `#[PostHydrate]` hook.
An application's own is refused [once it has hydrated](panel.md#an-applications-own-live-component-in-a-panel-page-carries-the-panel-through-its-live-requests), before its live action but after those hooks, which have run with the values the client wrote.
Where the rule gating the page is keyed on the panel's `host`, the other host does not ask it, so on a panel without `emailVerification()` those hooks run there for a guest who holds the props.
In the second case the application's rule for that path on that host decides, as it does for the panel's other pages, which that host serves too: a rule that opens the path and what is under it to a guest opens the panel's live requests there with its pages.

The cost falls on a panel whose home path a route of another panel answers: the host still serves the pages it alone has there, while their search and user menu, which post under that path, answer 404.
A panel on no domain meets it on the host of a panel on a domain that has the same path.
Two panels on the same hosts meet it on all of them when a page of the one mounted first stands at the other's root and the other has only the home redirect there, which the loader lets pass; with a page of its own at that root, the loader [refuses the two pages](#two-mounts-deriving-one-route-name-or-one-literal-path-throw-and-placeholder-equivalent-paths-stay-unguarded) by name.
Panels whose routes never meet on one host lose nothing.

### `PanelRouteLoader` mounts the whole panel surface in one pass over the panel registry

[`PanelRouteLoader`](../../../packages/panels/src/Routing/PanelRouteLoader.php) is a service route loader — tagged `routing.route_loader`, imported with the `service` type — so the whole panel surface reaches the router in one pass over `PanelRegistry::all()`.
For every page a panel registers it mounts one `GET` route at the panel path plus the page's route path, named [`Page::getRouteName($panel)`](page.md), carrying three defaults: `_controller` (always `PageController`), `_sylament_panel` (the id [`CurrentPanel`](panel.md#the-current-panel-is-derived-from-the-request-not-stored-on-a-manager) reads back) and `_sylament_page` (the page class the controller resolves).
The two halves are joined by trimming the concatenation on both sides and re-prefixing a single `/`, which is what makes the two degenerate cases work: `Dashboard`'s `/` route path collapses onto the panel root rather than leaving a trailing slash (`path('admin')` puts the dashboard at `/admin`), and a panel left at the default empty path mounts at the site root — `''` joined with `/settings-page` is `/settings-page`, not `//settings-page`, and its dashboard is `/`.
Trimming only the trailing slash would leave that leading pair in the joined path, where only `Route::setPath()`, which collapses leading slashes, would save it.

Every resource a panel registers mounts a second family in the same pass, one `GET` route per [`getPages()`](resource.md) entry.
The name is `Resource::getRouteBaseName($panel)` plus the registration **key** — `sylament.<panel>.resources.<slug>.index`, `….create`, `….edit` — and the path joins three pieces through the same trim-and-re-prefix, so an `index` registered at `/` collapses onto the resource root (`/admin/articles`) while `/{record}/edit` keeps its placeholder (`/admin/articles/{record}/edit`).
The defaults are the page family's three verbatim: `_sylament_page` names the **page** class, never the resource, which is what lets one `PageController` serve both families — a resource page finds its resource through its own `$resource` static, not off the route.
Building these routes resolves each resource **out of the container**, the loader holding [`ResourceRegistry`](resource.md) beside the panel one, because a slug and a page map are instance methods here where Filament's are statics: route loading is therefore the first thing in a request that instantiates a resource service, and `getPages()` runs once at route-build time rather than per request.

A resource that [names a parent](nested-resources.md) mounts the same family one level deeper: the loader walks the registration chain root-first, prefixing `<parent slug>/{<parent parameter>}` per ancestor, so `sylament.admin.resources.articles.sections.edit` sits at `/admin/articles/{article}/sections/{record}/edit`.
The route name is the parent's plus the kebab-cased **relationship**, not the child's slug, and [the duplicate-name guard](#two-mounts-deriving-one-route-name-or-one-literal-path-throw-and-placeholder-equivalent-paths-stay-unguarded) is what keeps two children of one parent apart.
Such a route carries a fourth default, `_sylament_parent_params` — the ancestor parameter names, root-first — which `PageController` reads to fold exactly those route parameters into the page's one `parentRecords` prop, unsetting each so none lands in the component's attribute bag.
A flat route carries neither.
The loader refuses two shapes Filament builds silently: a chain naming a resource the panel does not register, and a parent parameter colliding with `record` or with an ancestor's.

Two things beyond mounting.
Every page class file, every resource class file, every provider class file and the file of every [`routes()` closure](#a-routes-closure-builds-on-symfonys-routingconfigurator-and-mounts-before-the-pages) is added to the collection as a `FileResource`: the routes are derived from method bodies (`getSlug()`, `$routePath`, `getPages()`, `panel()`) that Symfony's `ObjectLoader` cannot see — it tracks only the loader class and its parents — so without them a dev-mode route cache would survive a renamed slug.
And an entry that is not the subclass it claims to be throws a `LogicException` naming the class, at route-build time rather than at the request that finally hits it: `pages()` entries against `Page`, `resources()` entries against `Resource`, and a resource's own `getPages()` entries against `Page`.
A third refusal has the same shape: [every `{placeholder}` in a mounted path must reach the page](#the-loader-refuses-a-placeholder-the-page-cannot-mount-which-filament-does-not) — through a parent key the loader folds itself, a `mount()` parameter, or a public property — else ux paints the leftover onto the live root as a stray HTML attribute and nothing reports it.

### A panel on two or more domains mounts one route set per domain, named after it

[`PanelRouteLoader`](../../../packages/panels/src/Routing/PanelRouteLoader.php) builds a panel once per domain, inside [`registerRoutesForDomain()`](../../../packages/panels/src/Panel/Concerns/HasRoutes.php), and binds each set to its domain with `setHost()`, so a domain panel's routes match on that host alone, in any letter case.
[`generateRouteName()`](../../../packages/panels/src/Panel/Concerns/HasRoutes.php) is `sylament.<panel>.<name>` for a panel on no domain or one, and `sylament.<panel>.<domain>.<name>` for a panel on two or more, as Filament's `filament.<panel>.<domain>.<name>`.
[`Page::getRouteName()`](page.md#getnavigationitems-takes-the-panel-rather-than-reaching-a-facade) and [`Resource::getRouteBaseName()`](resource.md#the-route-base-name-is-composed-in-one-place) compose through it, so every name is unchanged for zero or one domain, and adding a panel's second domain renames each of its routes; `$panel->route('pages.settings')` is the spelling that survives it.
While the loader builds a domain's set, the name carries that domain; anywhere else it carries the current domain: the router context's host when it is one of the panel's domains, compared in lower case and named as the panel spells it, else [the first domain](#the-current-domain-is-the-first-wherever-the-host-is-none-of-the-panels-domains).
The context's host is the current request's, or `framework.router.default_uri`'s in the console, whose scheme, port and base path a domain route keeps.
A link from one host to a route on another is generated as `//host/path` where Laravel would answer `/path`, because Symfony's `UrlGenerator` keeps the host whenever it differs from the context's, and `route(absolute: false)` and a navigation item's URL do so too.

### A panel on a domain mounts before a panel on none, and two panels on one host and path throw

The loader adds every panel's routes bound to a domain before every panel's routes bound to none, keeping each group in registration order, so a panel on no domain at `''` never answers a domain panel's host first, as Laravel's router prefers a domain route whatever its order.
Two panels that would mount at one path on one host, or two panels on no domain at one path, throw a `LogicException` naming both, where Filament lets the first registered answer.
The host is compared in lower case and the path after the loader's trim, so `path('admin/')` and `path('admin')` are one mount.

### Every panel route boots its panel before its controller runs

[`BootCurrentPanelListener`](../../../packages/panels/src/EventListener/BootCurrentPanelListener.php), an `@internal` `kernel.controller` listener, calls `CurrentPanel::boot()` for every request whose attributes carry `_sylament_panel`: a page, the home route and every [route of the panel's own](#a-routes-closure-builds-on-symfonys-routingconfigurator-and-mounts-before-the-pages).
So a controller of a `routes()` route sees the plugins' `boot()`, the `bootUsing()` callbacks and `sy_current_panel()` as a page does, as Filament's `SetUpPanel` middleware boots the panel for its whole route group.
`CurrentPanel::boot()` boots at most once per main request, so `PageController`'s own call finds the panel booted.
The bundle tags the listener `kernel.event_listener`, so panels needs no `symfony/event-dispatcher` require.

### `getUrl()` is the home route or the root page, and `getHomeUrl()` only the panel's own value

[`getUrl()`](../../../packages/panels/src/Panel/Concerns/HasRoutes.php) answers the absolute URL of the panel's root: the root page's route when a page sits there, else the `home` route or the route of the panel's own the name aliases, all through the router, so a domain panel's URL names its host.
Filament answers `url($this->getPath())` when no `home` route exists, on the current host; here a page or a route of the panel's own at the root makes `home` an alias of its route, and the root page's route is the one generated.
[`getRedirectUrl()`](../../../packages/panels/src/Panel/Concerns/HasRoutes.php) is Filament's arm for a panel without login or tenancy: the URL of the first item of the first navigation group, else `getUrl()`, where Filament answers `url($this->getPath())`.
It reads [`getNavigation()`](panel-navigation.md#getnavigation-merges-every-source-before-it-sorts-and-buckets), so a navigation item's URL comes back as its path, or `//host/path` across hosts.
`getHomeUrl()` evaluates what `homeUrl()` was given, `null` by default, as Filament's; the fallback to `getUrl()` the logo links to is the shell's, as Filament's `FilamentManager::getHomeUrl()` adds it.

### A test reaches a panel on domains through a client given one of them

The test client's host is `localhost`, so a GET to a domain panel's path finds no route and a live request to one of its pages answers 404.
A test gives the client one of the panel's domains with `$client->setServerParameter('HTTP_HOST', 'admin.example.test')` and passes it as `client:` to `visit()` and `createLiveComponent()`, or visits an absolute URL on that host; FrameworkBundle's `test.client.parameters` sets it for a whole suite.
The testing API's calls in the test process run outside any request, so they [skip the host check](page.md#a-live-request-is-refused-on-a-host-that-is-none-of-its-panels-domains) and name a two-domain panel's routes after its first domain, or after the host of the request the client last sent, which the test process's router context keeps.

### A test drives a panel component's live requests under the page it belongs to

UX's tester mounts a component in the test process and generates its live URL there, where no page request has put a prefix on the router context or a page path on the request, so a component on the live route would carry no stamp and have no URL.
[`LivePagePathPreparer`](../../../packages/panels/src/Testing/LivePagePathPreparer.php), the test-only [mount preparer](../actions/testable.md#createlivecomponent-runs-the-mount-preparers-and-the-tester-keeps-the-router-parameters-they-set) panels registers, does what that request would: it stamps `data-sy-page` into the mount data and puts the page's live prefix on the router context, both as [`LivePagePathListener`](../../../packages/panels/src/EventListener/LivePagePathListener.php) derives them from the page's URL, so the tester posts under the page's path, an import prefix included, and the guard admits its props.
The page is the one a browser renders the component on: for a page, its own route in the panel its mount data's `panelId` names, else the current panel, else the default one, its placeholders filled from the mount data of the same name (`record`, a nested page's `parentRecords`); for a relation manager, its owner page, the route of its `pageClass` for its `ownerRecord`, a nested page's parent keys read off the record that key names through its resource, as the page's own URL fills them, unless the mount data names them ([semantics](#the-tester-mounts-a-manager-on-a-nested-owner-page-with-the-parent-keys-read-off-its-owner-record)); for the global search and the user menu, their panel's home, wherever they mount; for any other component, the live sidebar and topbar among them, the request on the stack when a panel's route serves it.
A page that panel does not route, or a manager's owner page, is placed in the one panel that routes it, since a browser reaches the page only there, and mounted with that panel's `panelId`, so its live requests restore and boot the panel a browser's would; when several do, the preparer throws a `LogicException` naming them, and the test names its panel by `panelId`.
Mount data that cannot fill the page's route (a key that fails its requirement, a missing placeholder, the owner key of a nested owner page naming no record) is left as it is, so the component's own mount refuses it, and one that mounts anyway fails to generate its live URL.
An owner record that the nested owner page's parent keys cannot be read off, its parent unset or reached through a many-to-many association, makes the preparer throw a `LogicException` naming that page instead, since the manager mounts on such a record and its live requests would have no path.
What no page holds posts under its panel's home, where the panel-wide rule holds and no page's does: a page no panel routes, a manager whose `pageClass` is no resource page, and any other component mounted with no page request on the stack, or with one pushed with `_sylament_panel` alone.
So a page the tester drives with `actingAs()` runs under the `access_control` rules of its own path wherever its mount data leaves its panel, and an anonymous call rethrows the firewall's `AccessDeniedException` where the firewall has no entry point (no test pins an anonymous call under a `form_login` firewall, where the entry point answers with a redirect to the login page).
A component on UX's own route is left as it is.

### The tester mounts a manager on a nested owner page with the parent keys read off its owner record

A manager on a nested page resolves its owner within the page's parent chain, which the page's embed passes as the manager's `parentRecords` ([nested-resources.md](nested-resources.md#a-relation-manager-on-a-nested-page-carries-the-pages-parent-chain-and-resolves-its-owner-within-it)), so a manager mounted without that chain answers 404.
`LivePagePathPreparer` fills it with the keys it places the owner page by, read off the owner record through the page's resource (`guessParentRecords()`, the reading a guessed URL makes), as the page's embed would pass them.
Mount data that names `parentRecords` keeps them, and the owner page's path is built from them, so a case can mount a manager under a chain the owner record does not lead to, which its mount refuses.

### The controller reads the document values off the un-mounted page

`PageController` resolves the panel through `CurrentPanel`, [boots it](panel.md#the-current-panel-boots-once-per-request-before-the-page-is-built), resolves the page **service** from the class-keyed `ServiceLocator` [`PageComponentPass`](../../../packages/panels/src/DependencyInjection/Compiler/PageComponentPass.php) builds, and renders the Document template with `panel`, `pageTitle`, `htmlAttributes`, `bodyAttributes`, `renderHookScopes`, `layout`, `layoutProps`, `componentName` and `componentProps`.
`htmlAttributes` is `lang` and `dir` from [the locale switcher](#the-documents-lang-and-dir-follow-the-locale-switcher-and-dir-comes-from-icu-not-a-catalogue-key) merged with the page's `getExtraHtmlAttributes()`, plus `dark` ahead of any `class` when the panel forces dark mode ([panel.md](panel.md#a-panels-dark-mode-settings-reach-html-the-first-paint-script-and-the-switcher)), and `layoutProps` is [the layout contract](custom-pages.md#every-layout-takes-one-five-prop-contract): `panel`, `maxContentWidthClass`, `hasTopbar`, `renderHookScopes` and `layoutData`.
Everything but the component props is read off the **un-mounted** locator instance, so none of the page methods behind them may depend on mounted state.
A page that is not a registered service fails in a `LogicException` naming the registration to add, since a page reached through `new` would have no dependencies injected.

### `componentProps` hands the page every route parameter not starting with `_`

`componentProps` is the route → component bridge: every matched route parameter (`_route_params`) whose name does not start with `_`, after the ancestor parameters have been folded into `parentRecords`.
That drops the `_sylament_*` defaults the loader writes and keeps the user's own placeholders, so `/admin/articles/{record}/edit` hands the page `{record: '12'}`.
The document spreads it into `component()`, where ux-twig-component matches each entry against the page's `mount()` parameters **by name**, then against writable properties, and turns whatever is left into an HTML attribute on the page's root element — so a placeholder no page mounts would paint itself into the markup rather than erroring, which is why [the loader refuses it at build time](#the-loader-refuses-a-placeholder-the-page-cannot-mount-which-filament-does-not).
A prop must be a `#[LiveProp]` to survive past the first render: only live props are dehydrated into `data-live-props-value`, and a plain public property is gone by the time the component posts back.

### The document is six region blocks around its render-hook positions

The Document's two regions, `document_head` and `document_body`, hold four inner blocks ([the block table](#blocks)), and `{{ parent() }}` in a region keeps what it holds, so an override prepends or appends.
`document_stylesheets` and `document_javascripts`, with the `panels::styles.*` and `panels::scripts.*` positions around them, stand in for Blade's `@stack('styles')` and `@stack('scripts')`.
The points an application adds to without replacing anything are render-hook positions, each rendered with the page's `renderHookScopes`, the scopes the controller read off [`getRenderHookScopes()`](custom-pages.md#a-page-scopes-its-render-hooks-to-its-class):

| Region | Holds, in order |
| --- | --- |
| `document_head` | `panels::head.start`; the charset and viewport metas; the favicon; the `sylament-panel` meta; the `csp-nonce` meta under `{% guard function csp_nonce %}`; the `turbo-prefetch` meta; `document_title`; the `ThemeScript` partial; the `SidebarScript` partial; `panels::styles.before`; `document_stylesheets` (`sylament_styles(theme:, assets:)`, the font preloads and provider HTML, the panel's `:root` style); `panels::styles.after`; `panels::scripts.before`; `document_javascripts` holding `document_importmap` (`importmap()` of the panel's entries); `panels::scripts.after`; `panels::head.end` |
| `document_body` | `panels::body.start`; the layout dispatch, with the page's live component in its `content` block; the notifications outlet; `panels::body.end` |

A start or end hook sits inside its region at its edge, and a before and after pair sits outside the block it brackets, so an override of `document_stylesheets` or `document_javascripts` keeps another package's hooks.
The layouts render their own positions ([layout-templates.md](layout-templates.md#the-shell-renders-filaments-layout-positions)).
The Document renders on a page load only, as Filament's layout is not re-rendered by Livewire, so its hooks never render on a live request.

### A panel page runs under a nonce policy with `'strict-dynamic'` and inline style attributes

The Document hands a nonce to its six sinks inside `{% guard function csp_nonce %}`: the first-paint theme script's `nonce` attribute, which the `ThemeScript` partial guards itself, the sidebar script's `nonce` attribute, which the `SidebarScript` partial guards itself, `importmap(panel.getImportmapEntrypoints, {nonce: csp_nonce('script')})`, which nonces the importmap, its polyfill loader and its module script, `sylament_styles(theme: …, nonce: …)`, which takes the `csp_nonce('style')` the Document resolves under the guard, the panel's `:root` `<style>`, which sets `--sy-sidebar-width`, `--sy-sidebar-collapsed-width` and the panel's font tokens, and the `csp-nonce` meta.
`csp_nonce()` is the function a CSP bundle such as NelmioSecurityBundle registers and adds to its header, as EasyAdmin's layout reads it; Twig resolves the guard when it compiles the template, so without such a bundle the Document compiles its plain markup and nothing changes.
The meta, printed in the head under its own guard as `<meta name="csp-nonce" nonce="…">` with the style nonce, is what Turbo's progress-bar `<style>` reads ([spa-mode.md](spa-mode.md#the-csp-meta-nonces-turbos-progress-bar-on-every-panel-page)).
An application's own base template outside panels calls `sylament_styles(nonce: …)` the same way.

The policy a panel page renders under with no violation, measured at the first paint of a page with a schema and of a resource listing in headless Chrome:

```
default-src 'none'; script-src 'nonce-{n}' 'strict-dynamic'; style-src 'self' 'nonce-{n}'; style-src-attr 'unsafe-inline';
img-src 'self' data:; font-src 'self'; connect-src 'self'; base-uri 'none'; form-action 'self'
```

- `script-src` needs `'strict-dynamic'`: AssetMapper's `<link rel="modulepreload">` tags carry no nonce, so under `'self' 'nonce-…'` without it the preloaded `controllers.js` imports the `data:` loader of `live.min.css`, the one stylesheet a controller still autoimports, with no nonce, the module graph fails and no controller connects; under a nonce alone every preload link is reported once and the graph still loads through the nonced module script.
- A font provider other than the local one links a stylesheet on its own origin (`fonts.bunny.net`, `fonts.googleapis.com` with its files on `fonts.gstatic.com`), which `style-src` and `font-src` must then allow.
- `style-src-attr 'unsafe-inline'` stays: per-instance colors, grid columns and widths are inline `style` attributes, as in Filament, and the tabs and notifications controllers write `style` and HTML through `setAttribute()` and `insertAdjacentHTML()`, which a strict `style-src` blocks.
- `img-src data:` covers the SVG icons inside the shipped stylesheet, and `connect-src 'self'` the live requests.
- `framework.asset_mapper.importmap_script_attributes` is no nonce lever: it is a constructor argument of the shared importmap renderer, fixed for a worker's process, and a static nonce there is baked into the polyfill loader beside the per-call one.

A live re-render, an open modal and FilePond were not run under the policy; FilePond's workers and previews most likely also need `worker-src blob:` and `img-src blob:`.
The policy was measured on a page without the panel head that links the stylesheets and the panel's own entries, and what the first bullet says of the `live.min.css` loader is read from AssetMapper's renderer, not measured under the policy.
Dropping `'strict-dynamic'` waits on AssetMapper nonce-ing its preload links.

### The notifications outlet is the document's, and the actions outlet is not

The notifications outlet is `<twig:SylamentNotifications:Notifications />` as a direct `<body>` child outside the layout — the position Filament's `@livewire(Filament\Livewire\Notifications::class)` holds in `base.blade.php` — and it is the document's job rather than the application's because panels requires `sylament/notifications`.
The `<body>` carries `sy-pa-document`, a Sylament-only class on which the panel's font hangs ([assets.md](assets.md#the-panels-font-is-inter-and-it-is-scoped-to-the-panels-document)), so the outlet, which sits outside the layout's `.sy-pa-body`, uses the panel's face.
It is also why a panel application needs `framework.session` enabled: the outlet renders an empty stack on a request without a session, but a notification's `send()` throws `SessionNotFoundException` there, so a session-less panel fails on its first toast.
The **actions** outlet deliberately is not here, and Filament agrees: `<x-filament-actions::modals />` sits in its *page* view, not its layout.
Ours has a second, harder reason — [`Modals`](../actions/has-actions.md) resolves its host live component by walking ux-twig-component's `ComponentStack`, so it only works rendered inside the component whose actions it shows, which a document-level outlet is not.

### A panel head is tracked for Turbo, and an application page is not

Turbo Drive's head merge only appends stylesheets and scripts, so a Turbo visit from an application page into a panel, or from one panel into another, would keep the previous page's CSS and JS on the new one.
The Document marks every `<link>` and `<style>` `sylament_styles()` prints and its own `:root` `<style>` `data-turbo-track="reload"`, and prints `<meta name="sylament-panel" content="<id>" data-turbo-track="reload">`, so every visit that crosses into, out of or between panels changes the tracked signature and Turbo makes it a full page load.
The marker is what tells two panels apart whose sheets and palettes come out identical, which would otherwise share one signature and let a visit between them keep the first panel's entries, favicon and font HTML.
Every tracked element is the same on every page of one panel, the nonce aside, which Turbo strips before comparing, so a visit inside one panel stays a Turbo visit.
An application's own pages are never tracked by Sylament: it calls `sylament_styles()` with no attributes, and a tracked application page would reload on every visit between its own pages.
A `<meta name="turbo-root">` that would make leaving a panel one request instead of two is left to the application, as [spa-mode.md](spa-mode.md#a-custom-or-plugin-page-keeps-its-frames-and-turbo-root-is-the-applications) says.
A panel that is not [`spa()`](spa-mode.md) makes every visit that starts on its pages a full load, so the tracking there decides only a visit that starts on an application page.

## Divergences

### A domain is a literal host, and the routes keep the one they were built with

[`domains()`](../../../packages/panels/src/Panel/Concerns/HasRoutes.php) throws a `LogicException` for a domain holding anything but letters, digits, `.`, `-` and `_`, the characters a request's host carries: a scheme, a port, a path, a `%param%` container placeholder or a `{placeholder}` of a route host, where Filament takes any string into a route domain.
The router resolves a `%param%` when it loads the routes, but `getDomains()`, the route names and the live host check read the raw placeholder, so a panel would generate and check against a host nobody sends; `%env()%` the router refuses outright.
A domain that differs per environment reaches the provider through its constructor, `#[Autowire(param: 'app.admin_domain')]` or `#[Autowire(env: 'ADMIN_DOMAIN')]`, and is passed to `domains()` as a literal.
A panel's path and domains are read when the routes are built and are then part of the router cache: in debug a change to a provider's file or to the compiled container rebuilds it, but an environment variable read through `#[Autowire(env:)]` or an env-backed parameter keeps the value it had when the cache was built until `cache:clear`, and a production cache never rebuilds by itself.
`getDomains()` returns the domains as given, as Filament's.

### The current domain is the first wherever the host is none of the panel's domains

Filament's `FilamentManager::getCurrentDomain()` answers the domain `setCurrentDomain()` set, the first domain in unit tests, throws a `LogicException` in the console, and answers the request's host otherwise, even a host that is none of the panel's.
The port answers the router context's host when it is one of the panel's domains and the first domain everywhere else: with no request, in the console without a matching `default_uri`, in the tester's mount, and from a page of another panel on another host.
Filament's console exception would make every link from such a page to a two-domain panel a 500, and its foreign-host arm a name no route has.
There is no `setCurrentDomain()`: the context's host is what a request or `default_uri` sets.

### A `routes()` closure builds on Symfony's `RoutingConfigurator`, and mounts before the pages

[`routes()`](../../../packages/panels/src/Panel/Concerns/HasRoutes.php) appends a closure, ignoring `null` where Filament appends it; the loader evaluates each through the panel's `evaluate()` with a `RoutingConfigurator` over the panel's own collection injected by type and the panel by type, where Filament calls it with the panel alone inside Laravel's route group.
The configurator is Symfony's own over the router's PHP file loader, with the closure's file as its path and the kernel's environment as its `env()`, so `$routes->add('reports', '/reports/{year}')->controller(ReportController::class)` and `$routes->import(ReportController::class, 'attribute')` work as in `config/routes.php`, a file path resolving against the closure's file.
The loader then prefixes every name with `generateRouteName('')`, mounts every path under the panel's path (`/` at the panel's root, as an import's `trailing_slash_on_root: false`), binds the set to the domain it is building when the panel has one, and sets `_sylament_panel` to the panel's id, overwriting a host a domain panel's closure gave and any `_sylament_panel`.
So `$panel->route('reports', ['year' => 2026])` generates it, and [the panel boots](#every-panel-route-boots-its-panel-before-its-controller-runs) before its controller runs.
The panel's own routes are added before its pages and resources, as Filament registers them before the page loop, so a static `/articles/export` of its own wins over `/articles/{record}`.
A route of its own that takes a page's or a resource page's route name, or answers `GET` on the exact path one is mounted at, throws a `LogicException` naming both, where Laravel lets one silently replace the other.
A route of its own answering `GET` at the panel's root takes the [`home` route](#the-home-route-answers-404-where-filament-would-redirect-it-to-itself)'s place there.
The closure's file is tracked for the router cache; a collaborator it calls is not.

### `route()` takes an array of parameters, and `getUrl()` and `getRedirectUrl()` take no tenant

Filament's `route()` takes `mixed $parameters`, which Laravel's URL generator wraps into an array, so a single value such as a model fills a route's one parameter; the port's [`route()`](../../../packages/panels/src/Panel/Concerns/HasRoutes.php) takes `array $parameters`, keyed by parameter name, the shape Symfony's `UrlGeneratorInterface::generate()` takes.
Filament's `getUrl(?Model $tenant = null): ?string` takes a tenant, and its tenant-domain arm may answer `null`; the port's `getUrl(): string` takes none and always answers [the panel root's URL](#geturl-is-the-home-route-or-the-root-page-and-gethomeurl-only-the-panels-own-value), since tenancy is not ported.
Filament's panel-level `getRedirectUrl(?Model $tenant = null): ?string` takes one too, and the port's [`getRedirectUrl(): ?string`](../../../packages/panels/src/Panel/Concerns/HasRoutes.php) takes none, for the same reason.
The tenant can return as an optional last parameter of both once tenancy is ported, which [row P2 of the PHP promise](../../internals/stability.md#php) lets a minor add.

### The home route answers 404 where Filament would redirect it to itself

The loader mounts `sylament.<panel>.home` at the panel's path, after the pages and resources, pointing at the `@internal` [`RedirectToHomeController`](../../../packages/panels/src/Controllers/RedirectToHomeController.php), only when nothing answers `GET` at the panel's root, on each of its domains.
Filament from Laravel 13 leaves `home` out when any `GET` route claims the root, a page and a route of the panel's own alike; the loader mounts no redirect there either, but names the root's route `sylament.<panel>.home` through an alias, whether a page or a route of the panel's own answers there, and refuses another mount deriving that name.
The alias keeps `getUrl()` generating the root's URL, which Filament's answers through `url($this->getPath())` once its `home` route is gone, and `$panel->route('home')` generates it too on every panel, where Laravel's `route()` throws on the missing name.
It redirects to [`getRedirectUrl()`](#geturl-is-the-home-route-or-the-root-page-and-gethomeurl-only-the-panels-own-value), and answers 404 when that is `null`, as Filament's, or is the `home` route's own URL, absolute or as a path.
Filament's non-auth arm sends a panel with no root page and no navigation item back to `url($this->getPath())`, which is the `home` route again: a redirect loop there.

### The document's `lang` and `dir` follow the locale switcher, and `dir` comes from ICU, not a catalogue key

`PageController` takes Symfony's `LocaleSwitcher` and gives the Document's `htmlAttributes` `lang`, the switcher's locale with `_` replaced by `-` as Filament's `str_replace('_', '-', app()->getLocale())` does, and `dir`, `rtl` when `Locale::isRightToLeft()` says so and `ltr` otherwise.
The switcher's locale is the one the translator renders the page's texts in, which a route's `_locale`, `set_locale_from_accept_language` and a call to `LocaleSwitcher::setLocale()` all set, so `pt_BR` gives `pt-BR` and `ar` gives `rtl`.
`Request::getLocale()` is not read, because a `LocaleSwitcher::setLocale()` alone changes the translator and leaves the request's locale as it was; a [per-panel locale](panel.md#a-panel-takes-its-own-locale-from-a-boot-callback-on-the-switcher-and-the-main-request) sets both.
Filament reads `dir` from the `filament-panels::layout.direction` message, which each of its catalogues sets; the port has no such key, because ICU knows every locale's direction and an application translating into a new locale would otherwise also have to remember the key.
The two agree on every locale Filament translates but `ku`, which Filament's catalogue makes right to left and ICU, whose `ku` is Kurmanji in Latin script, makes left to right; a page that needs the other direction returns its own `dir` from [`getExtraHtmlAttributes()`](page.md#getextrahtmlattributes-sets-the-documents-root-attributes-beside-its-lang), which overrides either value.
The `Content-Language` header that `set_content_language_from_locale` sends follows the request's locale, not the switcher's, so a locale set through the switcher alone sends the old language in that header while `<html lang>` carries the new one.

### A panel page is rendered by a controller, not routed to directly

Filament mounts a page with `Route::get($routePath, static::class)` — the Livewire component class *is* the route action, and Livewire's own request handling turns it into a full page render.
`symfony/ux-live-component` has no such arm: its single route (`ux_live_component`) serves component **actions** against an already-rendered component, never a page load.
So the route action is [`PageController`](#the-controller-reads-the-document-values-off-the-un-mounted-page) for every page, the page class travels as the `_sylament_page` route default, and the page is reached as a service through the class-keyed locator rather than instantiated by the router.
What a user writes is unchanged — a `Page` subclass listed in `pages()` — and the page is still a live component once rendered, so its actions round-trip through [the live route under its own path](#a-pages-live-requests-go-to-its-own-path-under-the-applications-path-rules) exactly as Filament's do through Livewire's.

One wiring consequence falls out of it, and it is invisible until a panel is mounted near the root: `ux_live_component`'s path is `/{_live_component}/{_live_action}`, so an application importing that route without the recipe's `/_components` prefix has it match `/admin` first and every panel page 404s with *Component "admin" not found*.
The test kernel mounts it under the prefix for that reason.

### The loader refuses a placeholder the page cannot mount, which Filament does not

For every `{name}` in a mounted path, [`PanelRouteLoader`](../../../packages/panels/src/Routing/PanelRouteLoader.php) requires one of three things: the name is a **parent parameter** the loader folds itself, the page's `mount()` **declares a parameter** of that name, or the page declares a **public property** of that name.
Otherwise it throws a `LogicException` naming the page, the path and the placeholder, at route-build time, the shape its collision guards use.

Filament needs no such guard because a Livewire page *is* its own route action and an unmatched parameter is a missing-argument error.
Here the parameter is handed to ux-twig-component, which matches it against `mount()` parameters, then against writable properties, and paints whatever is left onto the live root as an HTML attribute — no exception, no log, and a page that silently shows the wrong record or none at all.

The shipped guard reads placeholders with `/\{([^}]+)\}/`, so a Symfony inline requirement is captured **whole**: a path written `/{record<\d+>}` would be checked for a parameter literally named `record<\d+>` and refused.
Nothing in the toolkit or the demo writes one — a page path is a slug and a bare `{record}` — so the shape is recorded rather than worked around; normalizing the capture is a one-line change if a consumer ever wants inline requirements.

### The loader narrows a record placeholder a separator follows, because the compiler's default excludes it

`RouteCompiler` compiles a placeholder to a pattern that excludes the **next static separator** as well as `/`: `/{record}/edit` gives `[^/]++`, but `/{record}-preview` gives `[^/\-]++` and `/{record}~preview` gives `[^/~]++`.
Four characters of the [key grammar](../schemas/record-key-contract.md#the-grammar) are in `RouteCompiler::SEPARATORS` — `-`, `_`, `~` and `=` — and the first two are *safe* bytes the codec never escapes, so the trap is not specific to composite keys: a UUID or slug `$recordRouteKeyName` already breaks against `/{record}-preview`.
And it fails at **generation**, not at match — `UrlGenerator::generate()` raises `InvalidParameterException`, so the **listing** that mints the row URL 500s and the record page is never reached, or, under `framework.router.strict_requirements: null`, the link generates and the click 404s.
"It 404s" sends a debugger to the wrong page.

So `PanelRouteLoader` stamps `requirements: ['record' => '[^/]+']` on a mounted path whose `{record}` is followed, up to the next `/` or the end of the path, by non-empty **pure static** text — text carrying no `{` — that opens on a separator other than `/`.
A declared requirement replaces the compiler's default wholesale, separator exclusion included, which is the whole fix.
Three properties of it are load-bearing.
It is **conditional**, so every path in this toolkit and in the demo — all `/{record}/…` or a bare `/{record}` — compiles to the compiler's own default pattern.
It must stay **greedy**: the possessive `[^/]++` never gives the trailing static text back, so it generates a URL that then matches nothing, which is exactly the "tidy the regex to match the compiler's default" change a later reader makes.
And only `{record}` is stamped — a parent placeholder is always followed by `/`, since the loader writes that slash itself, and any other placeholder on a page path is the developer's own, where narrowing it would change how *their* value splits.

The rule is *any* non-slash separator, so `/{record}.pdf` is narrowed too.
No **composite** key contains a dot and `.` is escaped into the pattern either way, so all the stamp buys there is that a single identifier holding one stops being refused.

**Pure static** is what keeps the stamp from taking a URL apart differently.
A greedy `[^/]+` runs to the **last** occurrence of the separator, so on a segment carrying a second placeholder it would re-split a URL that works unstamped: `/{record}-{locale}` reads `/5-en-GB` as `5` and `en-GB`, and a stamped pattern would read it `5-en` and `GB`.
Such a segment is therefore left to the compiler's default pattern, and two residuals follow.
On a placeholder-bearing segment a key containing that separator still cannot be generated — declare the page `/{record}/…` instead.
And where the stamp does apply, an earlier-registered `/{record}-x` claims `/5-y-x` with `record = "5-y"`, where without the stamp a later `/{record}-y-x` would match it with `record = "5"`: order-dependent, and visible only to an app that registered both shapes.

`PageRegistration` grows no `requirements()` member to go with it.
The narrowing is computed from the path the page already declares, and a second place to narrow a route from is a second place for the two to disagree; a consumer's own placeholder is theirs to name in the path.

Three shapes it does not touch.
A bare `/{record}` registered **before** `/{record}-preview` matches `/5-preview` with `record = "5-preview"` — route order decides it, the loader registers a resource's pages in `getPages()` order, and that is Symfony's matching, not ours.
And a Symfony inline requirement such as `/{record<\d+>}` can never match a composite key, which is [never numeric](../schemas/record-key-contract.md#the-grammar) — though the guard above refuses that path first, for its own reason.
A `{record}` written with any of Symfony's inline syntaxes — `{record<\d+>}`, `{record?}`, `{!record}` — is read raw by the requirement test and is never stamped either.

### Two mounts deriving one route name or one literal path throw, and placeholder-equivalent paths stay unguarded

`RouteCollection::add()` unsets a name before assigning it and checks nothing, so two mounts deriving one route name would leave the later one standing and the earlier one unreachable — with no error at route-build time, at request time or in `debug:router` — and resources multiply the ways to collide (two pages sharing a `$slug`, two resources sharing a slug, a resource page landing on a page's name).
Every mount goes through one `addRoute()` that records the name's owner and throws a `LogicException` naming both mounts when a second claims it.
The compile-time [component-name check](page.md#pages-register-as-live-components-through-a-compiler-pass-over-a-per-class-attribute) does not cover this and cannot: it keys on the FQCN, which is exactly what differs when two classes derive one slug.
Two of the three collision kinds are pinned; the third, a resource page landing on a panel page's name, runs through the same `$owners` map with no per-kind branch.

The same `addRoute()` records each mount under its method, host and literal path, and throws a `LogicException` naming both mounts when a second derives the same literal path: two pages of different slugs whose `getRoutePath()` answers one path (`Dashboard`'s `$routePath` or an overridden `getRoutePath()`), or a page and a resource page sharing a slug, would otherwise both reach the collection under different names and the router would answer the first and never the other, with no error anywhere.
Laravel's `RouteCollection::addToCollections()` files a route under its method and path the same way and lets the later one replace the earlier, so the refusal is what a route table that kept both would owe its developer.
A [route of the panel's own](#a-routes-closure-builds-on-symfonys-routingconfigurator-and-mounts-before-the-pages) on a page's exact path and method, and [two panels on one host and path](#a-panel-on-a-domain-mounts-before-a-panel-on-none-and-two-panels-on-one-host-and-path-throw), are refused by the same literal comparison.
Placeholder-equivalent paths (`/{record}/edit` against `/{id}/edit`) stay unguarded on purpose: a useful guard would have to reason about placeholder equivalence and about matcher precedence between a static and a dynamic segment, which is router work, not loader work, and duplicating it would only add a second opinion that can disagree with the real matcher.
Both routes of such a pair are listed in `debug:router` with their paths.
Revisit if a real panel hits it.

### The document calls `importmap()` unguarded

`Document/index.html.twig` calls `importmap()` with no `{% guard function importmap %}`, as it guards `csp_nonce()`, because panels requires `symfony/asset-mapper` and `symfony/asset`: the Document calls `importmap()` and `asset()` on every page, and the shell's JS (the sidebar Stimulus controller, live components) has no delivery path outside AssetMapper, since Encore is unsupported ([assets.md](../../internals/assets.md#is-webpack-encore-supported)).
TwigBundle defines both functions: `asset()` once the container has `assets.packages`, which `symfony/asset`'s `AssetBundle` defines, and `importmap()` once `symfony/asset-mapper` is a non-dev requirement (`ContainerBuilder::willBeAvailable()` in `TwigExtension::load()`) and `AssetMapperBundle` defines `asset_mapper`.
FrameworkBundle registers both bundles through `#[RequiredBundle]` whenever their classes exist, and both are on by default, so an application installing panels has both functions with no configuration of its own.
The entries are the panel's ([panel.md](panel.md#a-panel-page-loads-the-panels-own-entries-never-the-applications-app)), never the Symfony-conventional `app`, so an application's frontend stays off panel pages unless a panel names it.

### The scripts hooks sit around the importmap in `<head>`

Filament renders `panels::scripts.before` and `panels::scripts.after` at the end of `<body>`, around `@filamentScripts`, after the notifications component.
The port loads its JavaScript through `importmap()` in `<head>` and has no script at the end of `<body>`, so the two positions bracket the `document_javascripts` block there, which keeps their meaning, before and after the panel's scripts, and moves their place.

### The route import carries no prefix because the panel path is authoritative

Filament mounts each panel inside a `Route::prefix($panel->getPath())` group, so the path is applied by the router.
Ours cannot be: one [`routing.route_loader`](#panelrouteloader-mounts-the-whole-panel-surface-in-one-pass-over-the-panel-registry) pass covers **every** registered panel, and a single `import()` prefix cannot express a different path per panel.
So `PanelRouteLoader` joins the panel path itself and an application imports the loader bare:

```php
$routes->import('sylament_panels.route_loader', 'service');
```

Adding `->prefix('/admin')` there double-prefixes — a panel declaring `path('admin')` mounts at `/admin/admin` — and it fails as a 404 on every panel URL rather than as an error, because the routes exist and are simply somewhere else.
`Panel::path()` is the one place a panel's mount point is written.

### A mount-time HTTP exception is unwrapped from Twig's render error

An edit page whose `{record}` matches nothing 404s from `mount()`, and in Filament that needs no machinery: the page **is** the route action, so the exception its mount throws is already the one the framework answers.
Here it is not.
[A page is rendered by a controller](#a-panel-page-is-rendered-by-a-controller-not-routed-to-directly), the controller renders the document, and the document is what invokes the page's component — so the mount runs inside the Twig render, and `Twig\Template` wraps every non-`Twig\Error` thrown during a render in a `RuntimeError` carrying the original as its previous.
Left alone, every mount-time `NotFoundHttpException` is answered **500**, with the real exception two frames down in a stack trace.

So [`PageController`](../../../packages/panels/src/Controllers/PageController.php) catches `RuntimeError`, and rethrows `getPrevious()` when it is an `HttpExceptionInterface` — otherwise it rethrows the `RuntimeError` untouched, so a genuine template bug still reads as one.
One level is exactly enough and no loop is wanted: Twig re-throws a `Twig\Error` from an enclosing template or block as-is (only a *non*-`Error` gets wrapped), so however deep the component sits, there is one wrapper.
The unwrap is deliberately narrow — an `HttpExceptionInterface` is a value the kernel knows how to answer, and nothing else qualifies.

The general shape is worth naming, because it is not only about 404s: anything a page's `mount()` throws to the *framework* rather than to the user has to survive this trip, and a redirect-by-exception or an `AccessDeniedException` will want the same unwrap when authorization lands.
