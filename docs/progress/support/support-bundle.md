---
description: The `SylamentSupportBundle` service wiring, config, static-instance boot, defaults run and asset registration, and the package's stylesheet entry and core controller.
ports:
  - vendor/filament/support/src/SupportServiceProvider.php
  - vendor/filament/support/resources/lang/en/
  - vendor/filament/support/resources/css/index.css
  - vendor/filament/support/resources/css/base.css
  - vendor/filament/filament/resources/css/theme.css
  - vendor/filament/support/resources/js/index.js
owns:
  - packages/support/assets/src/controllers/core_controller.ts
  - packages/support/assets/src/styles/base.css
  - packages/support/assets/src/styles/components.css
  - packages/support/assets/src/styles/core.css
  - packages/support/assets/src/styles/fonts.css
  - packages/support/assets/src/styles/index.css
  - packages/support/assets/src/styles/preflight.generated.css
  - packages/support/assets/src/styles/tailwind-bridge.css
  - packages/support/src/DependencyInjection/
  - packages/support/src/SylamentBundle.php
  - packages/support/src/SylamentSupportBundle.php
---
# Support bundle (support)

`Sylament\Support\SylamentSupportBundle`, extending the shared `Sylament\Support\SylamentBundle`, is the Symfony `AbstractBundle` that ports Filament's `SupportServiceProvider`.
It wires the package's services through the PHP DI configurator, registers the Twig extensions, boots the static-instance registry, and prepends the bundle's built assets into AssetMapper.
Filament's provider is a Spatie `PackageServiceProvider` whose register and boot surface is mostly Laravel, Livewire and Blade bootstrapping; only the parts with a Symfony analog are ported.
The file also tracks the package's asset entry points: the stylesheet every package's rules compile into, the Inter faces beside it, and the eager `core` controller.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [Service wiring: `loadExtension()`](../../../packages/support/src/SylamentSupportBundle.php) | [`packageRegistered()`](../../../vendor/filament/support/src/SupportServiceProvider.php) | done | — | [semantics](#the-colour-policies-are-registered-public) |
| [Semantic config: `configure()`](../../../packages/support/src/SylamentSupportBundle.php) | `config/filament.php` for `default_filesystem_disk` and `temporary_file_url_expiry_minutes` | done | — | [diverges](icon-manager.md#alias-overrides-are-declarable-from-bundle-configuration) · [filesystem-registry.md](filesystem-registry.md) |
| [Static-instance boot](../../../packages/support/src/SylamentSupportBundle.php) | [`packageRegistered()`](../../../vendor/filament/support/src/SupportServiceProvider.php) (`scoped`/`singleton` + `app->booted`) | done | — | [diverges](#static-instance-boot-replaces-laravels-container-scoping) |
| [`SylamentBundle::hasKernelBundle()`, the guard a bundle registers an optional bundle's classes behind](../../../packages/support/src/SylamentBundle.php) | — (no Filament source) | done | — | [semantics](#a-class-that-extends-an-optional-bundles-class-is-registered-only-when-the-kernel-runs-that-bundle) |
| [Defaults run: every `CONFIGURES_DEFAULTS_TAG` service's `configureDefaults()`, after the static-instance boot](../../../packages/support/src/DependencyInjection/DefaultsConfiguratorRegistry.php) | — (no Filament source) | done | — | [diverges](contracts.md#app-wide-defaults-run-from-a-configuresdefaults-service-not-a-service-provider) |
| [Render-hook providers: every `RenderHookProvider` autoconfigured with `RENDER_HOOK_PROVIDER_TAG` and handed to `ViewManager`](../../../packages/support/src/SylamentSupportBundle.php) | [`FilamentView::registerRenderHook()`](../../../vendor/filament/support/src/Facades/FilamentView.php) | done | — | [view-manager.md](view-manager.md#app-wide-hooks-come-from-provider-services-not-the-facade) |
| [`ComponentResolverPass`, tagging every component definition by its class under `COMPONENT_TAG` and refusing every replacement but a decorator](../../../packages/support/src/DependencyInjection/Compiler/ComponentResolverPass.php) | — (no Filament source) | done | — | [component.md](component.md#asdecorator-replaces-a-component-everywhere) |
| [`PrivateServiceIdsPass`, handing the `Invoker` the ids of the private aliases and of the private services the compiled container builds](../../../packages/support/src/DependencyInjection/Compiler/PrivateServiceIdsPass.php) | — (no Filament source) | done | — | [component.md](component.md#closure-resolution-lives-in-a-service) |
| [`TwigComponentDecoratorPass`, dropping the `twig.component` tag a decorator of a Twig component carries](../../../packages/support/src/DependencyInjection/Compiler/TwigComponentDecoratorPass.php) | — (no Filament source) | done | — | [component.md](component.md#asdecorator-replaces-a-component-everywhere) |
| [`RemoveTestOnlyServicesPass`, removing every `sylament.test_only` service unless `framework.test` is on](../../../packages/support/src/DependencyInjection/Compiler/RemoveTestOnlyServicesPass.php) | — (no Filament source) | done | — | [semantics](#a-test-only-service-is-removed-unless-frameworktest-is-on) |
| [Asset registration](../../../packages/support/src/SylamentSupportBundle.php) | [`FilamentAsset::register([Js::make('support', …)])`](../../../vendor/filament/support/src/SupportServiceProvider.php) | done | — | [semantics](#the-asset-prepend-is-unconditional-and-the-built-directory-imports-every-library-through-the-importmap) |
| [Stylesheet entry, precompiled and the source a custom theme compiles (`index.css`, `core.css`, `components.css`, `preflight.generated.css`)](../../../packages/support/assets/src/styles/index.css) | [`css/index.css`](../../../vendor/filament/support/resources/css/index.css), Filament's [`theme.css`](../../../vendor/filament/filament/resources/css/theme.css) | done | — | [semantics](#the-stylesheet-reads-tailwinds-scales-through-sylaments-tokens) · [semantics](#the-source-entry-is-the-precompiled-sheets-entry-and-compiles-from-a-panels-install) · [semantics](#the-generated-sheets-are-committed-so-the-scoped-preflight-is-frozen-at-sylaments-tailwind) · [color-manager.md](color-manager.md) |
| [The Inter faces (`fonts.css`)](../../../packages/support/assets/src/styles/fonts.css) | [`dist/fonts/inter/index.css`](../../../vendor/filament/filament/dist/fonts/inter/index.css) | done | — | [semantics](#inter-ships-in-the-seven-subsets-filament-ships) |
| [Token bridge for an application's own Tailwind (`tailwind-bridge.css`)](../../../packages/support/assets/src/styles/tailwind-bridge.css) | — (no Filament source) | done | — | [semantics](#the-token-bridge-maps-colours-and-the-dark-variant-only) |
| [Base layer (`base.css`)](../../../packages/support/assets/src/styles/base.css) | [`css/base.css`](../../../vendor/filament/support/resources/css/base.css) | done | — | [diverges](#the-base-layer-is-scoped-to-sy-and-adds-the-cloak-and-colour-scheme-rules) |
| [Eager `core` controller, autoimporting no stylesheet](../../../packages/support/assets/src/controllers/core_controller.ts) | — | done | — | [semantics](#the-eager-core-controller-loads-the-package-and-no-stylesheet) |
| [Translations (`hasTranslations`)](../../../packages/support/translations) | [`configurePackage()`](../../../vendor/filament/support/src/SupportServiceProvider.php), [`resources/lang/en/`](../../../vendor/filament/support/resources/lang/en) | done | — | [semantics](#the-catalogue-holds-the-keys-supports-code-reads) |
| Livewire request / component wiring | [`packageRegistered()`/`packageBooted()`](../../../vendor/filament/support/src/SupportServiceProvider.php) | blocked | live-component-state work | [detail](#livewire-request-and-component-wiring-is-not-ported) |
| Blade directives & string macros | [`packageBooted()`](../../../vendor/filament/support/src/SupportServiceProvider.php) | skipped | — | [diverges](#blade-directives-and-string-macros-are-not-ported) |
| PackageServiceProvider bootstrapping: config and views publishing, commands, `AboutCommand`, `optimizes` | [`configurePackage()`/`packageBooted()`](../../../vendor/filament/support/src/SupportServiceProvider.php) | skipped | — | [diverges](#packageserviceprovider-bootstrapping-is-replaced-by-abstractbundle-mechanics) |
| [The Alpine entry point's registrations, each a Stimulus controller of its own](../../../packages/support/assets/src/controllers) | [`resources/js/index.js`](../../../vendor/filament/support/resources/js/index.js) | in progress | — | [detail](#the-alpine-entry-points-registrations-without-a-stimulus-counterpart) · [diverges](../schemas/schemas-bundle.md#the-controllers-are-the-alpine-data-objects-rewritten-as-stimulus) |

## Details

### Livewire request and component wiring is not ported

The provider's `DataStore` override, `PartialsComponentHook` and the `originalRequest` scoped binding are Livewire-runtime plumbing: request-scoped state and per-request component hooks.
Its `ScopedComponentManager` clone is replaced by the component manager's [request layer](component-manager.md#a-per-request-layer-replaces-the-scoped-clone).
There is no Livewire here (the idiom translation is UX LiveComponent), and Filament's seams are not ported verbatim; but the equivalent live-component request wiring is wanted, so the row is blocked on the live-component-state work, where Sylament grows its own data store, component hooks and per-request scope.
Livewire → UX LiveComponent is a systematic [translation](../translations.md#idiom).

### The Alpine entry point's registrations without a Stimulus counterpart

Filament's `resources/js/index.js` registers four Alpine plugins, seven `Alpine.data()` components, two side-effect scripts and two window globals; the port rewrites each one it has a use for as a Stimulus controller and leaves the rest.

Ported, each as a controller of its own:
- `filamentDropdown` is [`sylament--support--dropdown`](dropdown.md) and `filamentModal` is [`sylament--support--modal`](modal.md).
- `filamentCopyable` is [`sylament--support--clipboard`](copyable.md).
- The Sortable plugin is [`sylament--support--sortable`](sortable.md).

Not ported, each with its own Unported row in [the package README](README.md#unported):
- `filamentModalTrigger` (`modal-trigger.js`), `filamentFormButton` (`form-button.js`), `filamentOneTimeCodeInput` (`one-time-code.js`) and `filamentLazyLoadedState` (`lazy-loaded-state.js`).
- The tooltip plugin and its `tooltip.js`, `disabled-button.js` and `partials.js`.
- `window.pluralize` (`utilities/pluralize.js`).

Not ported and with no row of their own: the Floating UI plugin, which the dropdown controller replaces by importing `@floating-ui/dom` itself, the Alpine-only lazy-asset-loading and `async-alpine` loader plugins, which a Stimulus controller has no use for, and `window.jsMd5`, whose vendor reader is panels' `unsaved-changes-alert.js`, covered in [its own file](../panels/unsaved-changes-alert.md).

## Semantics

### The asset prepend is unconditional, and the built directory imports every library through the importmap

[`SylamentBundle::prependAssetMapper()`](../../../packages/support/src/SylamentBundle.php), which `prependExtension()` calls here and in every bundle with an `assets/` workspace, registers `packages/support/assets/dist` into `framework.asset_mapper.paths` under the alias `@sylament/support`.
It is the Symfony analog of Filament registering `Js::make('support', …)` with `FilamentAsset`.
`symfony/asset-mapper` and `symfony/asset` are requires of support, because `sylament_styles()` resolves its stylesheets through them ([color-manager.md](color-manager.md#sylament_styles-links-every-stylesheet-in-a-fixed-order)), so the prepend asks nothing first; Encore is unsupported ([assets.md](../../internals/assets.md#is-webpack-encore-supported)), so no install runs without AssetMapper.
The prepend lives on [`SylamentBundle`](../../../packages/support/src/SylamentBundle.php), so it is one behaviour for every bundle that prepends, and its pin is one case derived over every `SylamentBundle` the kernel registers.
The prepend is checked where StimulusBundle's controllers-map generator checks it, by asking `AssetMapperInterface` for a built controller by source path and requiring the `@sylament/support` logical path back, so a prepend that is present but misaliased fails where an assertion on the compiled `framework.asset_mapper.paths` array would pass.

What lands in that directory is [`assets/scripts/build-js.mjs`](../../../packages/support/assets/scripts/build-js.mjs)'s business: every `src/**/*.ts` builds per file, its import specifiers shipped verbatim for the consuming app's importmap to resolve, and nothing is bundled.
So the prepended directory needs importmap entries beyond Stimulus: `@symfony/ux-live-component` (UX's own), `@sylament/support` for [the shared module](javascript-module.md) every other package imports, and the `@floating-ui/dom` the `dropdown` controller and the `sortablejs` the `sortable` controller import, both declared under support's `symfony.importmap`, as is the module's own entry ([how a library reaches the application](../../internals/assets.md#how-does-a-library-reach-the-application)).

### A class that extends an optional bundle's class is registered only when the kernel runs that bundle

The makers extend MakerBundle's `AbstractMaker`, so a service definition naming one fatals when it is built without MakerBundle, and a bundle that is installed but not in `config/bundles.php` (Flex registers MakerBundle for `dev` only) has the class and no `maker.command` collector.
`SylamentBundle::hasKernelBundle($container, $bundleClass)` reads the `kernel.bundles` parameter, which maps a short name to a class, and answers whether the class is among its values: `ContainerBuilder::willBeAvailable()` answers false for a package an application requires for development, even in `dev`, and a short name such as `MakerBundle` would match another bundle that shares it.
A bundle's `loadExtension()` registers its makers inside that condition, each under a dotted id with its class, explicit arguments and the `maker.command` tag, since a service id that is a class name without a class fatals when the class is absent; where MakerBundle is not in the kernel no `make:` command exists and Symfony prints its own hint that the MakerBundle provides them.
The parameter is read without a fallback: a kernel always has it, and a bundle test that loads an extension into a bare `ContainerBuilder` sets it.
[Each package's makers](makers.md) are `@internal`, so the guard is too.

### The eager `core` controller loads the package and no stylesheet

[`core_controller.ts`](../../../packages/support/assets/src/controllers/core_controller.ts) is an empty controller, registered `eager` and `enabled` under `symfony.controllers.core` in [`package.json`](../../../packages/support/assets/package.json), which keeps `@sylament/support` in AssetMapper's eager import graph.
It autoimports no stylesheet: `sylament_styles()` links the sheet, because StimulusBundle compiles every enabled controller into the one `controllers.js` each entry imports, so an autoimported sheet would load on every page whatever the panel, could not be replaced by a panel's theme, and would sit wherever `importmap()` prints it, after the stylesheets the head links first.
StimulusBundle reads an `autoimport` only from the application's own `controllers.json`, never from a package's `package.json`, so a line there that autoimports support's sheet loads it a second time; with Flex, `composer update` drops it, and without Flex it stays until the application deletes it.

### The stylesheet reads Tailwind's scales through Sylament's tokens

[`core.css`](../../../packages/support/assets/src/styles/core.css) imports Tailwind's theme with `theme(inline)`, so every Tailwind value compiles to a literal and the sheet declares none of Tailwind's own variables on `:root`.
An application's own Tailwind therefore never rescales Sylament's components, and Sylament never rescales the application's utilities, in either load order.
Its `@theme inline` block maps spacing, the `sm` to `xl` radii, the `xs` to `3xl` type steps with their line heights, and the sans, mono and serif families onto `--sy-` tokens, whose defaults are Tailwind's own values on `:root` in `@layer theme`, so `p-2` compiles to `calc(var(--sy-spacing) * 2)` and one `:root { --sy-spacing: … }` retunes every component with no build.
The font tokens drop Filament's `-family` segment: Filament's `--font-family`, `--font-family-mono` and `--font-family-serif` are `--sy-font`, `--sy-font-mono` and `--sy-font-serif`, the last two being Tailwind's `--font-mono` and `--font-serif` theme names behind the prefix and `--sy-font` the panel's face.
`font-sans` reads the private `--_sy-font-sans`, which holds Tailwind's sans stack and becomes the panel font inside a panel's document, `.sy-pa-document` ([assets.md](../panels/assets.md#the-panels-font-is-inter-and-it-is-scoped-to-the-panels-document)).
Which tokens are promised, and which variables are knobs, is in [stability.md](../../internals/stability.md#tokens-and-knobs).
`core.css` holds the layer statement, both Tailwind imports, the scoped preflight, the base and utility layers, the components, the dark variant, the bridge and the `:root` tokens; [`index.css`](../../../packages/support/assets/src/styles/index.css) imports it and every package's aggregator, and is both what the precompiled `dist/styles/index.css` is built from and the source entry a custom theme compiles ([semantics](#the-source-entry-is-the-precompiled-sheets-entry-and-compiles-from-a-panels-install)).

### The source entry is the precompiled sheet's entry, and compiles from a panels install

[`index.css`](../../../packages/support/assets/src/styles/index.css) is also the stylesheet entry an application's own Tailwind compiles into a custom theme, as Filament's `theme.css` is the file `make:filament-theme` imports, so one list of package stylesheets feeds both the precompiled sheet and every theme.
It imports every package's aggregator, so it compiles whenever `sylament/panels` is installed: panels requires every Sylament package, infolists and widgets included although its own `src/` imports neither, as Filament's `filament/filament` requires `filament/infolists` and `filament/widgets`.
It imports neither Tailwind's preflight nor the Inter faces: support's scoped preflight comes with `core.css`, and the faces load from their own sheet.
Its path is a promised entry ([stability.md](../../internals/stability.md#stylesheet-entries)), so each package's `.gitattributes` ships `assets/src/styles/` while the TypeScript sources stay export-ignored.
How a theme file imports it, and how a panel links the compiled sheet, is in [assets.md](../panels/assets.md#a-custom-theme-is-its-own-compiled-sheet-that-replaces-sylaments).

### The generated sheets are committed, so the scoped preflight is frozen at Sylament's Tailwind

`preflight.generated.css` here, and forms' `filepond.generated.css` and `cropper.generated.css`, are committed although `build:css` regenerates them, because an application compiling the source entry has no `node_modules` to regenerate them from.
CI's `assets` job rebuilds them with `dist/` and fails on any difference, so they cannot drift from the installed packages.
The consequence is that a custom theme gets the preflight of the Tailwind version Sylament builds with, whatever version compiles the theme.

### Inter ships in the seven subsets Filament ships

[`fonts.css`](../../../packages/support/assets/src/styles/fonts.css) declares Inter Variable's latin, latin-ext, cyrillic, cyrillic-ext, greek, greek-ext and vietnamese faces, copied from the installed `@fontsource-variable/inter` with each `unicode-range`, so a page downloads only the files its text needs (č, ž and ľ are in latin-ext alone).
`copy-fonts.mjs` copies each subset's woff2 and the licence into `dist/styles/fonts/`.
`build:css` writes them alone to `dist/styles/fonts.css`, which `sylament_styles()` links beside the precompiled sheet or a compiled theme, so neither carries an `@font-face` and a theme never needs the font files the Tailwind CLI would leave unresolved.

### The token bridge maps colours and the dark variant only

[`tailwind-bridge.css`](../../../packages/support/assets/src/styles/tailwind-bridge.css) is a source file an application imports into its own Tailwind entry after `@import "tailwindcss"`.
Its `@custom-variant dark` makes the application's `dark:` utilities follow the `.dark` class Sylament's theme switching sets, and its `@theme inline` block points `--color-<palette>-<shade>` at `--sy-<palette>-<shade>` for the six shipped palettes, so the application's `bg-primary-600` paints Sylament's primary, a panel's own palette included.
Spacing, radius and type stay the application's own, because a bridge that retuned the application's utilities would bring back the collision `theme(inline)` removes.

### The colour policies are registered public

`loadExtension()` registers the colour-policy globs under `Colors/Components/` public, because `ColorManager` resolves a policy from the container by class-string and a private service is not reachable through `Container::get()`.

### A test-only service is removed unless `framework.test` is on

A bundle registers a service only tests use in `loadExtension()` and tags it `sylament.test_only`, as actions' [`ExceptionRecorder`](../actions/testable.md#the-recorder-exists-only-when-frameworktest-is-on) and notifications' [`NotificationRecorder`](../notifications/tests-notifications.md#the-recorder-exists-only-when-frameworktest-is-on-and-answers-for-one-request) are, and support's `build()` adds `RemoveTestOnlyServicesPass`, which removes every tagged definition unless `test.service_container` is defined.
FrameworkBundle defines that service only under `framework.test`, and an extension's `load()` runs on a container of its own that never sees another extension's services, so test mode is read in a compiler pass.
The pass runs before optimisation, so a removed service is gone before the decorations are resolved and the listeners collected: `SessionNotifications` stays undecorated, and the exception recorder never listens.
Run after the decorations, the same removal would leave every consumer of `SessionNotifications` pointing at a service that no longer exists, and the container would not compile.
One pass serves every package, since each package that ships a test-only service requires support.
[`RemoveTestOnlyServicesPassTest`](../../../tests/Packages/Support/DependencyInjection/Compiler/RemoveTestOnlyServicesPassTest.php) compiles the suite's kernel in `test` and in `test_mode_off`, the environment that turns `framework.test` off and nothing else.

### The catalogue holds the keys support's code reads

[`sylament+intl-icu.en.yaml`](../../../packages/support/translations/sylament+intl-icu.en.yaml) is the `sylament` domain, Filament's `filament::` namespace, and carries Filament's `components/*` keys for the badge, breadcrumbs, copyable, modal, pagination, section and tabs texts support's templates and traits render.
It also carries the theme switcher's `layout.actions.theme_switcher.*` texts under Filament's key path, re-homed from `filament-panels::` ([theme-switcher.md](theme-switcher.md)).
Filament's `components/button` (`messages.uploading_file`), `components/input/one-time-code`, and `loading` keys ship nowhere, because no ported code renders them: the button's upload state, the one-time-code input and the loading indicator's text are unported.

## Divergences

### Static-instance boot replaces Laravel's container scoping

Filament registers its managers as Laravel `scoped()`/`singleton()` services and re-resolves the scoped `ComponentManager` on `app->booted` (and on Octane's `RequestReceived`).
Sylament has no request-scoped container, so the managers are plain services made statically reachable through the [static-instance pattern](../../../packages/support/src/DependencyInjection/StaticInstanceRegistry.php): `build()` adds `StaticInstancePass`, which tags every `StaticInstance` definition, and `boot()` calls `StaticInstanceRegistry::bootStaticInstances()`, which sets each tagged service as its class's static instance.
`shutdown()` unsets `ComponentManager`'s static instance, so the next boot sets a fresh one, except after a boot that warmed the container's cache, where it restores the manager to its pre-boot registrations ([semantics](component-manager.md#a-reboot-starts-from-an-empty-manager)).

`StaticInstancePass` decides by `is_a($class, StaticInstance::class, true)`, which autoloads the class, and it swallows the `Throwable` that raises.
A bundle may register a service whose class extends an optional dependency that is not installed (LiveComponent's `form.live_collection` extends Symfony Form's `AbstractType`, so autoloading it fatals when `symfony/form` is absent), and a class that cannot load is never a `StaticInstance`, so skipping it is safe and keeps the pass from breaking unrelated bundles.

The `ScopedComponentManager` clone and the `RequestReceived` re-resolution are dropped: the one manager carries a [request layer](component-manager.md#a-per-request-layer-replaces-the-scoped-clone) that `kernel.reset` clears instead.

### The base layer is scoped to `.sy` and adds the cloak and colour-scheme rules

Filament's `base.css` gives every enabled `button` and `[role='button']` a pointer cursor and applies the reduced-motion override to every element on the page.
Support's [`base.css`](../../../packages/support/assets/src/styles/base.css) scopes both to `.sy` and its descendants, because the toolkit renders inside a host application whose own elements are not its to restyle, as its generated preflight is scoped the same way.
It adds two rules Filament has no counterpart for: `:root.dark { color-scheme: dark }`, so the user agent paints form-control internals and scrollbars from the class the theme switcher toggles, and the `sy-cloak` hide-before-init rule.
`sy-cloak` replaces Alpine's `x-cloak`: it is `display: none` only under `@media (scripting: enabled)`, so cloaked content stays reachable with JavaScript off, where `x-cloak` would hide it for good, and the owning controller removes the class through [`uncloak()`](../../../packages/support/assets/src/utils/cloak.ts) once its initial state is applied, as the section controller does; forms' repeater and schemas' tabs controllers import it from [`@sylament/support`](javascript-module.md).

### Blade directives and string macros are not ported

`packageBooted()` registers Blade directives (`@capture`, `@endcapture`, `@captureSlots`, `@filamentScripts`, `@filamentStyles`, and the `@trim` precompiler) and `Str` / `Stringable` macros (`sanitizeHtml`, `sanitizeUrl`, `sanitizeCssColor`, `ucwords`).
There is no Blade, since templating is Twig, and macro-based extension is a rejected pattern here (see [Macroable is not ported](component.md#macroable-is-not-ported)).
The Blade directives have no Twig equivalent; the sanitizer logic, where wanted, lands as helpers or Twig filters rather than string macros.
The three `ComponentAttributeBag` macros from the same method are ported as Twig functions and are not part of this divergence: `sy_grid()` and `sy_grid_column()` on `GridExtension` and `sy_color_attributes()` on `ColorExtension` ([component-attribute-bag.md](component-attribute-bag.md#sy_grid-and-sy_grid_column-are-twig-functions-not-bag-methods)).
Of the four `Str` macros, `sanitizeCssColor` is a public method on the colour manager rather than a function in `helpers.php`, both of its callers being the manager's own emitters ([why](color-manager.md#the-css-colour-sanitizer-is-a-method-on-the-manager-and-drops-rather-than-nulls)), and `sanitizeUrl` is the pure [`sanitize_url()`](helpers.md) helper forms' `FileUpload` imports with `use function`, since it needs no service at all.
`sanitizeHtml` and `ucwords` are unported.

### PackageServiceProvider bootstrapping is replaced by AbstractBundle mechanics

Filament's provider extends Spatie's `PackageServiceProvider`: `configurePackage()` declares commands, a config file, translations and views, and `packageBooted()` publishes config, wires `AboutCommand` info and calls `optimizes()`.
None of these Laravel package-tooling affordances carries over, since Symfony handles the equivalents elsewhere: asset registration is the AssetMapper prepend above, configuration is Symfony bundle config, and console commands are auto-registered by tag when they exist.
The command classes are their own rows in the [package README](README.md#unported).
Translations need [no provider duty](../../internals/i18n.md#every-package-ships-its-catalogue-in-translations-which-loads-with-no-wiring), and an application overrides a key in its own `translations/` directory instead of publishing a copy.
