---
description: The sylament:check console command and the check classes it shares with sylament:install, which name each silent setup failure of an application with its repair and exit with a failure on an error.
ports: []
owns:
  - packages/panels/src/Checks/
  - packages/panels/src/Commands/CheckCommand.php
---
# The check command (panels)

[`Commands\CheckCommand`](../../../packages/panels/src/Commands/CheckCommand.php) is `bin/console sylament:check`, which runs every class of [`Checks\`](../../../packages/panels/src/Checks/) against the application as it stands, prints each finding with its repair, and exits with a failure when an error remains.
[`sylament:install`](install-command.md#the-command-checks-what-other-recipes-own-at-its-end-and-exits-with-a-failure-for-an-error) runs the same checks at its end on a fresh context.
Filament has no counterpart: a Laravel package registers its own routes, views and translations, so the setups these checks name cannot fail silently there.
The command and every class under `Checks\` are `@internal`, while the command's name and options are Stable by row C7 of [stability.md](../../internals/stability.md#configuration-and-routing), as `sylament:install`'s are.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| `sylament:check`: every finding with its repair, exit 1 on an error, "Sylament is set up" when nothing is found | no counterpart | done | — | [semantics](#the-command-exits-with-failure-only-when-an-error-remains) |
| The checks change nothing: no write, no download, no compiled asset | no counterpart | done | — | [semantics](#a-check-reads-and-reports-and-changes-nothing) |
| The severity of a finding | no counterpart | done | — | [semantics](#the-severity-says-who-can-fix-a-finding) |
| A source that cannot be read, reported once with the checks it skipped, and a check that throws | no counterpart | done | — | [semantics](#a-source-that-cannot-be-read-is-one-error-naming-the-checks-it-skipped) |
| The checks are tagged by the bundle's own definitions; an application's `Check` class is never run | no counterpart | done | — | [semantics](#only-the-bundles-own-definitions-tag-a-check) |
| `BundleRegistrationCheck`: a bundle installed and missing from `kernel.bundles` | no counterpart | done | — | [semantics](#an-unregistered-bundle-is-an-error-for-sylament-a-warning-for-a-plugin-and-a-note-for-a-placeholder) |
| `StimulusSetupCheck`: the bootstrap file and the `@symfony/stimulus-bundle` entry | no counterpart | done | — | [semantics](#the-stimulus-setup-is-the-precondition-install-runs-first) |
| `ImportmapEntrypointCheck`: each panel's entrypoints in `importmap.php` | no counterpart | done | — | [semantics](#a-panels-entrypoint-must-be-an-entrypoint-of-importmapphp-that-resolves-to-an-asset) |
| `LiveComponentRouteCheck`: the `ux_live_component` route | no counterpart | done | — | [semantics](#a-missing-live-component-route-is-an-error-because-every-panel-page-is-live) |
| `CatalogueFormatCheck`: an application catalogue overriding an ICU domain without `+intl-icu` | no counterpart | done | — | [semantics](#an-override-of-an-icu-domain-without-intl-icu-prints-its-placeholders-as-written) |
| `ControllerRegistrationCheck`: a controller a package declares and `controllers.json` lacks or sets to `enabled: false` | no counterpart | done | — | [semantics](#a-controller-a-package-declares-and-controllersjson-lacks-renders-without-behaviour) |
| `SymfonyUxKeywordCheck`: a package that declares controllers or entries without the `symfony-ux` keyword | no counterpart | done | — | [semantics](#flex-ignores-a-package-without-the-symfony-ux-keyword-and-deletes-the-controller-entries-added-by-hand) |
| `PackageImportCheck`: the `path:` entries a `sylament/*` package declares, `@sylament/support` among them | no counterpart | done | — | [semantics](#a-path-entry-a-sylament-package-declares-must-be-in-importmapphp-and-resolve) |
| `LiveComponentImportmapCheck`: the `path:` entries `symfony/ux-live-component` declares, `@symfony/ux-live-component` among them | no counterpart | done | — | [semantics](#the-entry-ux-livecomponent-declares-must-be-in-importmapphp-because-support-imports-it) |
| `MakerBundleCheck`: MakerBundle missing from a `dev` kernel | no counterpart | done | — | [semantics](#a-kernel-without-makerbundle-is-a-note-in-the-dev-environment-only) |
| `SpaTurboCheck`: a `spa()` panel without Turbo installed, registered and wired | no counterpart | done | — | [semantics](#a-spa-panel-needs-turbo-installed-registered-and-wired) |
| `DiscoveryRegistrationCheck`: a resource or page in a discovery directory that no service registers | no counterpart | done | — | [semantics](#a-class-in-a-discovery-directory-that-no-service-registers-is-left-out-of-the-panel) |
| `ThemeAssetCheck`: a panel theme no asset path holds, or one with no path | no counterpart | done | — | [semantics](#a-panels-theme-must-be-a-path-an-asset-path-holds) |
| `StylesheetAssetCheck`: a stylesheet a panel's `assets()` or `sylament.stylesheets` registers that no asset path holds | no counterpart | done | — | [semantics](#a-stylesheet-a-panel-registers-must-be-a-path-an-asset-path-holds) |
| `TranslatorCheck`: the translator is Symfony's `IdentityTranslator`, as `framework.translator: false` leaves it | no counterpart | done | — | [semantics](#an-identitytranslator-renders-every-sylament-text-as-its-key) |
| Mixed `@tiptap/*` versions in `importmap.php` | no counterpart | blocked | the rich editor's port | [detail](#mixed-tiptap-versions-are-not-checked-until-the-rich-editor-is-ported) |

## Details

### Mixed `@tiptap/*` versions are not checked until the rich editor is ported

No `@tiptap/*` entry exists in any package's `symfony.importmap` before the rich editor is ported, so a check comparing their versions would compare nothing, and TipTap's release lockstep is unverified.
The rich editor's port brings the check with the names it compares: the entries `isRemotePackage()` reports under `@tiptap/`, grouped by version, where any inequality is a warning that prints each version with its entries.

## Semantics

### The command exits with failure only when an error remains

`CheckCommand` runs the [`CheckRunner`](../../../packages/panels/src/Checks/CheckRunner.php), which prints each finding as an `error()`, `warning()` or `note()` block holding the message and the repair, errors first, then warnings, then notes, each group in the order the checks run.
It exits `Command::FAILURE` when any finding is an error and `Command::SUCCESS` otherwise, so a continuous integration job runs it and fails only on what breaks the application; warnings and notes print and exit 0.
When nothing at all is found it prints `Sylament is set up: no check found anything.`

### A check reads and reports and changes nothing

Every check reads files, container parameters and the installed packages, and no check writes a file, downloads a package, compiles an asset or calls the npm registry; a test checksums a scratch project, `vendor/` and `assets/` included, before and after a run that finds errors, warnings and notes, and finds every file, mode and modification time as it was.
A check tests that an import map entry's file exists through `AssetMapperRepository::find()` and `findLogicalPath()`, the lookups `ImportMapGenerator` makes, and never through `AssetMapper::getAsset()`, which compiles the asset and throws for the unrelated missing bundle of a controller its import graph reaches.

### The severity says who can fix a finding

An error is something the application's owner can fix and without which the application breaks; a warning may be deliberate, degrades only part of the application, or is a third party's to fix, such as a plugin's; a note is advice.
That rule is why a plugin's bundle, catalogue or controller is at most a warning, since a continuous integration job would otherwise fail on a defect its owner cannot repair.
A missing `ux_live_component` route is therefore an error, because every live request of a panel page fails without it.

### A source that cannot be read is one error naming the checks it skipped

The [`CheckContext`](../../../packages/panels/src/Checks/CheckContext.php) memoises each source a run reads: the panels, the routes, `importmap.php`'s entries, the installed packages, `assets/controllers.json`, a package's `symfony` section, and the kernel's bundles, environment and debug flag.
A source that fails (a provider whose `panel()` throws, a `controllers.json` that is no JSON; a `package.json` is the exception below) is memoised as a failure: the first check to read it is told so, every later one is skipped, and the runner prints one error, `<subject>: <cause>`, whose repair names the checks that did not run.
A cause is therefore reported once, where reading each source in each check would report a throwing provider twice, once as the panels and again as the router's loading failure; the routes are read through the panels first for that reason.
A check that throws for any other reason becomes an error `The <subject> check failed: <message>`, and the checks after it still run.
The subject is `Check::getSubject()`, the first column of Installation's table of checks, because the table names no class and the classes are `@internal`; the repair of a failed source lists the skipped checks by it too.
The finding keeps the exception, and the runner prints it with its trace under the finding at `-vvv`, which the finding's repair advises.
A package whose `assets/package.json` fails is the one exception: the context reads it as having no `symfony` section and keeps the failure, so the checks that read it still check every other package, and the runner prints one finding for it, an error for a `sylament/*` package and a warning for any other, which is a plugin's or a Symfony UX package's to fix, whose repair says the checks of its controllers and import map entries skipped it.

### Only the bundle's own definitions tag a check

The bundle loads the `Checks\*Check.php` classes as services and tags each `sylament.panels.check` itself, and the runner takes them with `tagged_iterator`.
No autoconfiguration and no public constant exists for the tag, so a class an application writes to implement the `@internal` `Check` interface is never collected; [`bundles.md`](../../../.claude/rules/bundles.md) keeps public constants for the tags an application's classes carry.
A plugin cannot add a check either: the set is closed.
A test pins that the tagged set equals the `*Check.php` files, that no instance of `Check` is autoconfigured, and that the kernel's command never prints a fixture application's check.

### An unregistered bundle is an error for Sylament, a warning for a plugin and a note for a placeholder

`BundleRegistrationCheck` reads each installed `symfony-bundle` package of `vendor/composer/installed.json`, derives its candidate bundle classes as Flex's `SymfonyBundle::extractClassNames()` does from each PSR-4 namespace, keeps those whose file exists, and compares them with the kernel's `kernel.bundles`.
A `sylament/*` package none of whose bundles is registered is an error, because Flex 2.11 registers none of Sylament's bundles and Flex 2.12 registers them all ([why](../../internals/bundles.md#why-does-an-application-register-the-bundles-by-hand)).
A plugin is a `symfony-bundle` outside `sylament/*` whose `require` names a `sylament/*` package; an unregistered one is a warning, since leaving it out may be deliberate.
A Sylament bundle that declares none of `build`, `boot`, `configure`, `loadExtension`, `prependExtension` or `getContainerExtension` itself (infolists' and widgets' placeholders) is a note: its absence changes nothing yet.
A dev package is skipped unless the kernel runs in debug, since its registration is dev-only.
Support and schemas never reach this check when unregistered, because the container fails to compile first with Symfony's own message.

### The Stimulus setup is the precondition install runs first

`StimulusSetupCheck` reports `assets/stimulus_bootstrap.js` and the `@symfony/stimulus-bundle` entry of `importmap.php` when missing, as one error that names each piece and advises StimulusBundle's recipe once with its `--force` caveat, then, for an application without Flex, where `composer recipes:install` does not exist, the bootstrap file's two lines and the importmap entry to write by hand.
`sylament:install` runs this one check first and stops before any write when it finds the error, so it is the one check that also guards a write ([semantics](install-command.md#a-missing-stimulus-setup-fails-before-anything-is-written)).
The bootstrap file's name is the recipe's convention, so an application that renamed it fails the check without being broken.

### A panel's entrypoint must be an entrypoint of importmap.php that resolves to an asset

`ImportmapEntrypointCheck` reads `getImportmapEntrypoints()` of every panel, never the name `sylament` alone, since a panel can load others (`->importmap(['sylament', 'admin'])`).
Each name must be an entry of `importmap.php`, marked `'entrypoint' => true`, and, for a local entry, its path must resolve to an asset, or the page fails to render; a remote entry has no file to resolve.
The repair for the `sylament` entry is `sylament:install`, and for another name the line to add or the call to remove.

### A missing live-component route is an error because every panel page is live

`LiveComponentRouteCheck` reports a route collection without `ux_live_component`, which UX LiveComponent's recipe creates in `config/routes/ux_live_component.yaml`, and advises the recipe with the caveat that `composer recipes:install --force` rewrites every file it owns.
The command exists only under Flex, so the repair also names the route file to write by hand, as SpaTurboCheck's repair names the hand path of its recipe.
It reads the routes through the panels, so a throwing provider is [one failure](#a-source-that-cannot-be-read-is-one-error-naming-the-checks-it-skipped).

### An override of an ICU domain without intl-icu prints its placeholders as written

A domain is ICU when its `sylament/*` or plugin package ships any `<domain>+intl-icu.*` file, which keeps `validators` (shipped plain) out with no special case.
`CatalogueFormatCheck` scans the file names of the application's `translations/` directory (the `translator.default_path` parameter, absent when the translator is off) for a file in such a domain whose name lacks `+intl-icu`, because `Translator::trans()` uses the ICU formatter only when the first catalogue defining the id holds it under `<domain>+intl-icu`, so a plain override prints `{label}` and a plural pattern as written ([why](../../internals/i18n.md)).
It scans names, never loads a catalogue, because a catalogue diff goes silent without `framework.enabled_locales`; a subdirectory or a path added through `framework.translator.paths` is not scanned.
An override of a Sylament domain is an error; an override of a plugin's domain is a warning.
The repair renames the file to `<domain>+intl-icu.<locale>.<format>`.

### A controller a package declares and controllers.json lacks renders without behaviour

`ControllerRegistrationCheck` reads each package's `symfony.controllers` from its `assets/package.json`, found where Flex looks (`assets/`, `Resources/assets/`, `src/Resources/assets/`), and compares the enabled ones with `assets/controllers.json`, because StimulusBundle skips a controller the file does not list without a message ([why](../../internals/assets.md#how-does-a-controller-reach-a-consuming-application)).
Its scope is each `sylament/*` package and the two UX packages `sylament:install` synchronizes, `symfony/stimulus-bundle` and `symfony/ux-live-component`, whose missing controller is an error, and each plugin, whose missing controller is a warning, since `sylament:install` does not read plugins.
A controller the package declares `enabled: false` is skipped.
A controller the package declares enabled and `controllers.json` sets to `enabled: false` is a second finding of the package, with the severity of a missing one, because StimulusBundle then leaves it out of the served controller map; the `notifications` controller of `@sylament/notifications` is the case that cannot be lived with, since the host's `receive` action is the only way a toast sent in a live request is inserted.
The repair is to set `enabled` to `true`, which `sylament:install` does not do, since it keeps the application's entry.
A missing `assets/controllers.json` is one error counting the controllers the packages declare, and nothing when none is declared.
The repair for Sylament is `sylament:install`, or `composer update "sylament/*"` under Flex; for a plugin it is the keyword Flex needs, or the entry by hand.
Every check reads `assets/controllers.json` at the path StimulusBundle's default names, because the configured one is not exposed as a parameter.

### Flex ignores a package without the symfony-ux keyword and deletes the controller entries added by hand

`SymfonyUxKeywordCheck` warns about a `sylament/*` package or a plugin that declares controllers or import map entries in its `assets/package.json` but whose `composer.json` lacks the `symfony-ux` keyword, which `installed.json` records.
Flex 2.12 syncs a package's `symfony` section only with the keyword, and rebuilds `controllers.json` without a keyword-less package's entries, so a controller added by hand disappears on the next `composer update`.
It is a warning, because the fix is its author's: `"keywords": ["symfony-ux"]`.

### A path entry a Sylament package declares must be in importmap.php and resolve

`PackageImportCheck` reads each `sylament/*` package's `symfony.importmap` for `path:` declarations, `@sylament/support` today, and requires an entry of that name that is local and resolves to an asset, in the logical form of a symlinked install or the path form of a mirrored one.
Reading the declaration, not the package's name, keeps the check data-driven, and flags a remote entry or a path no asset path holds, which Flex never rewrites once it exists.
It is an error, because every dist controller that imports `@sylament/support` fails to load without it.

### The entry UX LiveComponent declares must be in importmap.php because support imports it

`LiveComponentImportmapCheck` reads the `symfony.importmap` of `symfony/ux-live-component`, when it is installed, for `path:` declarations, `@symfony/ux-live-component` today, and requires an entry of that name that is local and resolves to an asset, as `PackageImportCheck` requires of a `sylament/*` package.
`@sylament/support`'s `live_host.js` imports that specifier, and one specifier that does not resolve fails the whole static module graph of an entrypoint, so without the entry no Stimulus controller starts on a panel page or on an application page; `ControllerRegistrationCheck` reads only the package's controllers, never its import map entry.
It is an error, whose repair is `sylament:install`, or `composer update symfony/ux-live-component` under Flex; neither rewrites an entry the file holds, so a stale one is removed first.
`@symfony/stimulus-bundle`'s entry is not read here, because `StimulusSetupCheck` reports it.

### A kernel without MakerBundle is a note in the dev environment only

`MakerBundleCheck` notes that the `make:sylament-*` commands register only when MakerBundle is in the kernel, saying whether the package is installed (`symfony/maker-bundle is installed, but the kernel does not register MakerBundle.`) or not (`symfony/maker-bundle is not installed.`), and printing `composer require --dev symfony/maker-bundle` when the package is not installed and, when it is installed and not registered, that the kernel registers it for dev as `Symfony\Bundle\MakerBundle\MakerBundle::class => ['dev' => true]` in `config/bundles.php`.
It reports nothing outside the `dev` environment, in debug or not, because MakerBundle's recipe registers it for `dev` only and a `test` kernel, which runs in debug, or a `prod` one would print advice as a gap, in a `test` kernel advice whose repair `config/bundles.php` already holds; it is never an error.

### A spa panel needs Turbo installed, registered and wired

`SpaTurboCheck` calls `hasSpaMode()` of each panel, so a `Closure` condition is evaluated as the panel evaluates it, and turns that getter's `LogicException` (`symfony/ux-turbo` is missing, [spa-mode.md](spa-mode.md)) into the panel's error, then goes on to the next panel.
For a panel whose `spa()` holds, it reports one error naming each piece that is missing: `symfony/ux-turbo` among the installed packages, `Symfony\UX\Turbo\TurboBundle` among the kernel's bundles, an `@hotwired/turbo` entry in `importmap.php` and the `turbo-core` controller enabled in `controllers.json`, since without them `spa()` silently does nothing.
`sylament:install` synchronizes only StimulusBundle and UX LiveComponent, so an application without Flex can lack these.
The repair is `composer require symfony/ux-turbo` for a package that is missing, and the registration, the entry and the controller by hand for one that is installed and not wired.

### A class in a discovery directory that no service registers is left out of the panel

`DiscoveryRegistrationCheck` lists the PHP files of each directory a panel passes to `discoverResources()` and `discoverPages()` ([discovery.md](discovery.md)), derives each class from the namespace and the file's path, and warns about a class the panel would list that the compiled [`DiscoverableComponents`](../../../packages/panels/src/DependencyInjection/DiscoverableComponents.php) lacks, which only a missing service explains (an `exclude` of the application's service glob, or a directory outside it).
It applies the compiler passes' own filter: a concrete `Resource` or `Page` that is not a `SimplePage`, whose `isDiscovered()` holds and that carries no `#[AsDecorator]`.
It loads each class through the autoloader, so a class file that fails to load is a fatal no `try` catches, and a file whose class does not match its path is skipped.
A decorator the application declares in configuration rather than by attribute is a false positive.
It is a warning, since leaving a class out may be deliberate.

### A panel's theme must be a path an asset path holds

`ThemeAssetCheck` reads `getTheme()` of every panel and reports an error for a theme whose path no asset path holds, looked up through `AssetMapperRepository::find()` as `AssetMapper::getAsset()` looks it up, because [`sylament_styles()`](../support/color-manager.md#a-stylesheet-path-assetmapper-does-not-know-fails-loudly-and-a-remote-url-prints-unchanged) then throws on every page of the panel unless a compiled manifest holds the path.
A theme not compiled yet is the usual cause, since [`make:sylament-theme`](makers.md#the-theme-source-sits-outside-assetmappers-paths-unless-tailwind-bundle-compiles-it) prints the `theme()` line beside the compile command, and the repair names both that command and `debug:asset-map`.
A `Theme` with no path is an error too, since `sylament_styles()` throws for it on every page as well.
A remote theme has no file to look up, and a panel that names no theme keeps Sylament's own sheet, which support's bundle maps whenever the container compiles, so neither is checked.
The check reads no compiled manifest, so a theme that only `asset-map:compile`'s manifest holds, with no source on an asset path, is reported although its pages render.
A theme `symfonycasts/tailwind-bundle` builds passes the check before `tailwind:build` ran, since its source sits on an asset path and only compiling it would tell whether the build exists.
Its pages then fail with TailwindBundle's own "run `tailwind:build`" message, a `RuntimeException` in its strict mode, the default outside the `test` environment, which the check does not repeat because [no check compiles an asset](#a-check-reads-and-reports-and-changes-nothing).

### A stylesheet a panel registers must be a path an asset path holds

`StylesheetAssetCheck` reads `getAssets()` of every panel and the app-wide `sylament.stylesheets`, through `ColorExtension::getAppWideStylesheets()`, and reports an error for a stylesheet whose path no asset path holds, or that has none, since `sylament_styles()` throws for it on every page ([why](../support/color-manager.md#a-stylesheet-path-assetmapper-does-not-know-fails-loudly-and-a-remote-url-prints-unchanged)).
A panel's finding names the panel, the package, the id and the path, and an app-wide one the `Stylesheet "<id>" of package "<package>"`, because that sheet belongs to no panel.
It looks the path up as `ThemeAssetCheck` does, through `AssetMapperRepository::find()` and never `AssetMapper::getAsset()` or `getPublicPath()`, which compile, and skips a remote URL, which has no file to look up.

### An IdentityTranslator renders every Sylament text as its key

`TranslatorCheck` is handed the `translator` service and reports an error when it is Symfony's `IdentityTranslator`, which Symfony registers when `framework.translator` is `false`, so the build passes while every Sylament text renders as its key, because Sylament's English text lives only in its catalogues ([why](../../internals/i18n.md)).
The message and the repair name `framework.translator`.
The check reads the service, not the configuration, because the setting is not exposed as a parameter, and a translator an application replaces by its own class is a translator, whatever it extends.
