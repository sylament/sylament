---
description: 'The panel route loader, the page controller every panel route points at, and the document template it renders.'
ports:
  - vendor/filament/filament/routes/web.php
  - vendor/filament/filament/src/Panel/Concerns/HasRoutes.php
  - vendor/filament/filament/src/Pages/Concerns/HasRoutes.php
  - vendor/filament/filament/src/Resources/Resource/Concerns/HasRoutes.php
  - vendor/filament/filament/resources/views/components/layout/base.blade.php
owns:
  - packages/panels/src/Controllers/PageController.php
  - packages/panels/src/Panel/Concerns/HasRoutes.php
  - packages/panels/src/Routing/
  - packages/panels/templates/partials/Document/index.html.twig
---
# Routing (panels)

[`PanelRouteLoader`](../../../packages/panels/src/Routing/PanelRouteLoader.php) turns every registered panel into routes, [`PageController`](../../../packages/panels/src/Controllers/PageController.php) is the action each of them points at, and the [Document template](../../../packages/panels/templates/partials/Document/index.html.twig) is the `<html>` shell the controller renders around the page.
The page chrome the page's own component renders is [custom-pages.md](custom-pages.md#the-block-contract-is-the-page-bodys-public-api)'s.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`HasRoutes`](../../../packages/panels/src/Panel/Concerns/HasRoutes.php): `path()` / `getPath()` | [`Panel/Concerns/HasRoutes.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasRoutes.php) | done | — | [diverges](#the-route-import-carries-no-prefix-because-the-panel-path-is-authoritative) |
| `HasRoutes`: domains, the home URL, the route closures, `getUrl()` and `getRedirectUrl()` | the rest of `HasRoutes.php` | todo | — | — |
| [`PanelRouteLoader`](../../../packages/panels/src/Routing/PanelRouteLoader.php), the page family | [`routes/web.php`](../../../vendor/filament/filament/routes/web.php)'s page loop and [`Pages/Concerns/HasRoutes.php`](../../../vendor/filament/filament/src/Pages/Concerns/HasRoutes.php)' `registerRoutes()` / `routes()` | done | — | [semantics](#panelrouteloader-mounts-the-whole-panel-surface-in-one-pass-over-the-panel-registry) · [diverges](#the-route-import-carries-no-prefix-because-the-panel-path-is-authoritative) |
| [`PanelRouteLoader`](../../../packages/panels/src/Routing/PanelRouteLoader.php), the resource family and its nesting | [`Resources/Resource/Concerns/HasRoutes.php`](../../../vendor/filament/filament/src/Resources/Resource/Concerns/HasRoutes.php)' `registerRoutes()` / `routes()` | done | — | [semantics](#panelrouteloader-mounts-the-whole-panel-surface-in-one-pass-over-the-panel-registry) · [nested-resources.md](nested-resources.md) |
| [`PanelRouteLoader`](../../../packages/panels/src/Routing/PanelRouteLoader.php), the route-name collision guard | no Filament counterpart | done | — | [diverges](#two-mounts-deriving-one-route-name-throw-and-a-path-collision-stays-unguarded) |
| [`PanelRouteLoader`'s placeholder guard](../../../packages/panels/src/Routing/PanelRouteLoader.php) | no Filament counterpart | done | — | [diverges](#the-loader-refuses-a-placeholder-the-page-cannot-mount-which-filament-does-not) · [diverges](#the-loader-narrows-a-record-placeholder-a-separator-follows-because-the-compilers-default-excludes-it) |
| [`PageController`](../../../packages/panels/src/Controllers/PageController.php) | no Filament counterpart: a Filament page is its own route action | done | — | [diverges](#a-panel-page-is-rendered-by-a-controller-not-routed-to-directly) · [semantics](#the-controller-reads-the-document-values-off-the-un-mounted-page) |
| [`PageController`](../../../packages/panels/src/Controllers/PageController.php), the route parameters as component props | no Filament counterpart | done | — | [semantics](#componentprops-hands-the-page-every-route-parameter-not-starting-with-_) |
| [`PageController`](../../../packages/panels/src/Controllers/PageController.php), the mount-time HTTP exception unwrap | no Filament counterpart | done | — | [diverges](#a-mount-time-http-exception-is-unwrapped-from-twigs-render-error) |
| [Document template](../../../packages/panels/templates/partials/Document/index.html.twig) | [`components/layout/base.blade.php`](../../../vendor/filament/filament/resources/views/components/layout/base.blade.php) | in progress | — | [detail](#the-document-carries-the-panels-head-but-not-its-csrf-meta-or-broadcasting) · [diverges](#the-document-calls-importmap-unguarded) |
| The document's panel head: the favicon, the panel marker, `sylament_styles(theme:, assets:)`, the font preloads and provider HTML, the `:root` style, the panel's entries and the `sy-panel-<id>` body class | `base.blade.php`'s favicon, theme, font and `:root` lines and its `fi-panel-<id>` class | done | — | [panel.md](panel.md#the-document-prints-the-panels-favicon-fonts-and-sidebar-width-in-its-head) · [panel.md](panel.md#a-panel-page-loads-the-panels-own-entries-never-the-applications-app) |
| The document's Turbo tracking of the panel head | no Filament counterpart: Livewire's `wire:navigate` replaces Turbo Drive | done | — | [semantics](#a-panel-head-is-tracked-for-turbo-and-an-application-page-is-not) |
| The document's regions, `document_head` and `document_body`, and its four inner blocks | no Filament counterpart: a Blade layout has no blocks | done | — | [semantics](#the-document-is-six-region-blocks-around-its-render-hook-positions) |
| The document's render-hook positions, scoped to the page | `base.blade.php`'s `FilamentView::renderHook()` calls | done | — | [semantics](#the-document-is-six-region-blocks-around-its-render-hook-positions) · [diverges](#the-scripts-hooks-sit-around-the-importmap-in-head) |
| The document's layout dispatch over `layoutProps` | Livewire's `->layout($this->getLayout(), …)` | done | — | [custom-pages.md](custom-pages.md#every-layout-takes-one-five-prop-contract) |
| The document's `<html>` attributes from `getExtraHtmlAttributes()` | no Filament counterpart | done | — | [page.md](page.md#getextrahtmlattributes-sets-the-documents-root-attributes-beside-its-lang) |
| The document's first-paint theme script, support's `ThemeScript` partial with the panel's dark-mode settings | `base.blade.php`'s dark-mode scripts | done | — | [panel.md](panel.md#a-panels-dark-mode-settings-reach-html-the-first-paint-script-and-the-switcher) · [theme-switcher.md](../support/theme-switcher.md#the-first-paint-is-one-script-and-it-agrees-with-the-controller) |
| The document's CSP nonce on its script and style sinks | `Vite::cspNonce()` on the scripts of `base.blade.php`; its `<style>` sinks carry no nonce there | done | — | [semantics](#a-panel-page-runs-under-a-nonce-policy-with-strict-dynamic-and-inline-style-attributes) |
| The document's notifications outlet | `@livewire(Notifications::class)` in `base.blade.php` | done | — | [semantics](#the-notifications-outlet-is-the-documents-and-the-actions-outlet-is-not) |
| The document `<title>` reduces a `Markup` page title and brand name to their text | [`base.blade.php:37-38`](../../../vendor/filament/filament/resources/views/components/layout/base.blade.php)'s `trim(strip_tags(…))` | todo | — | [detail](#the-document-title-prints-a-markup-page-title-or-brand-name-raw) |
| The document's `lang` and `dir` from the locale switcher's locale | [`base.blade.php`](../../../vendor/filament/filament/resources/views/components/layout/base.blade.php)'s `<html lang dir>` | done | — | [diverges](#the-documents-lang-and-dir-follow-the-locale-switcher-and-dir-comes-from-icu-not-a-catalogue-key) |
| Access control on a panel's live requests | [`Panel/Concerns/HasMiddleware.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasMiddleware.php)'s `authMiddleware()` and persistent middleware | blocked | authorization | [detail](#a-panels-access-rules-do-not-reach-its-live-requests) |
| _rest not audited yet_ | — | — | — | — |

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

