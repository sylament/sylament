---
title: Panel
description: "Configure a panel: its ID and path, its default, its brand, its routes and domains, booting it and reading the current one."
---

A `Panel` is an admin area of your application, and the panels package (`sylament/panels`) provides it.
It has a sidebar, a top bar and pages, served under a path of its own.
The `panel()` method of a panel provider, a class of your application that extends `PanelProvider`, receives a new `Panel` and returns it configured.
`sylament:install --panels`, which [Installation](../getting-started/installation.md#installing-sylament-with-a-panel) explains, writes the first provider for you, and `make:sylament-panel` writes the next one.
The example declares a panel at `/helpdesk` whose sidebar lists the dashboard Sylament ships.

<Example name="panels/panel/helpdesk" no-preview />

The makers write a provider in `src/Panels/`, in the `App\Panels` namespace.
Symfony's default service configuration makes every class under `src/` a service, and autoconfiguration tags each provider.
The panel therefore exists once its class does.
A provider registered without autoconfiguration takes the `SylamentPanelsBundle::PANEL_PROVIDER_TAG` tag.

`panel()` runs once per process, for every provider at the first lookup of any panel, so what it returns must not depend on the request.
A value that does, such as the signed-in user, goes in a closure a setter takes.
What must change on each request, such as the locale or component defaults, goes in a boot callback.
[Running code when the panel boots](#running-code-when-the-panel-boots) explains it.
`panel()` must not read the panels either: `PanelRegistry` or a resource's `getUrl()` called inside it throws a `LogicException`.
So does `CurrentPanel::get()` on a request a panel serves.

A panel's colors, icons, theme, fonts and dark mode are set on the Styling pages.
Those are [Colors](../styling/colors.md#changing-the-colors-of-one-panel), [Icons](../styling/icons.md#replacing-sylaments-icons), [Themes](../styling/themes.md) and [Dark mode](../styling/dark-mode.md).
The settings of its pages, resources, sidebar and layout each have a page: [Pages](pages.md), [Resources](resources.md), [Navigation](navigation.md) and [Layout](layout.md).
So do its search, its SPA mode and its plugins: [Global search](global-search.md), [SPA mode](spa-mode.md) and [Plugins](plugins.md).
`renderHook()` adds markup of your own at a named position of the panel's pages, as [Render hooks](../customization/render-hooks.md#registering-a-hook-for-one-panel) explains.

## Setting the ID and the path

`id()` names the panel, and every provider must call it once.
Each panel's ID must be unique: two providers with one ID fail, naming both.
Call `id()` first, because the `Panel::configureUsing()` closures that [Global settings](../support/global-settings.md) explains run inside it and override a setting made before.
The ID names the panel's routes and is what the makers' `--panel` option takes.
The `<body>` of the panel's pages carries the class `sy-panel-<id>`, as [CSS classes and tokens](../customization/css.md#scoping-a-rule-to-one-panel) explains.

`path()` sets the URL path the panel is served under.
A slash at either end is left out, so `path('/blog/')` serves the panel at `/blog`.
Without `path()`, the panel is served at the root of the site.
The dashboard answers at the panel's path itself.
Set a prefix only in `path()`, never on the import of the panel routes in `config/routes/`, where it adds to the path.
The example serves the intranet panel at `/staff/intranet`, where its dashboard answers.

<Example name="panels/panel/path" no-preview />

## Choosing the default panel

`default()` makes the panel the default one, which Sylament uses wherever it needs a panel outside a request one of the panels serves.
Your controller or command that calls a resource's `getUrl()` needs it.
So does a test that mounts a page without a panel ID, as the panels package's [Testing](testing.md#testing-a-page-of-another-panel) page explains.
A maker that finds several panels and no default asks which one to use, and without a terminal it fails until you pass `--panel`.
Without a default panel, those calls throw a `NoDefaultPanelSetException`.
`sylament:install --panels` and `make:sylament-panel` write `default()` into a provider when no other panel is the default.
`PanelRegistry::getDefault()` returns the default panel, and when two panels call `default()`, the one whose provider is registered first wins.
The example makes the billing panel the default.

<Example name="panels/panel/default" no-preview />

## Setting the brand name and logo

`brandName()` sets the name the panel shows for your brand, a string or a message made with Symfony's `t()`.
The name follows the page's title in the browser tab, as in "Posts — Storefront", and takes the logo's place when no logo is set.
A panel has no brand until you set one: its tab shows the page's title alone, and the logo's place stays empty.

`brandLogo()` sets the logo, an AssetMapper path, a URL or a `data:` URI, as `favicon()` takes, such as `/images/storefront-logo.svg` for a file under `public/`.
A `Markup`, or a template made with `template()`, as [Text](../support/text.md#rendering-a-template-as-a-text) explains, renders as markup instead.
The logo image's alternative text is the brand name followed by "logo", such as "Storefront logo".
The logo stands in the top bar on a wide screen and at the top of the sidebar on a narrow one.
In both places it links to the panel's home.
A simple page, a page without the sidebar, shows it in its header.
The example names the storefront panel and gives it a logo.

<Example name="panels/panel/brand" no-preview />

| Method | What it does |
| --- | --- |
| `darkModeBrandLogo()` | Sets the logo shown in [Dark mode](../styling/dark-mode.md), in place of `brandLogo()`'s |
| `brandLogoHeight()` | Sets the logo's height as a CSS length, `1.5rem` by default |
| `favicon()` | Sets the icon in the browser tab, as an AssetMapper path, a URL or a `data:` URI |
| `homeUrl()` | Sets the URL the logo links to, the panel's root by default |

## Linking to the panel's routes

`route()` returns the URL of one of the panel's routes from its short name.
The short name is `pages.<slug>` for a page, `resources.<slug>.<page>` for a page of a resource, and its own name for a route of your own.
A panel with a login page, which [Authentication](authentication.md) explains, also has `auth.login` and `auth.logout`.
A panel with account pages, which [Account pages](account-pages.md) explains, also has their routes, whose short names start with `auth.`.
It takes the route's parameters as an array keyed by name, and `absolute: false` returns the path without the scheme and host.
The example returns the URL of the helpdesk panel's dashboard, in a service of your application.

<Example name="panels/panel/route" no-preview />

`getUrl()` returns the absolute URL of the panel's root, and `generateRouteName()` the full name of a route from its short name.
Each full name starts with `sylament.` and the panel's ID, which is what Symfony's `path()` and `url()` take in Twig.
On a panel served on two or more domains, every name also holds the domain after the panel's ID.
`route()` is therefore the form that keeps working when you add a domain.

| Route | What it does |
| --- | --- |
| `sylament.<panel>.pages.<slug>` | Shows a page, at the panel's path followed by the page's slug |
| `sylament.<panel>.resources.<slug>.<page>` | Shows a page of a resource, at the panel's path, the resource's slug and the page's path |
| `sylament.<panel>.auth.login` | Shows the login page of a panel that calls `login()`, at the panel's path followed by the login slug, `/login` unless `loginRouteSlug()` sets another, and takes its sign-in `POST` |
| `sylament.<panel>.auth.logout` | Takes the sign-out `POST` of a panel that calls `login()`, at the panel's path followed by `/logout`, which the firewall's logout listener answers |
| `sylament.<panel>.auth.register` | Shows the registration page of a panel that calls `registration()`, at the panel's path followed by `/register` unless `registrationRouteSlug()` sets another |
| `sylament.<panel>.auth.password-reset.request` | Shows the page of `passwordReset()` that asks for a reset link, at `/password-reset/request` below the panel's path |
| `sylament.<panel>.auth.password-reset.reset` | Shows the page a reset link opens, at `/password-reset/reset` below the panel's path |
| `sylament.<panel>.auth.profile` | Shows the profile page of a panel that calls `profile()`, at `/profile` below the panel's path unless the page has another slug |
| `sylament.<panel>.auth.email-verification.prompt` | Shows the page that asks an unverified user to verify their address, at `/email-verification/prompt`, for `emailVerification()` |
| `sylament.<panel>.auth.email-verification.verify` | Takes the opened link that verifies an address, at `/email-verification/verify` |
| `sylament.<panel>.auth.email-change-verification.verify` | Takes the opened link that completes an email change, at `/email-change-verification/verify`, for `emailChangeVerification()` |
| `sylament.<panel>.auth.email-change-verification.block-verification` | Takes the opened link that blocks an email change, at `/email-change-verification/verify/block` |
| `sylament.<panel>.<name>` | Answers a route of your own, at the panel's path followed by the route's path |
| `sylament.<panel>.home` | Redirects to the first entry of the sidebar, on a panel with no page or route of your own at its root, and names the page or your own route at the root when one answers there |

## Adding routes of your own to the panel

`routes()` adds routes of your own to the panel through a closure that receives the `RoutingConfigurator` of Symfony's [Routing](https://symfony.com/doc/current/routing.html), as a `config/routes.php` file does.
Type the closure's parameter `RoutingConfigurator`, because the panel passes it by its type alone.
Each route's name starts with `sylament.` and the panel's ID, its path starts with the panel's path, and the panel boots before its controller runs.
Your routes are matched before the panel's pages, so a static path such as `/posts/export` wins over a page at `/posts/{record}`.
A route of your own that answers `GET` at a page's exact path, or takes a page's route name, fails, naming both.
The example adds a yearly report at `/analytics/reports/{year}`, answered by a controller of your application.

<Example name="panels/panel/routes" no-preview />

## Serving the panel on a domain

`domain()` serves the panel on one host, so its routes answer that host's requests and no other's.
Give the host alone, with no scheme, port or path.
`domains()` takes several hosts, and each then has the panel's routes, with the host in every route name.
A host taken from the environment comes into the provider through its constructor, with `#[Autowire(env: 'CLIENTS_HOST')]`.
Symfony reads the host when it builds its routes, so a new value applies after `cache:clear`.
The example serves the clients panel, with its `Settings` page, at the root of `clients.example.com`.

<Example name="panels/panel/domain" no-preview />

## Setting the importmap entrypoints

`importmap()` names the importmap entrypoints of [AssetMapper](https://symfony.com/doc/current/frontend/asset_mapper.html) that a page of the panel loads, `sylament` by default.
The `sylament` entrypoint is the `assets/sylament.js` file that `sylament:install --panels` writes, as [Installation](../getting-started/installation.md#loading-sylaments-javascript) explains.
A list replaces the default, so name `sylament` in it, since it starts Sylament's controllers.
Your application's `app` entrypoint, with the CSS it imports, reaches a panel only when the panel names it.
For a stylesheet alone, [Themes](../styling/themes.md#adding-a-stylesheet) adds one with `assets()`.
The example loads a `newsletter` entrypoint after Sylament's on the newsletter panel's pages.

<Example name="panels/panel/importmap" no-preview />

## Warning about unsaved changes

`unsavedChangesAlerts()` makes the browser ask before the user leaves a page of the panel that holds unsaved edits.
It asks on a resource's create or edit page whose form holds a change not saved yet.
Outside SPA mode, it also asks on any page of the panel while a modal of the page's own actions is open.
A page of your own asks for its form too once it uses the unsaved-changes trait [Pages](pages.md#warning-about-unsaved-changes) explains.
An action that redirects after it saves never asks.
The example turns the warning on for the catalog panel.

<Example name="panels/panel/unsaved-changes" no-preview />

## Running code when the panel boots

`bootUsing()` adds a callback that runs when the panel boots, once per request a panel route serves, before the page is built.
It runs on each live request of the panel's pages too, so what it sets holds for every action and re-render.
Set there what depends on the request, such as the locale, and component defaults for this panel alone, as [Global settings](../support/global-settings.md#configuring-components-for-one-panel) shows.
Sylament's texts show in another locale once your catalogues translate them, as [Translations](../customization/translations.md#translating-sylament-into-another-locale) explains.
The callback receives the panel, and a closure written in `panel()` reaches the provider's services through `$this`.
A plugin's `boot()` runs before it, as [Plugins](plugins.md#booting-the-plugin-on-each-request) explains.
The example serves the Bratislava panel in Slovak.
It sets the locale of the translator and of the main request, so the text of the actions on its live requests is Slovak too.

<Example name="panels/panel/boot" no-preview />

> [!WARNING]
> Never call a `Panel` setter or write a static property in a boot callback.
> The panel is built once per process.
> In a worker, a setter that fills a list, such as `pages()`, then adds to it again on every request.

## Reading the current panel

`CurrentPanel::get()` returns the panel serving the request, and `null` outside one, such as in a controller outside the panel's routes or in a command.
Take `CurrentPanel` in your service's constructor to call it.
On the live requests of a Live Component of your own inside a panel page, the panel the component first rendered in is current while it renders and while its actions run.
It is not current yet while the component hydrates, so a `#[PostHydrate]` method of yours, a filterable table's `table()`, the schemas and the mounted actions, which the hydration builds, see no panel, and what they build keeps what they read for the request.
Read the panel while the component renders to follow it, as a render hook does.
In a Twig template, `sy_current_panel()` returns the same panel, and `sy_current_page_path()` returns the path of the page the request renders.
A page's and a resource's `getPanel()`, which [Pages](pages.md#linking-to-the-page) and [Resources](resources.md#getting-the-url-of-a-resources-page) explain, return the panel too, and the default panel outside one.
A plugin's `get()` returns the plugin the current panel holds, as [Plugins](plugins.md#configuring-the-plugin-per-panel) explains.
The example returns the ID of the panel a request runs in, in a service of your application.

<Example name="panels/panel/current-panel" no-preview />

| Method | What it does |
| --- | --- |
| `PanelRegistry::all()` | Returns every panel keyed by its ID, in the order of their providers |
| `PanelRegistry::get()` | Returns the panel of an ID, or `null` |

| Function | What it does |
| --- | --- |
| `sy_current_page_path()` | Returns the path of the page the request renders, decoded and without a trailing slash, `/` for a page at the root, and `null` outside a page. On a live request of a page it returns the page's path, without `/_live` and what follows |

## Adding another panel

`make:sylament-panel` writes the provider of another panel, a command the panels package adds to [MakerBundle](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html), as [Installation](../getting-started/installation.md#installing-makerbundle) explains.
The command takes the panel's ID:

```console
php bin/console make:sylament-panel editorial
```

The command writes `src/Panels/EditorialPanelProvider.php` and serves the panel at a path equal to its ID.
The ID starts with a letter, followed by letters, digits, dashes and underscores.
A panel beside the default one discovers its resources and pages under `src/Sylament/Editorial/`, so the classes of the two panels stay apart.
Each panel has its own path, pages, resources, sidebar and look, and a page or resource that two panels list serves in both.
The example is the provider the command writes for `editorial` beside a default panel.

<Example name="panels/panel/editorial-panel-provider" no-preview />

| Option | What it does |
| --- | --- |
| `--force`, `-F` | Overwrites a provider that exists, where the command otherwise fails |
