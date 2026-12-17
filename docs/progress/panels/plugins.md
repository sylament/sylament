---
description: 'The plugin contract a package implements to extend a panel, the base class whose make() and get() reach the container and the current panel, the panel methods that register plugins, and how a plugin is packaged, what it reaches and how it is tested.'
ports:
  - vendor/filament/filament/src/Contracts/Plugin.php
  - vendor/filament/filament/src/Panel/Concerns/HasPlugins.php
owns:
  - packages/panels/src/Contracts/Plugin.php
  - packages/panels/src/DependencyInjection/Compiler/PluginResolverPass.php
  - packages/panels/src/DependencyInjection/PluginResolver.php
  - packages/panels/src/Panel/Concerns/HasPlugins.php
  - packages/panels/src/Plugin.php
---
# Plugins (panels)

A plugin extends [`Sylament\Panels\Plugin`](../../../packages/panels/src/Plugin.php), which implements Filament's interface as [`Sylament\Panels\Contracts\Plugin`](../../../packages/panels/src/Contracts/Plugin.php).
An application registers it on one panel with `->plugin(BlogPlugin::make())` and configures it fluently per panel; the plugin brings its resources, pages, render hooks, colors, fonts and stylesheets into that panel and boots once per request in it.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Contracts\Plugin`](../../../packages/panels/src/Contracts/Plugin.php): `getId()`, `register()`, `boot()` | [`Contracts/Plugin.php`](../../../vendor/filament/filament/src/Contracts/Plugin.php) | done | — | [diverges](#a-plugin-extends-plugin-where-a-filament-plugin-implements-the-interface) |
| [`Plugin::make()`](../../../packages/panels/src/Plugin.php) | the `make()` Filament's plugin docs have every plugin write, `app(static::class)` | done | — | [semantics](#make-builds-a-new-plugin-per-call-through-the-container) · [diverges](#make-and-get-go-through-a-resolver-not-the-container-global) |
| [`Plugin::get(?Panel $panel = null)`](../../../packages/panels/src/Plugin.php) | the `get()` Filament's plugin docs have every plugin write, `filament(app(static::class)->getId())` | done | — | [semantics](#get-without-a-panel-finds-one-only-in-a-panels-own-requests) · [diverges](#get-looks-up-by-class-and-never-falls-back-to-the-default-panel) · [diverges](#make-and-get-go-through-a-resolver-not-the-container-global) |
| [`Plugin::boot()`](../../../packages/panels/src/Plugin.php), empty | no Filament counterpart: Filament's interface makes every plugin write it | done | — | — |
| [`PluginResolver`](../../../packages/panels/src/DependencyInjection/PluginResolver.php), [`PluginResolverPass`](../../../packages/panels/src/DependencyInjection/Compiler/PluginResolverPass.php) and `SylamentPanelsBundle::PLUGIN_TAG` | `app()` | done | — | [semantics](#the-plugin-pass-mirrors-supports-component-pass-without-sharing-it) |
| [`HasPlugins`](../../../packages/panels/src/Panel/Concerns/HasPlugins.php): `plugin()` / `plugins()` | [`Panel/Concerns/HasPlugins.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasPlugins.php) | done | — | [diverges](#a-duplicate-plugin-id-throws-before-register-runs) |
| [`HasPlugins`](../../../packages/panels/src/Panel/Concerns/HasPlugins.php): `getPlugins()` / `getPlugin()` / `hasPlugin()` | [`Panel/Concerns/HasPlugins.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasPlugins.php) | done | — | [semantics](#a-plugin-that-needs-another-checks-hasplugin-in-boot) |
| The boot order: each plugin's `boot()`, then the panel's `bootUsing()` callbacks, once per request | [`Panel::boot()`](../../../vendor/filament/filament/src/Panel.php) | done | — | [semantics](#plugins-boot-before-the-panels-callbacks-once-per-request) |
| `register()`'s timing: inside `plugin()`, while the provider builds the panel | [`HasPlugins::plugin()`](../../../vendor/filament/filament/src/Panel/Concerns/HasPlugins.php) | done | — | [semantics](#register-runs-while-the-provider-builds-the-panel) · [semantics](#the-panels-refuse-to-be-read-while-they-are-built) |
| Packaging a plugin as a Symfony bundle | Filament's plugin packages, a `PackageServiceProvider` | done | — | [semantics](#a-plugin-ships-as-a-symfony-bundle-flex-registers) · [semantics](#a-plugin-ported-from-filament-deletes-its-make-and-get) |
| A theme, shipped as a plugin | Filament's theme plugins | done | — | [semantics](#a-theme-is-a-plugin) · [assets.md](assets.md#a-plugins-tailwind-sources-compile-into-the-applications-custom-theme) · [assets.md](assets.md#an-application-loads-a-plugins-sheet-through-an-entry-of-its-own) |
| What a plugin can reach | — | done | — | [semantics](#what-a-plugin-can-reach) |
| The mistakes that fail silently | — | done | — | [semantics](#these-mistakes-fail-silently) |
| Testing a plugin | — | done | — | [semantics](#a-plugin-is-tested-through-a-fixture-page-and-the-applications-tester) |

## Semantics

### `make()` builds a new plugin per call through the container

`make()` returns `PluginResolver::resolve()->instantiate(static::class)`, the sanctioned static-instance exception `Component::newInstance()` also is, so a plugin takes its services through its own constructor.
Every plugin definition is non-shared: each call builds a new plugin with its constructor services, the services stay shared, and two panels that each call `make()` hold distinct instances, each configured by its own fluent calls.
An `#[AsDecorator(decorates: BlogPlugin::class)]` subclass is what `BlogPlugin::make()` returns, a new one per call, and `get()` and `getPlugin()` find it, because it is the object the panel holds.
After the kernel boots, a plugin class no service registers throws `The plugin class "<class>" is not a registered service, so make() cannot build it with its services.`, naming a `load()` glob in `config/services.php` and a `set()` in a bundle's `loadExtension()` as the fix.
Before the kernel boots, `make()` falls back to `new`, as `ComponentResolver` does for a test without a kernel, so a plugin with constructor services fails there with PHP's own `ArgumentCountError`.

### `get()` without a panel finds one only in a panel's own requests

`BlogPlugin::get($panel)` returns the plugin of the panel it is given, and `BlogPlugin::get()` the current panel's, read through `CurrentPanel` from the request.
Either form throws Filament's `Plugin [<class>] is not registered for panel [<id>].` when the panel holds no such plugin.
Without a panel, it resolves or throws by the shape of the request:

| Request | `get()` |
| --- | --- |
| a panel page's GET | resolves the panel |
| a live action or re-render of a page, whose `panelId` is on the wire | resolves the panel |
| each sub-request of a `_batch` action | resolves the panel |
| a relation manager's live request | resolves the panel |
| global search, whose `mount()` fills in the default panel | resolves the panel |
| an application's own live component rendered inside a panel page's GET, and that component's own live request, whose [attributes carry the panel](panel.md#an-applications-own-live-component-in-a-panel-page-carries-the-panel-through-its-live-requests) | resolves the panel |
| what that component's hydration builds on a live request (a filterable table's `table()`), which runs [before the panel is current](panel.md#an-applications-own-live-component-in-a-panel-page-carries-the-panel-through-its-live-requests) | throws |
| a console command | throws |
| the tester's mount, with or without `panelId`, since UX mounts outside any request | throws |
| a tester-mounted page or relation manager without `panelId`, save one the tester [places in another panel](routing.md#a-test-drives-a-panel-components-live-requests-under-the-page-it-belongs-to) | throws, and the panel never boots there either |

Outside a panel request it throws `<class>::get() found no current panel: it runs outside a panel request here (a console command, a live component of the application's own, a test's mount): pass the panel, <class>::get($panel).`
While the panels are being built, in a provider's `panel()` or a plugin's `register()`, it throws its own `<class>::get() was called without a panel while the panels are being built …` before it reads the current panel, so the message names its fix rather than the registry's.
So the no-argument form serves code that runs in a panel's own requests: templates, closures, and a page's or resource's actions.
`get($panel)` serves everything else: a console command, an application's own live component mounted outside a panel page, a test's mount, code working on another panel than the request's, and a page or resource, as `BlogPlugin::get($this->getPanel())` with [`Resource::getPanel()`](resource.md#getpanel-answers-the-current-panel-else-the-default-one) or `Page::getPanel()`, which outside a panel request answers the default panel, so such code working on another panel passes that panel instead.
Under the tester a page's `mount()` has no current panel, and neither has the `content()` it builds there, since [every page builds `content` when the tester mounts it](custom-pages.md#content-is-always-hydrated-though-schemas-does-not-list-it), so a page calls `get()` from a template or an action, or from a `content()` whose test pushes a request, and a test mounts a page with its `panelId` ([testing a plugin](#a-plugin-is-tested-through-a-fixture-page-and-the-applications-tester)).

### `register()` runs while the provider builds the panel

`plugin()` calls the plugin's `register($panel)` at once, inside the provider's `panel()`, so `register()` runs once per process when the registry builds the panels.
It may call any `Panel` setter: `resources()`, `pages()`, `renderHook()`, `colors()`, `font()`, `icons()`, `navigationItems()`, as the provider itself does.
It reads no panel through the registry, neither `get()` without a panel, nor `Resource::getPanel()`, `Page::getPanel()` or `getUrl()` without a panel, since [the panels refuse to be read while they are built](#the-panels-refuse-to-be-read-while-they-are-built).
A plugin's fluent setters configure it in the provider, before `plugin()` hands it over, and it keeps no per-request state in its properties: the panel and its plugins live for the process in a worker.

### The panels refuse to be read while they are built

While the registry runs the providers, `PanelRegistry::all()`, and through it `get()`, `getDefault()` and every reader of a panel (`CurrentPanel::get()`, `Page::getPanel()`, `Resource::getPanel()`, `Resource::getUrl()` without a panel), throws a `LogicException` naming the provider whose `panel()` runs, or `a panel provider` for a read from a provider's constructor, which runs before its `panel()`, and saying to use the `Panel` that `panel()` or `register()` receives.
Without the guard, such a read builds every panel again from inside the build, recursing until PHP segfaults (with pcov loaded) or exhausts its memory, uncatchable either way, on a warm and a cold route cache alike; on a cold cache the first read comes from the route loader, so `cache:warmup` and a deploy break.
The guard turns that into one exception at the first re-entry, wrapped in the route loader's `LoaderLoadException` when the route cache is cold.
Nothing reads the panels from inside a provider legitimately, because a provider's `panel()` and a plugin's `register()` receive the `Panel` they build.
`CurrentPanelOverrides` keeps its own `isBuilding()` check, so the app-wide colors, icons and hooks answer while a panel builds, instead of reaching the guard.

### Plugins boot before the panel's callbacks, once per request

`Panel::boot()` calls each plugin's `boot($panel)` in `getPlugins()` order, then the panel's `bootUsing()` callbacks, as Filament's `Panel::boot()` orders them.
[`CurrentPanel::boot()`](panel.md#the-current-panel-boots-once-per-request-before-the-page-is-built) runs it once per main request, on a GET and on each live request alike, inside the component manager's request layer, so a `configureUsing()` a plugin makes there applies to that panel's request alone and is gone when a worker's next main request starts, whichever panel that request serves.
A plugin's `boot()` configures components through `configureUsing()` and reads its panel and its own configuration.
It writes no static and calls no `Panel` setter, because the panel is built once per process and its list setters append, so a setter called there grows on every request of a worker; nothing enforces this, as nothing enforces it for a `bootUsing()` callback.

### A plugin that needs another checks `hasPlugin()` in `boot()`

A plugin never registers a plugin it depends on, because [a duplicate id throws](#a-duplicate-plugin-id-throws-before-register-runs) and the application could not configure the dependency itself then.
It checks in `boot()`, when every plugin of the panel is registered:

```php
public function boot(Panel $panel): void
{
    $panel->hasPlugin('comments') || throw new LogicException('BlogPlugin needs CommentsPlugin on this panel: ->plugin(CommentsPlugin::make()).');
}
```

`getPlugin()` throws Filament's `Plugin [<id>] is not registered for panel [<panel id>].` for an id the panel does not hold.

### The plugin pass mirrors support's component pass without sharing it

Support's `build()` has no counterpart for plugins: `SylamentPanelsBundle::build()` autoconfigures every `Contracts\Plugin` with the `sylament.panels.plugin` tag (`PLUGIN_TAG`), and `PluginResolverPass` does for plugins what [`ComponentResolverPass`](../support/component.md#newinstance-routes-every-make-through-a-locator) does for components.
It tags and autowires every other plugin definition, so a hand-written `->set(BlogPlugin::class)` works, skipping abstract and excluded ones; it makes every tagged one non-shared and collects it into the class-keyed locator the `@internal` `PluginResolver` holds, a decorator under its own class while the decorated class keeps its key, so the decorated service resolves to the decorator.
It refuses, naming `#[AsDecorator]` as the fix, a plugin id redefined with another class, an alias of a plugin id onto another class, and a decorator whose class does not extend the plugin it decorates, because `make(): static` would hand back an object that is no `static` and `get()` could never find it.
An alias of a plugin class onto a service of that same class still reaches the plugin, but a decorator written as `#[AsDecorator(decorates: BlogPlugin::class)]` then decorates the alias, which escapes the check that it extends the plugin, so the pass refuses that alias too and names the class id to register the plugin under.
The two passes share no helper: support's is `final`, `@internal` and typed to `Component`, and a shared helper would make support serve one consumer in panels.
The resolver holds only the plugin locator, `CurrentPanel` and `PanelRegistry`, so it can never become a locator of arbitrary services.
Support's `StaticInstancePass` tags `sylament_panels.plugin_resolver` and support's boot sets its instance, with no wiring in support.

### A plugin ships as a Symfony bundle Flex registers

A plugin that ships templates, translations, assets or services is a Symfony bundle, and Flex registers it on `composer require`:
- `composer.json` declares `"type": "symfony-bundle"` and `"keywords": ["symfony-ux"]`, the keyword that makes Flex add its Stimulus controllers to the application's `assets/controllers.json`;
- the bundle class extends Symfony's `AbstractBundle` directly, never `Sylament\Support\SylamentBundle`, because Flex 2.11 registers only a class whose file names `AbstractBundle` or `Bundle`, while 2.12 registers any class of a `symfony-bundle` package, so only the direct parent is registered on both ([bundles.md](../../internals/bundles.md#why-does-an-application-register-the-bundles-by-hand));
- `prependExtension()` prepends `framework.asset_mapper.paths` with `<path>/assets/dist` as `@vendor/name`, Symfony's convention of the Composer name;
- `loadExtension()` loads the plugin class, its pages and resources, its components and its Twig components with `autowire()->autoconfigure()`, because the panels' passes see a page or resource only as a tagged service, and registers the plugin under its class id, which a `load()` glob gives it, with no alias, because `PluginResolverPass` refuses an alias of a plugin class;
- templates sit under `templates/`, in the `@VendorName` namespace TwigBundle derives from the bundle's name, and a class-backed Twig component names its `name:` and `template:` explicitly;
- catalogues are `translations/<domain>+intl-icu.<locale>.yaml` in a domain of the plugin's own, never a `sylament-*` one, with `symfony/translation`, `symfony/translation-contracts`, `symfony/yaml` and `ext-intl` in its requirements;
- `assets/package.json` declares each controller under `symfony.controllers.<name>` with `main`, `fetch` and `enabled`, which Flex copies into `controllers.json`, and a template writes the identifier `vendor--name--<name>`;
- a controller imports Sylament's shared utilities and the Contract events' detail types from the bare `@sylament/support` ([javascript-module.md](../support/javascript-module.md#exports)), never from another package's `dist/` path, and declares under `symfony.importmap` only the libraries it imports itself, because support's own declaration writes the `@sylament/support` entry.

A field plugin's tests boot a kernel of FrameworkBundle, TwigBundle, TwigComponentBundle, StimulusBundle, LiveComponentBundle and Sylament's support, schemas, actions and forms bundles, configured with `framework.secret`, `framework.test`, a Twig path, `twig_component`'s `anonymous_template_directory` and `defaults`, and the live route import; it needs no Doctrine.
A page plugin's tests boot FrameworkBundle, TwigBundle, TwigComponentBundle, UXIconsBundle, StimulusBundle, LiveComponentBundle and Sylament's support, schemas, actions, notifications and panels bundles, configured with `framework.secret`, `framework.test`, a mock session, an `asset_mapper` path, `twig_component`'s `anonymous_template_directory` and `defaults`, the live route import and the panel route loader (`sylament_panels.route_loader`, type `service`).
That kernel needs an `importmap.php` `sylament` entrypoint over an `assets/sylament.js`, which may be empty, or `->importmap([])` on the test panel, and the local icons the shell draws, or iconify.
A plugin's resource adds SylamentTablesBundle, DoctrineBundle, `doctrine.dbal.url`, `doctrine.orm` with an attribute mapping and `use_schema_editor_api: true`, and the table's chevron icons; without DoctrineBundle its resource classes stay out of service loading, or the container fails to compile.
An in-memory SQLite database loses its schema when the client reboots the kernel, so such a test hands the tester a `disableReboot()` client.

### A plugin ported from Filament deletes its `make()` and `get()`

Filament's plugin docs have every plugin write `make()` as `return app(static::class);` and `get()` as `return filament(app(static::class)->getId());`.
The base class provides both, so a ported plugin deletes them; a leftover `get(): static` with no parameter does not match the base's `get(?Panel $panel = null)` and fails at load.
A ported plugin also changes `implements Plugin` to `extends Plugin` ([the divergence](#a-plugin-extends-plugin-where-a-filament-plugin-implements-the-interface)).

### What a plugin can reach

| A plugin can | Where |
| --- | --- |
| call every `Panel` setter in `register()` | [panel.md](panel.md) |
| add routes to one panel through `Panel::routes()` in `register()`, which its domains bind | [routing.md](routing.md#a-routes-closure-builds-on-symfonys-routingconfigurator-and-mounts-before-the-pages) |
| configure components per request through `configureUsing()` in `boot()` | [component-manager.md](../support/component-manager.md#a-per-request-layer-replaces-the-scoped-clone) |
| replace a component through `#[AsDecorator]` | [component.md](../support/component.md#asdecorator-replaces-a-component-everywhere) |
| add render hooks through a `RenderHookProvider`, or one panel's through `Panel::renderHook()` in `register()` | [view-manager.md](../support/view-manager.md#app-wide-hooks-come-from-provider-services-not-the-facade) |
| set app-wide defaults through a `ConfiguresDefaults` service | [contracts.md](../support/contracts.md#app-wide-defaults-run-from-a-configuresdefaults-service-not-a-service-provider) |
| ship its own components, templates, translations, Stimulus controllers and prepended configuration | [the packaging recipe](#a-plugin-ships-as-a-symfony-bundle-flex-registers) |
| add its stylesheets to one panel through `Panel::assets()` in `register()`, after Sylament's sheet or the theme | [panel.md](panel.md#a-panels-sheets-are-a-panel-value-the-document-reads-at-render) |
| add a stylesheet to every page, application pages included, through `sylament.stylesheets`, which its bundle prepends | [assets.md](../support/assets.md#app-wide-sheets-merge-in-reverse-bundle-order-and-the-application-replaces-a-plugins-sheet-in-place-and-appends-its-own) |
| restyle a panel as a theme: its sheet, palettes, fonts and template swaps | [the theme entry](#a-theme-is-a-plugin) |
| build on Sylament's browser behavior: the `@sylament/support` exports, the events a controller's Contract lists and the lifecycle events of the controllers that wrap a library | [javascript-module.md](../support/javascript-module.md#application-code-extends-a-wrapped-library-through-a-document-listener-in-its-entry) |

It cannot, by design, register a macro ([component.md](../support/component.md#macroable-is-not-ported)), reach a service through a facade, keep per-request state in its properties, call a `Panel` setter in `boot()`, add a hook except through a provider or `Panel::renderHook()`, have an unregistered class built by `make()`, or replace templates wholesale.
It cannot yet reach what Sylament has not ported: widgets, the rest of authentication (registration, password reset, profile editing and email verification), per-panel middleware, tenancy and database notifications.

### These mistakes fail silently

Each passes every check the application runs at boot and shows only as the symptom named; [`sylament:check`](../support/check-command.md) reports the first four, and nothing reports the rest.
- A catalogue named without `+intl-icu` prints the raw ICU pattern, braces and all.
- A Stimulus controller missing from `controllers.json` is absent from the compiled controller map, while the page still renders its `data-controller`.
- A package without the `symfony-ux` keyword is still registered by Flex, which then syncs none of its controllers.
- A bundle extending `SylamentBundle` is registered by Flex 2.12 and never by Flex 2.11, so it is missing from `config/bundles.php` in an application on 2.11 ([bundles.md](../../internals/bundles.md#why-does-an-application-register-the-bundles-by-hand)).
- A forgotten override of the application tester's class (`getTestableClass()`) passes the application's PHPStan and fails on the first plugin helper the test calls ([testable.md](../actions/testable.md#an-application-names-its-own-tester-class-through-gettestableclass)).
- A plugin's testing helper that shares a name and a compatible signature with a helper the application's tester inherits replaces that helper for every test, and so does a plugin helper whose name a later Sylament helper takes, so a plugin prefixes its helpers with its own name ([actions/testable.md](../actions/testable.md#an-application-names-its-own-tester-class-through-gettestableclass)).
- A bundle that feeds the `sylament` configuration through the non-prepending `extension()` call puts its entries after the application's, where they beat the application's own override, so a plugin bundle prepends with `prependExtensionConfig()`.
- A plugin's Tailwind sources imported before support's source entry in the application's theme lose every override of equal specificity, a missing `@source` leaves its templates' utilities out, a plugin's own `@import "tailwindcss"` brings Tailwind's global preflight and unprefixed `:root` variables, and a plain `@theme` leaks its variables onto `:root` ([assets.md](assets.md#a-plugins-tailwind-sources-compile-into-the-applications-custom-theme)).

### A theme is a plugin

A theme restyles a panel as a plugin does, with nothing a plugin lacks, and the application registers it with `->plugin(StudioTheme::make())`.
Its sheet is plain CSS against the `--sy-` tokens and `sy-` hooks, in `@layer components`, which its `register()` adds with `$panel->assets([Css::make('theme', '@acme/theme/theme.css')], 'acme/theme')`, or which its bundle prepends under `sylament.stylesheets` when the theme also styles the application's own pages.
Its palettes and fonts go through `colors()` and `font()` in `register()`, because a palette written in CSS moves the color but not the shade a contrast policy picks ([assets.md](assets.md#a-runtime-theme-is-plain-layered-css-a-panels-entry-loads)).
Its template swaps go through one `X::configureUsing(fn (X $x) => $x->template('@AcmeTheme/…'))` per class it restyles, in `boot()`, so they apply to that panel's requests alone, match an application's subclass of `X` and run after `X`'s own `setUp()`.
A single `ViewComponent::configureUsing()` map is the compact form only for a theme that knows it restyles no subclassed component, because it loses to a subclass's `setUp()` and misses a subclass unless it tests `instanceof`.
The application's own `->template()` on a component still wins, because `make()` runs `configureUsing()` before the application's chained calls.
One swap of a component with several templates replaces every mode: Repeater's simple and table modes, ToggleButtons' grouped mode, and every `Action` without an explicit `link()` or `button()`.
A theme never swaps `View`, `ViewField` or `ViewColumn`, whose template is what the application passed to `make()`, and `template(null)` changes nothing.
The `<twig:>` components, the Document, the page partials and the layouts render no swappable template: they stay the application's overrides under `templates/bundles/`, and a panel's layout stays `Page::$layout`.
Several themes stack in `plugins()` order: the later sheet wins a tie and the last `colors()` wins, as in Filament.
A theme compiled with Tailwind, or loaded through an entry of the application's own, takes one of the two routes in [assets.md](assets.md#a-plugins-tailwind-sources-compile-into-the-applications-custom-theme); `Panel::theme()` stays the application's, for a compiled sheet that replaces Sylament's.
A precompiled full replacement sheet shipped as the theme is discouraged: a theme overrides tokens and hooks, or compiles from Sylament's source entry.

### A plugin is tested through a fixture page and the application's tester

A plugin ships its testing helpers as `Tests*` traits, which the application composes into its own tester class; how the application names that class to `createLiveComponent()` is the tester seam, `getTestableClass()`, whose two lines and one method are the [semantics](../actions/testable.md#an-application-names-its-own-tester-class-through-gettestableclass) entry of actions' testable.md, and the plugin's README names the trait to add and prefixes its helpers' names with its own.
A field plugin tests its field through a fixture page and `createLiveComponent()`, as a Filament plugin author tests through a Livewire component of their own.
A test whose case depends on the panel booting (a plugin's `boot()`, a `bootUsing()` callback, or `get()` from a template or an action) passes `panelId` in the tester's data, on the default panel too: a tester-mounted page or relation manager without it names no panel on its live requests, so nothing boots there, while `getPanel()` still answers the default panel.
One whose page the default panel does not route is mounted with the `panelId` of the one panel that does, which the tester names in its place ([routing.md](routing.md#a-test-drives-a-panel-components-live-requests-under-the-page-it-belongs-to)).
`get()` throws in a tested `mount()` either way, because the tester mounts outside any request.
A page whose `content()` calls `get()` throws there too, since the tester builds `content` at that mount, so its test also pushes a `Request` carrying `_sylament_panel` onto `request_stack` before `createLiveComponent()`, beside `panelId`.

## Divergences

### A plugin extends `Plugin` where a Filament plugin implements the interface

A Filament plugin implements `Filament\Contracts\Plugin` and writes its own `make()` as `app(static::class)`, a container reach no Sylament class makes.
Sylament's plugin extends the abstract `Plugin`, which provides `make()` and `get()` through the resolver and an empty `boot()`, and implements the interface for whatever reads a plugin through its contract.
`Plugin` declares no constructor, so a plugin takes its services through its own, and `Contracts\Plugin` never gains a method, since an application may implement it by hand ([stability.md](../../internals/stability.md#php)).

### `make()` and `get()` go through a resolver, not the container global

Filament's `make()` and `get()` reach `app()` and the `filament()` helper, a global container and a global manager.
Sylament's reach an `@internal` static instance, `PluginResolver`, holding the plugin locator, `CurrentPanel` and `PanelRegistry`: the one sanctioned static reach, as `ComponentResolver` is for components, and no locator of any other class.

### `get()` looks up by class and never falls back to the default panel

Filament's `get()` builds an instance to learn the plugin's id and asks the current panel, else the default panel (`getCurrentOrDefaultPanel()`), for that id.
Sylament's returns the first plugin of the panel that is `instanceof static`, so no instance is built to learn an id, a decorator that extends the plugin is found even if it changes the id, and the result is typed `static`; the "not registered" message names the class where Filament's names the id.
Without a panel and outside a panel request it throws, never answering the default panel, because code working on another panel than the request's would silently get the wrong plugin; the explicit `get($panel)` form, a Sylament addition, serves such code.

### A duplicate plugin id throws before `register()` runs

Filament's `plugin()` replaces a plugin of the same id silently, after the second plugin's `register()` ran, so both `register()` calls' effects stay on the panel, two render hooks among them, while `getPlugins()` shows only the second plugin.
Sylament's throws `A plugin with the id "<id>" is already registered for panel "<panel id>" (<the held class>); register each plugin once.` before the second `register()` runs, so the panel keeps exactly what the first plugin registered.