Filament builds the document `<title>` from `trim(strip_tags($livewire->getTitle()))` and `trim(strip_tags(filament()->getBrandName()))` (`base.blade.php:37-38`), so a title or brand name given as `Htmlable` reads as its text in the browser tab.
The port's [`Document`](../../../packages/panels/templates/partials/Document/index.html.twig) prints `pageTitle` and `panel.getBrandName` with `{{ }}` in its `document_title` block, which renders a `Markup` raw, and a `<title>` shows its tags as text.
Next step: pass both through `sy_plain_text` (support's `MarkupExtension`) and trim them, and pin a `Markup` title with an entity.

### The document carries the panel's head but not its CSRF meta or broadcasting

`Document/index.html.twig` renders the title (the page title, then the brand name when the panel has one), the panel's favicon and marker, the first-paint theme script, the panel's stylesheets, fonts and `:root` style ([panel.md](panel.md#the-document-prints-the-panels-favicon-fonts-and-sidebar-width-in-its-head)), the importmap of the panel's entries, a `<body>` carrying the `sy` marker, `sy-panel-<id>` and whatever [`getExtraBodyAttributes()`](custom-pages.md#the-document-body-always-carries-the-sy-marker) answered, the page's layout with the page's live component in its content block, and the notifications outlet, in the regions [the region table](#the-document-is-six-region-blocks-around-its-render-hook-positions) lists.
The layout is the component the page's [`getLayout()`](custom-pages.md#every-layout-takes-one-five-prop-contract) names, handed the `maxContentWidthClass` the controller [resolved for this request](simple-page.md#the-width-resolution-is-one-ladder-in-the-controller) among its five props.

Filament's `base.blade.php` also carries what the unported panel traits configure: the CSRF meta tag and broadcasting.
Each lands with the `Panel/Concerns` trait that configures it, in the region the table names.

### A panel's access rules do not reach its live requests

Every action, save, delete and re-render of a panel page reaches the server through UX's `ux_live_component` route, mounted under the application's live prefix (`/_components` in the recipe), because [`PageComponentPass`](../../../packages/panels/src/DependencyInjection/Compiler/PageComponentPass.php) registers every page with `route: 'ux_live_component'`.
So an `access_control` rule on the panel's path, or a listener keyed on its route names, guards the page load and none of its live requests, while `#[IsGranted]` on a page class guards its live requests and not the page load.
A live request knows its panel only once the page's panel prop hydrates ([semantics](page.md#the-panel-prop-names-and-boots-the-panel-while-it-hydrates)), which is after the firewall and every `kernel.request` listener have run.
No Sylament code checks access on a live request.
UX's props checksum binds the props to the component name and `framework.secret` (`LiveComponentHydrator::calculateChecksum()`), not to a user, a session or a time, so a live request carrying props one user received is accepted from anyone who sends it.
A table action's record key travels in the action's arguments, which the checksum does not cover, so authorization has to check the record itself on every call.
Filament applies a panel's `authMiddleware()` to every Livewire update as persistent middleware ([`HasMiddleware.php:50-60`](../../../vendor/filament/filament/src/Panel/Concerns/HasMiddleware.php)), and `CanAuthorizeAccess` checks access again on hydrate ([custom-pages.md](custom-pages.md)).
Until authorization lands, an application guards the live route itself: an `access_control` rule on its live prefix, which covers every live component of the application, or `#[IsGranted]` on every page class beside the rule on the panel's path.
**Next step:** with authorization, put each panel's live requests under the panel's own path (UX enforces a component's `route:`, which `PageComponentPass` overwrites) or identify the panel before the firewall runs, and apply the panel's access rules to the page load and its live requests alike.

## Semantics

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
The route name is the parent's plus the kebab-cased **relationship**, not the child's slug, and [the duplicate-name guard](#two-mounts-deriving-one-route-name-throw-and-a-path-collision-stays-unguarded) is what keeps two children of one parent apart.
Such a route carries a fourth default, `_sylament_parent_params` — the ancestor parameter names, root-first — which `PageController` reads to fold exactly those route parameters into the page's one `parentRecords` prop, unsetting each so none lands in the component's attribute bag.
A flat route carries neither.
The loader refuses two shapes Filament builds silently: a chain naming a resource the panel does not register, and a parent parameter colliding with `record` or with an ancestor's.

Two things beyond mounting.
Every page class file, every resource class file and every provider class file is added to the collection as a `FileResource`: the routes are derived from method bodies (`getSlug()`, `$routePath`, `getPages()`, `panel()`) that Symfony's `ObjectLoader` cannot see — it tracks only the loader class and its parents — so without them a dev-mode route cache would survive a renamed slug.
And an entry that is not the subclass it claims to be throws a `LogicException` naming the class, at route-build time rather than at the request that finally hits it: `pages()` entries against `Page`, `resources()` entries against `Resource`, and a resource's own `getPages()` entries against `Page`.
A third refusal has the same shape: [every `{placeholder}` in a mounted path must reach the page](#the-loader-refuses-a-placeholder-the-page-cannot-mount-which-filament-does-not) — through a parent key the loader folds itself, a `mount()` parameter, or a public property — else ux paints the leftover onto the live root as a stray HTML attribute and nothing reports it.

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
The points an application adds to without replacing anything are render-hook positions, each rendered with the page's `renderHookScopes`, the scopes the controller read off [`getRenderHookScopes()`](custom-pages.md#a-page-scopes-its-render-hooks-to-its-class):

| Region | Holds, in order |
| --- | --- |
| `document_head` | `panels::head.start`; the charset and viewport metas; the favicon; the `sylament-panel` meta; `document_title`; the `ThemeScript` partial; `panels::styles.before`; `document_stylesheets` (`sylament_styles(theme:, assets:)`, the font preloads and provider HTML, the panel's `:root` style); `panels::styles.after`; `panels::scripts.before`; `document_javascripts` holding `document_importmap` (`importmap()` of the panel's entries); `panels::scripts.after`; `panels::head.end` |
| `document_body` | `panels::body.start`; the layout dispatch, with the page's live component in its `content` block; the notifications outlet; `panels::body.end` |

A start or end hook sits inside its region at its edge, and a before and after pair sits outside the block it brackets, so an override of `document_stylesheets` or `document_javascripts` keeps another package's hooks.
The layouts render their own positions ([layout-templates.md](layout-templates.md#the-shell-renders-filaments-layout-positions)).
The Document renders on a page load only, as Filament's layout is not re-rendered by Livewire, so its hooks never render on a live request.

### A panel page runs under a nonce policy with `'strict-dynamic'` and inline style attributes

The Document hands a nonce to its four sinks inside `{% guard function csp_nonce %}`: the first-paint theme script's `nonce` attribute, which the `ThemeScript` partial guards itself, `importmap(panel.getImportmapEntrypoints, {nonce: csp_nonce('script')})`, which nonces the importmap, its polyfill loader and its module script, `sylament_styles(theme: …, nonce: …)`, which takes the `csp_nonce('style')` the Document resolves once under the guard, and the panel's `:root` `<style>`.
`csp_nonce()` is the function a CSP bundle such as NelmioSecurityBundle registers and adds to its header, as EasyAdmin's layout reads it; Twig resolves the guard when it compiles the template, so without such a bundle the Document compiles its plain markup and nothing changes.
An application's own base template outside panels calls `sylament_styles(nonce: …)` the same way.

The policy a panel page renders under with no violation, measured at the first paint of a page with a schema and of a resource listing in headless Chrome:

```
default-src 'none'; script-src 'nonce-{n}' 'strict-dynamic'; style-src 'self' 'nonce-{n}'; style-src-attr 'unsafe-inline';
img-src 'self' data:; font-src 'self'; connect-src 'self'; base-uri 'none'; form-action 'self'
```

- `script-src` needs `'strict-dynamic'`: AssetMapper's `<link rel="modulepreload">` tags carry no nonce, so under `'self' 'nonce-…'` without it the preloaded `controllers.js` imports the `data:` loader of `live.min.css`, the one stylesheet a controller still autoimports, with no nonce, the module graph fails and no controller connects; under a nonce alone every preload link is reported once and the graph still loads through the nonced module script.
- A font provider other than the local one links a stylesheet on its own origin (`fonts.bunny.net`, `fonts.googleapis.com` with its files on `fonts.gstatic.com`), which `style-src` and `font-src` must then allow.
- `style-src-attr 'unsafe-inline'` stays: per-instance colours, grid columns and widths are inline `style` attributes, as in Filament, and the tabs and notifications controllers write `style` and HTML through `setAttribute()` and `insertAdjacentHTML()`, which a strict `style-src` blocks.
- `img-src data:` covers the SVG icons inside the shipped stylesheet, and `connect-src 'self'` the live requests.
- `framework.asset_mapper.importmap_script_attributes` is no nonce lever: it is a constructor argument of the shared importmap renderer, fixed for a worker's process, and a static nonce there is baked into the polyfill loader beside the per-call one.

A live re-render, an open modal and FilePond were not run under the policy; FilePond's workers and previews most likely also need `worker-src blob:` and `img-src blob:`.
The policy was measured on a page without the panel head that links the stylesheets and the panel's own entries, and what the first bullet says of the `live.min.css` loader is read from AssetMapper's renderer, not measured under the policy.
Dropping `'strict-dynamic'` waits on AssetMapper nonce-ing its preload links.

### The notifications outlet is the document's, and the actions outlet is not

The notifications outlet is `<twig:SylamentNotifications:Notifications />` as a direct `<body>` child outside the layout — the position Filament's `@livewire(Filament\Livewire\Notifications::class)` holds in `base.blade.php` — and it is the document's job rather than the application's because panels requires `sylament/notifications`.
It is also why a panel application needs `framework.session` enabled: the outlet drains the flash bag on **every** page render, and `RequestStack::getSession()` throws `SessionNotFoundException` on a request that carries none — so a session-less panel fails on its first page, not on its first toast.
The **actions** outlet deliberately is not here, and Filament agrees: `<x-filament-actions::modals />` sits in its *page* view, not its layout.
Ours has a second, harder reason — [`Modals`](../actions/has-actions.md) resolves its host live component by walking ux-twig-component's `ComponentStack`, so it only works rendered inside the component whose actions it shows, which a document-level outlet is not.

### A panel head is tracked for Turbo, and an application page is not

Turbo Drive's head merge only appends stylesheets and scripts, so a Turbo visit from an application page into a panel, or from one panel into another, would keep the previous page's CSS and JS on the new one.
The Document marks every `<link>` and `<style>` `sylament_styles()` prints and its own `:root` `<style>` `data-turbo-track="reload"`, and prints `<meta name="sylament-panel" content="<id>" data-turbo-track="reload">`, so every visit that crosses into, out of or between panels changes the tracked signature and Turbo makes it a full page load.
The marker is what tells two panels apart whose sheets and palettes come out identical, which would otherwise share one signature and let a visit between them keep the first panel's entries, favicon and font HTML.
Every tracked element is the same on every page of one panel, the nonce aside, which Turbo strips before comparing, so a visit inside one panel stays a Turbo visit.
An application's own pages are never tracked by Sylament: it calls `sylament_styles()` with no attributes, and a tracked application page would reload on every visit between its own pages.
A `<meta name="turbo-root">` that would make leaving a panel one request instead of two is left to the application, with Turbo support as a whole.

## Divergences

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
What a user writes is unchanged — a `Page` subclass listed in `pages()` — and the page is still a live component once rendered, so its actions round-trip through `ux_live_component` exactly as Filament's do through Livewire's.

One wiring consequence falls out of it, and it is invisible until a panel is mounted near the root: `ux_live_component`'s path is `/{_live_component}/{_live_action}`, so an application importing that route without the recipe's `/_components` prefix has it match `/admin` first and every panel page 404s with *Component "admin" not found*.
The test kernel mounts it under the prefix for that reason.

### The loader refuses a placeholder the page cannot mount, which Filament does not

For every `{name}` in a mounted path, [`PanelRouteLoader`](../../../packages/panels/src/Routing/PanelRouteLoader.php) requires one of three things: the name is a **parent parameter** the loader folds itself, the page's `mount()` **declares a parameter** of that name, or the page declares a **public property** of that name.
Otherwise it throws a `LogicException` naming the page, the path and the placeholder, at route-build time, the shape its collision guards use.

Filament needs no such guard because a Livewire page *is* its own route action and an unmatched parameter is a missing-argument error.
Here the parameter is handed to ux-twig-component, which matches it against `mount()` parameters, then against writable properties, and paints whatever is left onto the live root as an HTML attribute — no exception, no log, and a page that silently shows the wrong record or none at all.

The shipped guard reads placeholders with `/\{([^}]+)\}/`, so a Symfony inline requirement is captured **whole**: a path written `/{record<\d+>}` would be checked for a parameter literally named `record<\d+>` and refused.
Nothing in the toolkit or the demo writes one — a page path is a slug and a bare `{record}` — so the shape is recorded rather than worked around; normalising the capture is a one-line change if a consumer ever wants inline requirements.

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

### Two mounts deriving one route name throw, and a path collision stays unguarded

`RouteCollection::add()` unsets a name before assigning it and checks nothing, so two mounts deriving one route name would leave the later one standing and the earlier one unreachable — with no error at route-build time, at request time or in `debug:router` — and resources multiply the ways to collide (two pages sharing a `$slug`, two resources sharing a slug, a resource page landing on a page's name).
Every mount goes through one `addRoute()` that records the name's owner and throws a `LogicException` naming both mounts when a second claims it.
The compile-time [component-name check](page.md#pages-register-as-live-components-through-a-compiler-pass-over-a-per-class-attribute) does not cover this and cannot: it keys on the FQCN, which is exactly what differs when two classes derive one slug.
Two of the three collision kinds are pinned; the third, a resource page landing on a panel page's name, runs through the same `$owners` map with no per-kind branch.

The guard covers **names**, not **paths**.
Two mounts that derive one path under two different names both reach the collection, and the router answers one of them — first-wins, silently.
That stays unguarded on purpose.
A path collision is at least *visible*: both routes are listed in `debug:router`, with their paths, where a name collision shows up nowhere at all.
And a useful path guard would have to reason about placeholder equivalence (`/{record}/edit` and `/{id}/edit` are the same path) and about matcher precedence between a static and a dynamic segment — router work, not loader work, and duplicating it would only add a second opinion that can disagree with the real matcher.
Revisit if a real panel hits it.

### The document calls `importmap()` unguarded

`Document/index.html.twig` calls `importmap()` with no `{% guard function importmap %}`, as it guards `csp_nonce()`, because panels requires `symfony/asset-mapper` and `symfony/asset`: the Document calls `importmap()` and `asset()` on every page, and the shell's JS (the sidebar Stimulus controller, live components) has no delivery path outside AssetMapper, since Encore is unsupported ([assets.md](../../internals/assets.md#is-webpack-encore-supported)).
FrameworkBundle registers `importmap()` and `asset()` for a non-dev requirement, so an application installing panels has both functions with no configuration of its own.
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
