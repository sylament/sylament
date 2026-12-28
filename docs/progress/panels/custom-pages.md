---
description: The panel page as a surface a user writes against, with its action and schema hosts, the chrome blocks, header actions and the page-level seams.
ports:
  - vendor/filament/filament/src/Pages/BasePage.php
  - vendor/filament/filament/src/Pages/Page.php
  - vendor/filament/filament/src/Pages/Concerns/InteractsWithHeaderActions.php
  - vendor/filament/filament/src/Pages/Concerns/CanAuthorizeAccess.php
  - vendor/filament/filament/resources/views/components/page/index.blade.php
  - vendor/filament/filament/src/Resources/Pages/Page.php
owns:
  - packages/panels/src/Pages/Concerns/CanAuthorizeAccess.php
  - packages/panels/src/Pages/Concerns/InteractsWithHeaderActions.php
  - packages/panels/templates/components/Header/
  - packages/panels/templates/partials/Page/index.html.twig
---
# Custom pages (panels)

[`Sylament\Panels\Pages\Page`](../../../packages/panels/src/Pages/Page.php) is an **actions host and a schemas host**, its partial is a chrome template with three named blocks, and a body arrives either as a `content(Schema): Schema` override or as a child template that `{% extends %}` the chrome and fills `{% block page_content %}`.
The [`SimplePage`](simple-page.md) subclass and the [unsaved-changes guard](unsaved-changes-alert.md) are this file's siblings, and [page.md](page.md) holds the base's declarative half.

**Not to be confused with [`Sylament\Panels\Resources\Pages\Page`](resource-pages.md)**, the resource-page base that **extends** this one.
Both are named `Page` and both live under a `Pages\` namespace; the plain one knows a panel, the resource one also knows a resource.
The resource base imports the plain one as `use Sylament\Panels\Pages\Page as BasePage;`, the only place in the codebase where the name `BasePage` means our own class rather than Filament's.
Every member this file describes is inherited by the resource base and by every resource page under it.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Page implements InteractsWithActions`](../../../packages/panels/src/Pages/Page.php) + the aliased `use HasActions` | `BasePage implements HasActions` + `InteractsWithActions` | done | — | [semantics](page.md#the-actions-host-sits-on-the-base-because-a-trait-outranks-an-inherited-method) |
| [`Page implements InteractsWithSchemas`](../../../packages/panels/src/Pages/Page.php) + `use HasSchemas` + [`schemas(): []`](../../../packages/panels/src/Pages/Page.php) | `BasePage implements HasSchemas` + `InteractsWithSchemas` | done | — | [semantics](#the-empty-discovery-list-is-mandatory-and-so-is-its-removal-from-every-leaf) |
| [`getHydratedSchemaNames()`](../../../packages/panels/src/Pages/Page.php) — `schemas()` plus `content` | [`InteractsWithSchemas::$discoveredSchemaNames`](../../../vendor/filament/schemas/src/Concerns/InteractsWithSchemas.php) | done | — | [semantics](#content-is-always-hydrated-though-schemas-does-not-list-it) |
| [`content(Schema): Schema`](../../../packages/panels/src/Pages/Page.php) | [`Page::content()`](../../../vendor/filament/filament/src/Pages/Page.php) | done | — | [semantics](#content-is-always-hydrated-though-schemas-does-not-list-it) |
| The `page_header` / `page_content` / `page_footer` blocks on [`partials/Page/index.html.twig`](../../../packages/panels/templates/partials/Page/index.html.twig) | the `header` / `footer` slots of `page/index.blade.php` and Filament's `getHeader()`/`getFooter()` | done | — | [semantics](#the-block-contract-is-the-page-bodys-public-api) · [renamed](../renames.md#renames) · [semantics](#the-chromes-nested-classes-carry-the-pages-vertical-rhythm) |
| [`Pages\Concerns\InteractsWithHeaderActions`](../../../packages/panels/src/Pages/Concerns/InteractsWithHeaderActions.php) — `getHeaderActions()`, `getCachedHeaderActions()`, `$cachedHeaderActions` | [`Pages/Concerns/InteractsWithHeaderActions.php`](../../../vendor/filament/filament/src/Pages/Concerns/InteractsWithHeaderActions.php) | done | — | [diverges](#header-actions-are-bound-lazily-rather-than-at-boot) · [diverges](#getheaderactions-is-public-so-a-page-copying-filaments-protected-override-fatals) · [semantics](#the-header-draws-only-the-actions-whose-isvisible-holds) · [semantics](list-records.md#a-list-page-has-no-create-button-until-it-declares-one) |
| `getActions()` (`@deprecated` for `getHeaderActions()`) | [`Pages/Concerns/InteractsWithHeaderActions.php`](../../../vendor/filament/filament/src/Pages/Concerns/InteractsWithHeaderActions.php) | skipped | — | [renames.md](../renames.md#a-deprecated-filament-member-is-not-ported) |
| [`$headerActionsAlignment`](../../../packages/panels/src/Pages/Concerns/InteractsWithHeaderActions.php) + `getHeaderActionsAlignment()` + the two-level [`Header`](../../../packages/panels/templates/components/Header/index.html.twig) DOM | the same property and the `fi-header-actions-ctn` wrapper | done | — | [semantics](#the-alignment-class-rides-the-inner-row-and-the-container-is-what-the-breadcrumb-offset-hangs-off) |
| [The breadcrumbs gate](../../../packages/panels/templates/partials/Page/index.html.twig): a panel's `breadcrumbs(false)` | the `filament()->hasBreadcrumbs()` gate in [`page/index.blade.php`](../../../vendor/filament/filament/resources/views/components/page/index.blade.php) | done | — | [semantics](#a-panel-without-breadcrumbs-renders-none-on-its-pages) |
| The placement default on a placement-less header `ActionGroup` | `dropdownPlacement('bottom-end')` in the same walk | done | — | — |
| [`getPageClasses()`](../../../packages/panels/src/Pages/Page.php) | [`Page::getPageClasses()`](../../../vendor/filament/filament/src/Pages/Page.php) | done | — | [semantics](#getpageclasses-is-the-only-source-of-a-per-page-root-class) |
| [`getExtraBodyAttributes()`](../../../packages/panels/src/Pages/Page.php) → `<body>` | [`BasePage::getExtraBodyAttributes()`](../../../vendor/filament/filament/src/Pages/BasePage.php) | done | — | [semantics](#the-document-body-always-carries-the-sy-marker) |
| [`$layout`](../../../packages/panels/src/Pages/Page.php) + `getLayout()` + `Page::LAYOUT` | `protected static string $layout` (a Blade view name) | done | — | [semantics](#every-layout-takes-one-five-prop-contract) |
| [`getLayoutData()`](../../../packages/panels/src/Pages/Page.php) | [`BasePage::getLayoutData()`](../../../vendor/filament/filament/src/Pages/BasePage.php) | done | — | [diverges](simple-page.md#getlayoutdata-answers-two-keys-where-filaments-answers-three) |
| [`$maxContentWidth`](../../../packages/panels/src/Pages/Page.php) + `getMaxContentWidth()` | [`BasePage`](../../../vendor/filament/filament/src/Pages/BasePage.php)'s pair | done | — | [simple-page.md](simple-page.md#the-width-resolution-is-one-ladder-in-the-controller) |
| [`halt()`](../../../packages/panels/src/Pages/Page.php) | [`BasePage::halt()`](../../../vendor/filament/filament/src/Pages/BasePage.php) | done | — | [diverges](#halts-rollback-flag-is-carried-and-ignored) |
| [`callHook()`](../../../packages/panels/src/Pages/Page.php) | [`BasePage::callHook()`](../../../vendor/filament/filament/src/Pages/BasePage.php) | done | — | [semantics](page.md#a-page-lifecycle-hook-is-a-method-name-not-a-registration) |
| [`refresh()`](../../../packages/panels/src/Pages/Page.php) under `#[LiveListener('refresh-page')]` | [`BasePage::refresh()`](../../../vendor/filament/filament/src/Pages/BasePage.php) under `#[On('refresh')]` | done | — | [semantics](#refresh-is-a-listener-and-therefore-also-a-no-op-action-any-client-can-call) |
| [`getPanel()`](../../../packages/panels/src/Pages/Page.php) | `Filament::getCurrentOrDefaultPanel()` through the facade | done | — | [semantics](#getpanel-reads-the-sub-navigation-traits-private-context) |
| [`Resources\Pages\Page::getResourceUrl()`](../../../packages/panels/src/Resources/Pages/Page.php) | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) `getResourceUrl()` | done | — | [semantics](#getresourceurl-fills-the-record-and-threads-the-parent-chain) |
| `mount()` on the base | `BasePage` declares none either | skipped | — | [semantics](#a-custom-resource-page-is-a-mount-a-static-and-a-body) |
| `getHeader()` / `getFooter()` | the two `View`-returning hooks | skipped | — | [renamed](../renames.md#renames) · [semantics](#the-block-contract-is-the-page-bodys-public-api) |
| `getView()` / `getViewData()` | the same two | skipped | — | [diverges](#getview-and-getviewdata-have-no-counterpart-because-a-page-names-a-template) |
| `PageConfiguration`, `Page::make()`, `withConfiguration()`, `$configurationClass`, `getConfiguration()`, `hasConfiguration()` | [`Pages/PageConfiguration.php`](../../../vendor/filament/filament/src/Pages/PageConfiguration.php) | blocked | clusters | [detail](#the-configuration-object-is-not-ported) |
| Page-level `CanUseDatabaseTransactions` | [`Pages/Concerns/CanUseDatabaseTransactions.php`](../../../vendor/filament/filament/src/Pages/Concerns/CanUseDatabaseTransactions.php) | todo | — | [diverges](#halts-rollback-flag-is-carried-and-ignored) |
| `HasErrorNotifications` / `onValidationError()` / `$reportValidationErrorUsing` | [`Pages/Concerns/HasErrorNotifications.php`](../../../vendor/filament/filament/src/Pages/Concerns/HasErrorNotifications.php) | todo | — | [assets.md](assets.md#surface) · [detail](#reportvalidationerrorusing-waits-as-filaments-static-closure) |
| [`CanAuthorizeAccess`](../../../packages/panels/src/Pages/Concerns/CanAuthorizeAccess.php): `canAccess()`, `true` by default, which navigation and the band ask | [`Pages/Concerns/CanAuthorizeAccess.php`](../../../vendor/filament/filament/src/Pages/Concerns/CanAuthorizeAccess.php) | done | — | [diverges](page.md#a-pages-and-a-relation-managers-gate-is-an-instance-method-asked-on-an-unmounted-instance-from-the-panels-locators) |
| [`mountCanAuthorizeAccess()` / `hydrateCanAuthorizeAccess()`](../../../packages/panels/src/Pages/Concerns/CanAuthorizeAccess.php): the page refusing on its load and on every live request | [`Pages/Concerns/CanAuthorizeAccess.php`](../../../vendor/filament/filament/src/Pages/Concerns/CanAuthorizeAccess.php) | done | — | [semantics](#a-page-asks-its-gate-on-its-load-and-on-every-live-request-before-any-onupdated-hook) · [diverges](#the-two-access-hooks-run-after-mount-and-from-the-hydration-and-carry-no-unexposed) |
| [`getRenderHookScopes()`](../../../packages/panels/src/Pages/Page.php), through [`HasRenderHookScopes`](../../../packages/schemas/src/Contracts/HasRenderHookScopes.php) | [`BasePage::getRenderHookScopes()`](../../../vendor/filament/filament/src/Pages/BasePage.php) | done | — | [semantics](#a-page-scopes-its-render-hooks-to-its-class) |
| The page chrome's render-hook positions (`panels::page.*`) | `page/index.blade.php`'s and `header/index.blade.php`'s `FilamentView::renderHook()` calls | done | — | [semantics](#the-page-chrome-renders-filaments-page-positions-with-the-pages-scopes) · [has-sub-navigation.md](has-sub-navigation.md#the-band-renders-filaments-positions-with-the-pages-scopes) |
| Clusters (`getCluster()`, `prependClusterSlug()`, `prependClusterRouteBaseName()`, the cluster breadcrumb and navigation arms) | [`Clusters/`](../../../vendor/filament/filament/src/Clusters) | blocked | clusters | — |
| Widgets on a page (`getHeaderWidgets()`, `getFooterWidgets()`, `getVisibleHeaderWidgets()`, `getVisibleFooterWidgets()`, the two column getters, `headerWidgets()`, `footerWidgets()`, `getWidgetsSchemaComponents()`, `getWidgetData()`) | `BasePage`'s widget arms | blocked | `sylament/widgets` | — |
| The page widgets' render-hook positions (`PAGE_HEADER_WIDGETS_*`, `PAGE_FOOTER_WIDGETS_*`) | `page/index.blade.php`'s pairs around the widgets and `Page`'s `RenderHook`s inside them | blocked | `sylament/widgets` | [layout-templates.md](layout-templates.md#panelsrenderhook-carries-a-constant-only-for-a-position-a-template-renders) |
| `getDefaultActionUrlIdentifier()` / `getDefaultActionUrlTarget()` | [`BasePage.php`](../../../vendor/filament/filament/src/Pages/BasePage.php) | todo | — | [has-actions.md](../actions/has-actions.md#url-bound-default-action-state-is-not-ported) |
| The `fullHeight` prop of the page template and its `fi-height-full` class | [`page/index.blade.php`](../../../vendor/filament/filament/resources/views/components/page/index.blade.php) | todo | — | [assets.md](assets.md#the-pages-main-container-is-a-flex-column-where-v5-gates-that-on-a-full-height-page) |
| `resolveScopedModelProperties()`, `resolveRecordPropertyFromLivewire()`, `resolveRecordFromLivewire()` | [`Resources/Pages/Page.php`](../../../vendor/filament/filament/src/Resources/Pages/Page.php) | skipped | — | [interacts-with-record.md](interacts-with-record.md#the-record-prop-carries-the-route-key-and-needs-a-dehydration-bridge) |

## Blocks

An application replaces or extends one region of the chrome by extending the template that declares it and overriding the block, with `parent()` for the default.
The page's sub-navigation regions are [has-sub-navigation.md](has-sub-navigation.md)'s, and the form and table variants' blocks are [form-actions.md](form-actions.md)'s and [list-records.md](list-records.md)'s.

| Block | Template | Region | Wraps | Captured |
| --- | --- | --- | --- | --- |
| `page_header` | [`partials/Page/index.html.twig`](../../../packages/panels/templates/partials/Page/index.html.twig) | the page header, Filament's `getHeader()` | the `{% if %}` and the `Header` call it guards, so an override renders on a page with no heading | no |
| `page_content` | [`partials/Page/index.html.twig`](../../../packages/panels/templates/partials/Page/index.html.twig) | the page body | `sy_render_schema('content')` inside `.sy-pa-page-content` | no |
| `page_footer` | [`partials/Page/index.html.twig`](../../../packages/panels/templates/partials/Page/index.html.twig) | the page footer, Filament's `getFooter()` | nothing: an empty block after `.sy-pa-page-main` | no |
| `header_breadcrumbs` | [`Header`](../../../packages/panels/templates/components/Header/index.html.twig) | the breadcrumbs | the `Breadcrumbs` call inside `{% if hasBreadcrumbs %}` | no |
| `header_heading` | [`Header`](../../../packages/panels/templates/components/Header/index.html.twig) | the heading | `<h1 class="sy-pa-header-heading">` inside `{% if hasHeading %}` | no |
| `header_subheading` | [`Header`](../../../packages/panels/templates/components/Header/index.html.twig) | the subheading | `<p class="sy-pa-header-subheading">` inside `{% if hasSubheading %}` | no |
| `header_actions` | [`Header`](../../../packages/panels/templates/components/Header/index.html.twig) | the header actions with their alignment | `<div class="sy-pa-header-actions">` inside `{% if hasActions %}`, in `.sy-pa-header-actions-ctn` between the actions' two render-hook positions | no |

## Details

### The configuration object is not ported

Filament's `Page::make()` returns a `PageConfiguration`, and `withConfiguration()` lets a cluster or a plugin adjust a page's registration without subclassing it.
Neither ships here: a page is a **container service** reached by class-string through the [page locator](page.md#pages-register-as-live-components-through-a-compiler-pass-over-a-per-class-attribute), and a panel registers it by naming the class in `pages()`, so there is no registration object to configure.
Of the consumers that force the indirection over there, plugins work without it, because a plugin registers a page by naming its class in `pages()` from its `register()` ([plugins.md](plugins.md#register-runs-while-the-provider-builds-the-panel)), and a configurable page is a feature of its own; clusters are unported, and the row waits on them.

### `$reportValidationErrorUsing` waits as Filament's static closure

Filament's `BasePage::$reportValidationErrorUsing` is a public static `?Closure` that `onValidationError()` calls with the `ValidationException`, so an application reports every page's validation failures from one place.
The port will keep it as Filament's static closure on `Pages\Page`, to be assigned once per kernel boot from a [`ConfiguresDefaults`](../../../packages/support/src/Contracts/ConfiguresDefaults.php) service or a bundle's `boot()`, never from the request path, because a worker keeps the value for every later request ([where a default lives](../../internals/php.md#where-a-default-lives)).

## Semantics

### The block contract is the page body's public API

The base partial [`partials/Page/index.html.twig`](../../../packages/panels/templates/partials/Page/index.html.twig) is chrome plus three blocks, and those three names, listed in [Blocks](#blocks), are what a page's own template overrides:

| Block | Where it sits | Default |
| --- | --- | --- |
| `page_header` | first child of `sy-pa-page-header-main-ctn` | the `Header` component, rendered only when the page has header actions, breadcrumbs, a heading or a subheading |
| `page_content` | inside `sy-pa-page-content`, between the two sub-navigation passes | `{{ sy_render_schema('content') }}` |
| `page_footer` | last child of `sy-pa-page-header-main-ctn`, after `sy-pa-page-main` | empty |

`page_header` encloses its own condition, so an override renders on a page with nothing to head, as Filament's `getHeader()` replaces the whole header; every other block of the scheme sits inside its region's condition.
The [form variant](form-actions.md#blocks) adds its own inside its `page_content` override (`page_form_errors`, `page_form_schema`, `page_form_actions` and `page_after_form`), and so does the [table variant](list-records.md#blocks) (`page_tabs` and `page_table`), so a page whose template extends a variant replaces the error list, the button row or the table, or hangs its own markup below the form, without touching the rest.

A page's own template extends the chrome or a variant through `@SylamentPanels/…`, and an application changes every page's chrome through `templates/bundles/SylamentPanelsBundle/partials/Page/index.html.twig` extending `@!SylamentPanels/partials/Page/index.html.twig`, with `{{ parent() }}` for the default.
Two mechanical rules hold for every block.
**Every `{% endblock %}` is named** (`{% endblock page_content %}`), which Twig-CS-Fixer's `EndBlockNameRule` enforces across the repo: an unnamed one fails `composer test:twig`, not the render.
And a child template's own top-level `{% set %}` runs before the parent's body and shares one context, so `this`, `attributes` and every preamble variable the chrome computed are visible inside the child's blocks.
An override of the `page_header` block reads the crumbs as `breadcrumbs`, which the preamble has mapped through `translateText()`; `this.getBreadcrumbs` returns them untranslated, and a message among them fails the render, since symfony/translation's `TranslatableMessage` is not `Stringable` ([diverges](page.md#a-breadcrumb-may-be-a-message-which-the-page-partial-translates)).
The shared context is what makes `sy_render_schema()`, `sy_render_table()` and `live_action()` legal in a child at all: all three read `this` out of the Twig context, and inside a `<twig:>` component's block body `this` is that component rather than the page, which is why the chrome is a **template** a child extends, and not a Twig component a page nests inside.

### The chrome's nested classes carry the page's vertical rhythm

`sy-pa-page-header-main-ctn` supplies `py-8 gap-y-8` and `sy-pa-page-content` the `gap-y-8` between whatever a page stacks inside it, so a page that renders its own root and skips the layers loses its spacing with nothing to see in the markup.
A child template that `{% extends %}` the chrome inherits them, which is why the table and form variants fill a block rather than repeating the skeleton.
The `partials/Page/` templates reach Twig only through the page's `getTemplate()`, never as a `<twig:>` tag, for the reason [the block contract](#the-block-contract-is-the-page-bodys-public-api) gives: inside a `<twig:>` component's block body `this` is that component rather than the page.

### `content` is always hydrated, though `schemas()` does not list it

`Pages\Page::schemas()` returns `[]`, and the page's `getHydratedSchemaNames()` adds `content` to it.
`HasSchemas` reads that `@internal` method, rather than `schemas()`, in `getCachedSchemas()`, in the `#[PreDehydrate]` old-state pass and in `revalidateValidatedSchemas()`, so every live request builds `content`: a field's `afterStateUpdated()` hook in `content()` runs, and a refused validation of it survives the next request, with no `content` in the page's own list.
Filament reaches the same result through `discoveredSchemaNames`, which names `content` once the page has rendered it ([why the port names it up front](../schemas/has-schemas.md#schema-discovery-is-explicit-via-schemas-not-reflection-based)).
`HasSchemas::getDefaultTestingSchemaName()` keeps reading `schemas()`; a page's override reads neither list, as [Page](page.md#a-page-tests-its-form-schema-by-default-else-its-content-whatever-it-declares) says.

The builder therefore runs on every live request of every page, a redirect that renders nothing included, so a `content()` stays cheap.
[`EditRecord`](edit-record.md) lists only `form`, since the base adds `content` to it.

### The empty discovery list is mandatory, and so is its removal from every leaf

`Pages\Page::schemas()` returns `[]`.
Without it, `HasSchemas`' own default `['schema']` demands a `schema()` method on every plain page and the first `#[PreDehydrate]` throws, so the host trait and the override go together.

The leaves follow the same rule from the other end.
PHP resolves *current class > inserted trait > inherited class*, so a resource page that composed `HasSchemas` itself would resolve `schemas()` to the **trait's** `['schema']` rather than the base's `[]`, and force-build a schema that does not exist.
No resource page composes the trait; `CreateRecord` and `EditRecord` declare their `schemas()` overrides in the class body, where they win for the ordinary reason.
The trait's three `LiveProp`s and its hooks are still discovered on the concrete page through the base: `LiveComponentMetadataFactory::propertiesFor()` recurses into parents and `AsTwigComponent` reflects inherited methods.

### The alignment class rides the inner row, and the container is what the breadcrumb offset hangs off

The `Header` component renders two nested elements, Filament's own shape: `sy-pa-header-actions-ctn` (`flex shrink-0 items-center gap-3`) wrapping `sy-pa-header-actions` (`flex flex-wrap items-center gap-3`).
The alignment class, `sy-align-<value>` off `getHeaderActionsAlignment()`, is stamped on the **inner** row alone.

The container is not decoration: the `sm:mt-7` a page with breadcrumbs needs sits on it, because the offset has to push the whole actions block down past the trail rather than push the buttons apart inside their row.
The header's own `end` arm is `flex-row justify-end` rather than Filament's `flex-row-reverse`, so the declaration order of the actions survives the alignment.

### A panel without breadcrumbs renders none on its pages

The page partial's preamble reads `this.getPanel.hasBreadcrumbs` before `getBreadcrumbs()`, so a panel with `breadcrumbs(false)` hands the header no crumbs on any of its pages, and a page with no heading, subheading or actions besides renders no header at all, as Filament's page reads `filament()->hasBreadcrumbs()`.
An override of the `page_header` block reads the same, already gated, `breadcrumbs`.

### The header draws only the actions whose `isVisible()` holds

The page partial's loop hands the `Header` only the header actions whose `isVisible()` holds, as Filament's `x-filament::actions` filters the list its header gives it, so an action hidden by `hidden()`, by `visible(false)` or by a refused authorization is never drawn ([can-be-authorized.md](../actions/can-be-authorized.md#an-unauthorized-action-is-hidden-unless-a-tooltip-or-a-notification-shows-its-message)).
On a resource page that refusal includes the default hook's: a list page's `CreateAction` is drawn only for a user its resource grants `create` ([resource-pages.md](resource-pages.md#a-prebuilt-action-holding-no-record-asks-its-record-class-and-a-create-of-another-class-asks-under-the-resources-default)).
The guard that decides whether the header renders at all reads the whole `getCachedHeaderActions()` list, as Filament's page reads `filled($headerActions)`, so a page whose every header action is hidden still renders its header, with no actions row in it.
An override of the `page_header` block reads that whole list as `headerActions`, hidden and refused actions included, so a loop of its own filters on `isVisible` as the default loop does, or draws an action the host then refuses to mount.
A live request that mounts a hidden action anyway is refused by the host ([has-actions.md](../actions/has-actions.md#an-unauthorized-action-is-refused-on-every-live-request)).

### `getPageClasses()` is the only source of a per-page root class

Every per-page class on the page root comes from `getPageClasses()`, spread into the root `sy_attrs()` beside `sy sy-pa-page`.
No resource partial hard-codes its own: the resource pages override the method instead (`ListRecords` answers `['sy-pa-resource-list-records-page', 'sy-pa-resource-<slug>']`, `EditRecord` adds `'sy-pa-resource-record-<key>'`), the slug arm being Filament's `fi-resource-<slug>`.
A hand-written page returning `['sy-pa-settings-page']` gets the same scoping hook with no template of its own.

The record key goes into that token **raw**, and for a **composite** key that is safe by construction: the [key grammar](../schemas/record-key-contract.md#the-grammar) admits `[A-Za-z0-9_-]`, `~` and `=` and no whitespace at all, so a composite key cannot split one class token into two.
That is the whole of what the grammar closes.
A key of **one** identifier field is the flattened value verbatim, with no escaping and no alphabet check, so a single `string` identifier holding whitespace still splits the token; and so does a resource declaring `$recordRouteKeyName`, which stamps an arbitrary property [without passing it through the codec at all](resource.md#a-custom-recordroutekeyname-names-one-column-and-the-codec-never-sees-it).
Only `EditRecord` and `ManageRelatedRecords` emit the token (a custom record page inherits `Pages\Page`'s empty `getPageClasses()` and has none), and nothing in the toolkit's CSS, JavaScript or Twig selects it, so `~` and `=` inside it cost nothing either.

### The document body always carries the `sy` marker

`getExtraBodyAttributes()` is read off the **un-mounted** page by [`PageController`](routing.md), like `getTitle()`, and passed to the Document as `bodyAttributes`.
The Document renders `<body {{ sy_attrs({class: 'sy sy-pa-document sy-panel-' ~ panel.getId}, bodyAttributes, …) }}>` unconditionally, so a page that adds nothing still emits `class="sy sy-pa-document sy-panel-<panel id>"`, and a page's own `class` appends to it.
The marker is what lets the scoped preflight reset the body's margin, because the preflight scopes every rule to `.sy` markup and drops its own `body` rule ([styling.md](../../internals/styling.md#why-is-preflight-scoped-to-sylament-markup)); without it the browser's 8px margin would push the shell's `min-h-dvh` past the viewport.

### Every layout takes one five-prop contract

`getLayout()` returns a **Twig component name**, where Filament's `$layout` is a Blade view name, and the Document renders it with `<twig:component :is="layout" {{ ...layoutProps }}>`, the page's live component in its `content` block, so any registered Twig component is a layout and a name no component registers fails in ux-twig-component's `Unknown component` error.
`PageController` hands every layout the same five props, which [`Layout`](../../../packages/panels/templates/components/Layout/index.html.twig) declares as below and `SimpleLayout` declares with `maxContentWidthClass = 'sy-width-lg'`:

```twig
{% props
    panel = null,

    content = sy_markup(block('content') ?? null),

    maxContentWidthClass = 'sy-width-7xl',
    hasTopbar = true,

    renderHookScopes = [],

    layoutData = {}
%}
```

- `panel` is the current `Panel`, from which [`Layout`](../../../packages/panels/templates/components/Layout/index.html.twig) reads its navigation and brand.
- `maxContentWidthClass` is the class [the width ladder](simple-page.md#the-width-resolution-is-one-ladder-in-the-controller) resolved, and `hasTopbar` the page's `getLayoutData()['hasTopbar']`, which only `SimpleLayout` acts on; `Layout` reads the panel's `topbar()` instead, through its [layout variant](layout-templates.md#the-layout-variant-is-one-reading-of-the-panels-flags), as Filament's full layout reads only the panel.
- `renderHookScopes` is the page's [`getRenderHookScopes()`](#a-page-scopes-its-render-hooks-to-its-class), passed to the layout's own render-hook positions.
- `layoutData` is the page's whole `getLayoutData()`, Filament's name for what a page hands its layout.

A layout declares all five with a default, as both shipped ones do, so none of them lands on its root as an HTML attribute; a class-backed layout declares them as public properties.
A layout that renders `Topbar` or `UserMenu` itself, or a `topbar_user_menu` or `simple_layout_header` override, passes their `hasThemeSwitcher` and `defaultThemeMode` props from `panel`, Filament's gate `panel.hasDarkMode and not panel.isDarkModeForced and panel.hasThemeSwitcher` and `panel.getDefaultThemeMode.value`, because both components default to showing the switcher on `system`, so an omitted prop shows it on a panel that turns dark mode off or forces it ([layout-templates.md](layout-templates.md#the-switcher-renders-behind-filaments-gate-which-the-layouts-hand-down-as-props)).
A stray switcher there never changes `<html>`'s `dark` class, through picks and operating-system changes alike, since the theme controller only presses its buttons and such a page prints no `ThemeScript` partial to apply a choice ([theme-switcher.md](../support/theme-switcher.md#the-theme-controller-owns-neither-the-dark-variant-nor-the-first-paint)).
A layout that draws the panel's shell renders `<twig:SylamentPanels:LiveTopbar />` and `<twig:SylamentPanels:LiveSidebar />`, which take no prop and read their panel, its layout variant and the page from the request, so the shell refreshes on `refresh-topbar` and `refresh-sidebar` as `Layout`'s does; one that renders the anonymous `Topbar` or `Sidebar` draws a static shell no refresh reaches ([layout-templates.md](layout-templates.md#the-topbar-and-the-sidebar-are-live-on-a-page-of-the-panel-serving-them)).
The `content` block holds the page, as both shipped layouts read it.

### A page scopes its render hooks to its class

`Page::getRenderHookScopes()` returns `[static::class]`, and for a [decorated page](page.md#a-decorated-page-swaps-the-behavior-and-keeps-the-originals-name-route-and-props) also the class it decorates, so a hook scoped to the class the panel lists renders on the decorator, and one scoped to the decorator itself still does, where Filament's `BasePage` has no decorator and answers its own class alone; a resource page adds its resource class, and a relation manager returns its own class and the class of the page embedding it, as Filament's do; `Page` and `RelationManager` implement schemas' `HasRenderHookScopes`.
`PageController` reads the page's scopes and passes them to the Document and its layout as `renderHookScopes`, so a hook registered with `scopes: EditPost::class` renders in that page's document and shell and nowhere else, and one scoped to a resource renders on each of its pages.

### The page chrome renders Filament's page positions with the page's scopes

The base partial renders `panels::page.start` first in the page root and `panels::page.end` after the modals outlet, before the unsaved-changes marker, where `page/index.blade.php` renders them, each passing `this.getRenderHookScopes`.
`Header` renders `panels::page.header.heading.before` and `.after` around the heading, after the breadcrumbs and before the subheading, and `panels::page.header.actions.before` and `.after` inside the actions container around the actions row, outside the `header_heading` and `header_actions` blocks, where `header/index.blade.php` renders them.
`Header` is an anonymous component with no `this` of the page, so the page hands it its scopes as the `renderHookScopes` prop, which defaults to none.
Each pair renders once, and the headings wrapper and the actions container open for a hook's output alone, as Filament's keep theirs when the captured content is not empty; a hook's output counts as content by its markup, not its text, so a hook rendering only an icon opens them too.
The header itself renders only when the page has something to head, as Filament's does, so a page with no heading, breadcrumbs or actions renders none of the header's four positions.
The positions render on a page GET and on every live re-render of the page, since the chrome is the page's live root.

### `refresh` is a listener, and therefore also a no-op action any client can call

`#[LiveListener('refresh-page')] public function refresh(): void {}` ports Filament's `#[On('refresh')]` no-op one for one: the body is empty because the re-render *is* the effect.
UX's `LiveListener` extends `LiveAction`, so the method is also a callable live action: any client can post `refresh` and get a free re-render of the page.
Nothing in the toolkit dispatches `refresh-page`; the seam exists so a nested component (a relation manager, a widget) can ask its host page to redraw.

### `getPanel()` reads the sub-navigation trait's private context

`getPanel()` answers `$this->currentPanel?->get() ?? $this->panels?->getDefault()` and throws a `LogicException` when a page built with `new` has neither.
Both services belong to [`HasSubNavigation`](has-sub-navigation.md), which the base composes and which sets them through its own `#[Required]` setter, and a trait's **private** members belong to the composing class, so `Pages\Page` reads them directly.
[`BelongsToPanel`](page.md#the-panel-prop-names-and-boots-the-panel-while-it-hydrates) takes a `CurrentPanel` through a setter of its own, because the relation manager and the global search compose it without the band.
It is also why `getPanel()` can only live on `Pages\Page` itself and never on a subclass: a subclass cannot see the trait's private properties.

### `getResourceUrl()` fills the record and threads the parent chain

`Resources\Pages\Page::getResourceUrl(?string $name = null, array $parameters = [], …)` is the instance-side URL helper a custom record page reaches for.
When `$name` is filled, is not `'index'`, and the page has a `getRecordKey()` (that is, composes [`InteractsWithRecord`](interacts-with-record.md)), it defaults `$parameters['record']` to this page's own key; then it delegates to `Resource::getUrl()` with the page's `parentRecords` spread ahead of the caller's parameters, exactly as every other URL arm on the base does.

Both halves are what make `$this->getResourceUrl('edit')` a complete call on a nested page: the record comes off the page and the ancestors come off the chain, so nothing raises `MissingMandatoryParametersException`.
The **static** `Resource::getUrl()` family is [the recorded wrong-answer surface](resource.md#resources-are-collected-from-a-tag-not-discovered-on-the-filesystem) for a page that has a record in hand.

### A custom resource page is a `mount()`, a static and a body

A resource page carrying a `{record}` needs nothing new: routing, mount, scoped resolution, breadcrumbs, the band and [the panel prop](page.md#the-panel-prop-names-and-boots-the-panel-while-it-hydrates) all work.
The recipe is four declarations.

```php
#[AsLiveComponent]
final class PreviewArticle extends Sylament\Panels\Resources\Pages\Page
{
    use InteractsWithRecord;

    protected static string $resource = ArticleResource::class;

    protected static ?string $breadcrumb = 'Preview';

    protected string $template = 'admin/pages/preview_article.html.twig';

    public function mount(int|string $record, array $parentRecords = []): void
    {
        $this->mountRecord($record, $parentRecords);
    }
}
```

It is registered on the resource as `'preview' => PreviewArticle::route('/{record}/preview')` and, to join the record band, listed in `Resource::getRecordSubNavigation()`, explicit in Filament too.
It refuses a record the user may neither view nor update with nothing declared, because its gate answers the resource's record ladder on the record ([resource-pages.md](resource-pages.md#a-resource-pages-canaccess-is-asked-on-an-unmounted-instance-its-record-in-the-parameters)).
Registered under `view`, it also refuses a record whose `view` a voter or a deny-only `canView()` override denies, an allowing override lifting no voter's denial ([resource-pages.md](resource-pages.md#a-page-under-the-view-key-asks-the-record-ladder-and-also-refuses-a-denied-view)).
Four things the shape depends on:

- **The `mount()` is the recipe's way to receive the record, and the base declares none.**
  `Pages\Page` has no `mount()`, so a page that declares neither a `mount()` parameter nor a public property named `record` silently receives no record and ux paints `record` onto the live root as an HTML attribute.
  The [loader guard](routing.md#the-loader-refuses-a-placeholder-the-page-cannot-mount-which-filament-does-not) turns that into a build-time `LogicException` instead.
- **`InteractsWithRecord` is composable on a resource page only.**
  It reaches `getResourceInstance()` for the scoped binding, which a plain `Pages\Page` does not have.
- **`getRecordTitle()` is the only pre-mount-safe title reader.**
  `PageController` reads `getTitle()` off an **un-mounted** page for the document `<title>`, so a `getTitle()` override that calls `getRecord()` fails every GET of the page with a `LogicException`, [the trap the edit page's own guard exists for](edit-record.md#the-document-title-of-an-edit-page-carries-the-record-label-not-the-record-title).
- **The body is either a `content()` override or a child template.**
  On the template route the page's template extends the base chrome and fills `{% block page_content %}` with markup that reads `this.getRecord`.

### A page asks its gate on its load and on every live request, before any `onUpdated` hook

`mountCanAuthorizeAccess()` runs the check at `#[PostMount]` at priority 100, so on the load it runs once the page's `mount()` has assigned its props and before every other post-mount hook a page composes.
The edit and create pages run it earlier, from their own `mount()` through the `@internal` `authorizeAccessOnce()`, once the props the check reads are set and [before their fill](resource-pages.md#a-resource-pages-check-asks-the-404s-the-resource-the-parents-the-gate-and-the-hook-in-one-order), and the `#[PostMount]` run then does nothing; an application's page leaves the check to the `#[PostMount]` run.
A live request runs it while the props hydrate, because UX runs every `onUpdated` hook inside `LiveComponentHydrator::hydrate()` once the last prop has hydrated and before any `#[PostHydrate]`.
The hydrate callback of each prop the check reads reports it to `authorizeAccessOnceHydrated()`, and the last to arrive runs the check, in whatever order reflection lists them: `panelId` on every page, which `Pages\Page::hydratePanelId()` reports once the panel is restored and booted, `parentRecords` on a resource page (`hydrateParentRecords()`) and `record` on a record page (`hydrateRecord()`).
Each callback sets its prop before it reports, because UX assigns a prop only once its callback returns.
UX calls each callback after its checksum check, which covers every prop the server sent, and for `null` too, and none of the three is writable, so a request cannot drop one to skip the check.
`hydrateCanAuthorizeAccess()` runs it at `#[PostHydrate]` at priority 100 for a hydration that reported fewer, as a page subclass redeclaring one of the props without its `hydrateWith:` would; `$hasAuthorizedAccess`, set once the check passes, turns that run and any later one into a no-op, so a request runs the check once.
On a plain page the check is the page's `canAccess()`; a resource page asks its resource, its parents and its record first ([resource-pages.md](resource-pages.md#a-resource-pages-check-asks-the-404s-the-resource-the-parents-the-gate-and-the-hook-in-one-order)).
A refusal throws [the firewall's denial](../support/deny-response.md#a-refusal-wraps-security-cores-accessdeniedexception-and-carries-no-voters-reason), so a guest meets the firewall's entry point and a signed-in user a 403.

Residual: a prop the page declares itself hydrates before the check, since reflection lists a class's own props first, so its `hydrateWith:` callback and a setter the property accessor writes it through run on a refused page's client data before the check, where Livewire applies a client's updates only after Filament's `hydrate` hooks; its `onUpdated` hook runs after the check.

## Divergences

### The two access hooks run after mount and from the hydration, and carry no `#[Unexposed]`

Filament's `mountCanAuthorizeAccess()` and `hydrateCanAuthorizeAccess()` are Livewire trait hooks, which run after the page's own `mount()` and `hydrate()` and, on a live request, after every property has hydrated and before the client's updates are applied.
UX has neither hook, so here they are a `#[PostMount]` and a `#[PostHydrate]` hook, and the live request is checked from the props' hydrate callbacks instead ([semantics](#a-page-asks-its-gate-on-its-load-and-on-every-live-request-before-any-onupdated-hook)).
Filament marks both `#[Unexposed]` so Livewire never calls them from the browser; Sylament has no such attribute, because UX dispatches a request only to a `#[LiveAction]` method, a `#[LiveListener]` included, so neither hook nor any hydrate callback is reachable from the client.

### `getView()` and `getViewData()` have no counterpart, because a page names a template

Filament's `BasePage` renders through `$view` plus `getView()` / `getViewData()`, a Blade view name and a variable bag the page's own `render()` merges.
Ours renders through UX LiveComponent's `template_from_method: getTemplate`, which takes a template **name** and hands the component itself to Twig as `this`, so there is no bag to fill: a template reads whatever it needs off `this` by calling the page's own getters.
`$template` and `getTemplate()` are the port of `$view` and `getView()` under the standing Blade-view → Twig-template [idiom translation](../translations.md#idiom); `getViewData()` has nothing left to do and is not ported.
A customizer overrides the page's template, and its blocks are Stable names under [row T4 of the Twig promise](../../internals/stability.md#twig).

The same reasoning covers `getLayoutData()`'s third key, [recorded on `SimplePage`](simple-page.md#getlayoutdata-answers-two-keys-where-filaments-answers-three), the only class that fills it.

### `halt()`'s rollback flag is carried and ignored

`halt(bool $shouldRollbackDatabaseTransaction = false)` throws support's `Halt` with the flag set on the exception, and both record pages wrap their hook ladder in `try { … } catch (Halt) { return null; }`.
Neither reads the flag: page-level `CanUseDatabaseTransactions` is not ported, so there is no transaction to roll back and no honest place to consult it.
The profile page reads it for [the one write it wraps](edit-profile.md#a-save-runs-the-edit-pages-steps).
It is carried rather than dropped so that porting the transactions concern is additive: the exception already tells it what to do.

What the catch *does* fix is real: without it a `Halt` thrown from a `beforeSave` hook escapes `save()` and answers 500.
A halt thrown from the edit page's `beforeSave` is pinned stopping the ladder where the hook threw (no later hook runs, and the row is untouched); the create page's arm stops [its own ladder](create-record.md#create-runs-filaments-ladder-in-filaments-order-and-maps-after-the-mutator) the same way.

### Header actions are bound lazily rather than at boot

Filament caches header actions into the page's action registry at boot, through three hops: Livewire's `bootedInteractsWithActions()` (`vendor/filament/actions/src/Concerns/InteractsWithActions.php`) calls `cacheTraitActions()`, which `class_uses_recursive()`-walks the class for every `cache<TraitBasename>` method and so reaches `cacheInteractsWithHeaderActions()` (`vendor/filament/filament/src/Pages/Concerns/InteractsWithHeaderActions.php`).
That last one walks `getHeaderActions()`, stamps `->livewire($this)` on each group, sets a dropdown placement, and registers every action through `cacheAction()`; Blade then renders `getCachedHeaderActions()`, the already-bound list.
UX LiveComponent has no `booted*()`/`cache*()` trait hook to hang that on, so [`Pages\Concerns\InteractsWithHeaderActions`](../../../packages/panels/src/Pages/Concerns/InteractsWithHeaderActions.php), composed by [`Pages\Page`](page.md) so **every** panel page has it, does the same work **lazily**, at whichever of the two reads comes first.
[`InteractsWithFormActions`](form-actions.md) carries the identical walk for the form row one list over.

`getCachedHeaderActions()` is that walk.
It memoizes into a `?array $cachedHeaderActions`, set to `[]` *before* `getHeaderActions()` is called so a declaration that itself reaches `getAction()` cannot recurse, stamps every `ActionGroup` with `liveComponent($this)` (which propagates to its members) and `cacheAction()`s every plain entry and every `getFlatActions()` member of a group, then keeps and returns the declared list.
`cacheAction()` does both halves in one call: it stamps `liveComponent($this)` *and* registers the action under its own name.

The two reads are the two directions, and each needs a different half:

- **Out**, at render: the base page chrome reads `this.getCachedHeaderActions` rather than `this.getHeaderActions`, once, for every page that extends it, because the *binding* is what a trigger renders from.
  `CanOpenUrl::getUrl()` reaches the page through `getLiveComponentOrNull()`, so an unbound `CreateAction` renders as a `<button>` with no href instead of an `<a>` to the resource's create page, and `getDefaultActionRecordClass()`, `getDefaultActionRecordLabel()` and `getDefaultActionRecordTitle()` are skipped with it.
  No error anywhere, which is why the rendered `href` is pinned.
- **In**, when the browser posts a mount back: `getAction()` is overridden on the base to try the trait's own lookup first (the action cache, then [actions' method discovery](../actions/has-actions.md), which finds a `<name>Action()` or `<name>()` method returning an `Action`) and, **only when that misses**, to run the header and form walks once and look again.
  Render-time reading alone could never cover this: the request that *calls* a mounted action renders no header at all, so nothing would have populated the cache by the time the name was looked up.

So every declaration form works and none of them is stamped by hand.
`$this->fooAction()` listed in `getHeaderActions()` is the Filament shape and resolves through discovery; an action built **inline** in the list resolves too, and renders its URL, because the list the template renders is the bound one.
A table **record** action needs none of this either way: `BelongsToLiveComponent` falls through the action's table to the table's host.

The walk also stamps `dropdownPlacement('bottom-end')` on an `ActionGroup` whose placement is null, Filament's own default, so a bare header group opens under the end of its trigger rather than wherever the component default put it.

The residue is the memoization's scope.
Filament's cache is per boot and ours is per request object, which is the same thing for a page, but a `getHeaderActions()` that returns a *different* list depending on state read after the first call would be read once and frozen, where Filament would have frozen it at boot instead.
Both are caches of a declaration, and a declaration that varies mid-request is out of contract in either framework.

### `getHeaderActions()` is public, so a page copying Filament's protected override fatals

Filament declares `getHeaderActions()` `protected`; the port's `Pages\Concerns\InteractsWithHeaderActions::getHeaderActions()` is `public`.
PHP refuses to narrow visibility in an override, so a user copying Filament's `protected function getHeaderActions()` gets a fatal at class load rather than a silently empty header.
The trait's docblock gives the template as the reason, but the page chrome reads `this.getCachedHeaderActions`, so nothing outside the class reads the hook; declaring it `protected`, as Filament does, would reverse this.
