---
description: The sylament:install console command, which prepares an application's panel entry, panel routes and first panel provider, synchronizes the installed packages' JavaScript for an application without Flex, and runs the checks of sylament:check at its end.
ports:
  - vendor/filament/support/src/Commands/InstallCommand.php
  - vendor/filament/support/src/Commands/Concerns/CanGeneratePanels.php
  - vendor/filament/filament/src/Commands/FileGenerators/PanelProviderClassGenerator.php
owns:
  - packages/panels/src/Commands/
---
# The install command (panels)

[`Commands\InstallCommand`](../../../packages/panels/src/Commands/InstallCommand.php) is `bin/console sylament:install [--panels] [--scaffold] [--force]`, the counterpart of Filament's `filament:install`, and prepares a first install until a Flex recipe does.
It writes only what is missing, so a second run skips every file it wrote and changes no entry but the pin of a declared library a newer release in its range has reached, and it overwrites a file it writes only under `--force`.
Its name, arguments and options, like those of [`sylament:check`](../support/check-command.md) and the [makers](makers.md), are Stable by row C7 of [stability.md](../../internals/stability.md#configuration-and-routing), and its class is `@internal`.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| `sylament:install`, rerunnable, with `--force` | `filament:install` and its `--force` | done | — | [semantics](#a-second-run-skips-every-file-it-wrote-and-only---force-overwrites) |
| The Stimulus check: `assets/stimulus_bootstrap.js` and the `@symfony/stimulus-bundle` import map entry, run first through `StimulusSetupCheck` | no counterpart | done | — | [semantics](#a-missing-stimulus-setup-fails-before-anything-is-written) |
| `assets/sylament.js` and its `sylament` entrypoint in `importmap.php` | no counterpart: Filament publishes its own compiled scripts | done | — | [semantics](#the-entrypoint-is-declared-through-importmaprequires-writer) |
| `config/routes/sylament_panels.yaml` | no counterpart: a Laravel package registers its own routes | done | — | [semantics](#the-command-checks-what-other-recipes-own-at-its-end-and-exits-with-a-failure-for-an-error) |
| The checks of `sylament:check` at the end of the run, on a fresh context, and the exit code: 1 when an error remains, the files it wrote kept | no counterpart | done | — | [semantics](#the-command-checks-what-other-recipes-own-at-its-end-and-exits-with-a-failure-for-an-error) · [check-command.md](../support/check-command.md) |
| The import map sync: every installed package's missing `path:` entries and declared libraries in `importmap.php`, in one require | no counterpart: Filament publishes its own compiled scripts | done | — | [semantics](#the-sync-writes-what-flexs-would-for-an-application-without-flex) · [semantics](#a-declared-name-the-application-holds-as-a-path-entry-stays-the-applications) · [semantics](#every-run-requires-the-declared-libraries-again-in-one-resolution) · [semantics](#two-sylament-packages-at-different-ranges-fail-and-a-ux-packages-range-wins) |
| The controller sync: every installed package's missing controllers in `assets/controllers.json` | no counterpart | done | — | [semantics](#a-missing-controller-is-added-as-its-package-declares-it-and-an-existing-one-is-never-changed) |
| One error for a library that cannot be resolved or downloaded | no counterpart | done | — | [semantics](#a-library-that-cannot-be-resolved-or-downloaded-ends-the-command-with-one-error) |
| `--panels`: a provider for the panel id it asks for | `installAdminPanel()`, `CanGeneratePanels::generatePanel()` and `PanelProviderClassGenerator` | done | — | [semantics](#a-rerun-of---panels-asks-for-the-id-before-it-looks-for-the-provider) · [diverges](#the-panel-provider-is-written-from-a-stub-into-srcpanels-and-an-existing-one-is-skipped) · [diverges](#the-steps-keep-filaments-names-and-take-the-console-style-and-the-options-as-arguments) |
| The discovery calls of the generated provider, one directory pair per panel under `src/Sylament/` | the provider's `discoverResources()` and `discoverPages()` lines | done | — | [semantics](#the-provider-discovers-one-directory-pair-per-panel-under-srcsylament) |
| `generatePanel()`'s fail mode and the refused `Resources` and `Pages` ids | no counterpart: Filament's maker confirms an overwrite on a collision and fails on a no | done | — | [semantics](#a-provider-that-exists-fails-in-fail-mode-and-two-ids-are-refused-beside-the-default-panel) |
| `--scaffold`: the `sylament_styles()` line a base template lacks | `installScaffolding()` | done | — | [diverges](#--scaffold-prints-the-stylesheet-line-and-never-edits-a-template) · [diverges](#the-steps-keep-filaments-names-and-take-the-console-style-and-the-options-as-arguments) |
| `--notifications` | the option and the layout edit it makes | skipped | — | [diverges](#--scaffold-prints-the-stylesheet-line-and-never-edits-a-template) |
| `installUpgradeCommand()` and the `UpgradeCommand` call | the same | skipped | — | [diverges](#nothing-is-published-so-nothing-is-upgraded-ignored-or-starred) |
| `ignorePublishedAssets()` | the same | skipped | — | [diverges](#nothing-is-published-so-nothing-is-upgraded-ignored-or-starred) |
| `askToStar()` and the `install:filament` alias | the same | skipped | — | [diverges](#nothing-is-published-so-nothing-is-upgraded-ignored-or-starred) |

## Semantics

### A second run skips every file it wrote, and only `--force` overwrites

Every file the command writes is skipped when it exists, and the `sylament` entrypoint is skipped when `importmap.php` already declares it as an entrypoint, so a second run says what it skipped and changes no file it wrote.
An entry of that name without `'entrypoint' => true`, which [`ImportmapEntrypointCheck`](panel-checks.md#a-panels-entrypoint-must-be-an-entrypoint-of-importmapphp-that-resolves-to-an-asset) reports, is declared again, since a panel cannot load it, so the check's repair, `sylament:install`, repairs it; an entrypoint at a path of the application's own stays.
The sync requires the declared libraries again on every run ([semantics](#every-run-requires-the-declared-libraries-again-in-one-resolution)), which rewrites `importmap.php` in `importmap:require`'s format: with no entry changed, a file that writer last wrote keeps every byte, and a hand-formatted one loses its formatting, its comments and its key order.
`--force` (`-F`, Filament's shortcut) writes each file again and declares the entrypoint again, from what the command would write for the application as it stands when it runs, and says `Overwrote` for a file it replaced where it says `Created` for a new one.
An edited entry, route import or provider therefore gets the command's content back.

### A missing Stimulus setup fails before anything is written

The command fails, naming each missing piece, when `assets/stimulus_bootstrap.js` or the `@symfony/stimulus-bundle` entry of `importmap.php` is missing, both of which StimulusBundle's recipe creates; it runs [`StimulusSetupCheck`](../support/check-command.md#the-stimulus-setup-is-the-precondition-install-runs-first) alone, first, and returns before any write when that check finds its error.
It advises the recipe once, with the check's `--force` caveat; that `--force` rewrites `assets/controllers.json` too, and Flex then re-adds every package's controllers to it, so what is lost is local edits, not controllers.
It checks both before it writes anything, because without them a panel page still renders, with every controller dead and only a warning in the `asset_mapper` log channel ([panel.md](panel.md#a-panel-page-loads-the-panels-own-entries-never-the-applications-app)).

### The entrypoint is declared through `importmap:require`'s writer

`assets/sylament.js` holds `import './stimulus_bootstrap.js';`, and the command declares it with `ImportMapManager::require()`, the public writer `importmap:require` calls, as `'sylament' => ['path' => './assets/sylament.js', 'entrypoint' => true]`.
That writer regenerates the whole `importmap.php` from its entries, dropping hand formatting and comments, and downloads any remote package the file lists that is not downloaded yet, so the command's output says both whenever it declares the entry.
A download that fails there, on a first run or under `--force`, ends the command with the sync's one error ([semantics](#a-library-that-cannot-be-resolved-or-downloaded-ends-the-command-with-one-error)), before the route import is written.

### The command checks what other recipes own at its end and exits with a failure for an error

It writes `config/routes/sylament_panels.yaml`, which imports the `sylament_panels.route_loader` service, and leaves what other recipes own to [the checks](../support/check-command.md): after the sync, the provider and the scaffold line it runs every check on a fresh context, so each one reads `importmap.php` and `assets/controllers.json` as the run left them, and a controller the sync just added is not reported.
It exits `Command::FAILURE` when an error remains, as `sylament:check` does, and keeps every file it wrote; warnings and notes print and exit 0.
A missing `ux_live_component` route, which UX LiveComponent's recipe owns in `config/routes/ux_live_component.yaml` and every live request of a panel page needs, is therefore an error that fails the run.
A missing `assets/controllers.json` is an error of the checks, since the sync adds nothing without it.
The controller sync fills an empty or whitespace-only `assets/controllers.json` as a file holding no controller; any other content that is no JSON fails the sync with a `RuntimeException` naming the file and carrying the decoder's message, after the entry and the route import are written, because the sync's own exceptions stop a write the checks could not make safe.
The controller sync adds a missing controller to that file but never edits one it holds ([semantics](#a-missing-controller-is-added-as-its-package-declares-it-and-an-existing-one-is-never-changed)).

### The sync writes what Flex's would, for an application without Flex

Flex adds each package's `symfony.importmap` and `symfony.controllers` to the application's `importmap.php` and `assets/controllers.json` on `composer require` and `composer update`, never on `composer install`; the command does the same on every run, after it writes `assets/sylament.js`, the `sylament` entrypoint and the route import, so an application without Flex gets what Flex's would have written.
It reads the `assets/package.json` of every installed `sylament/*` package and of `symfony/stimulus-bundle` and `symfony/ux-live-component`, the two UX packages Sylament builds on, finding each through `Composer\InstalledVersions` as StimulusBundle does, which is why panels requires `composer-runtime-api` `^2.2`.
A `path:%PACKAGE%/…` name `importmap.php` lacks is added with its path, stored as `importmap:require` stores it: relative to the project (`./vendor/sylament/support/assets/dist/utils/index.js`) under a mirrored install, logical (`@sylament/support/utils/index.js`) under a symlinked one, both the forms Flex writes.
Every other declared name is a version range, required as the next entry says; nothing else in either file is touched, and nothing is removed, so a package uninstalled without Flex leaves its entries for the application to remove with `importmap:remove`.
A declaration in Flex's `entrypoint:` or array form, which no package the command reads uses, fails naming the form, rather than being guessed at.
A `symfony` section, a `symfony.importmap` or `symfony.controllers`, or a controller's `autoimport` that is present and no object fails with a `RuntimeException` naming it and the `package.json`, rather than being read as empty, which would silently drop what the package declares.
Run it after every `composer update` in an application without Flex, as Flex's own sync runs then, and after an `importmap:require` or `importmap:update` that may have moved a declared library out of its range.

### A declared name the application holds as a path entry stays the application's

A declared library the application already maps to a file of its own (`'@floating-ui/dom' => ['path' => './assets/local/floating-ui-dom.js']`) is skipped, as Flex skips a path entry, because a self-hosted copy is the application's choice.
The skip covers only the declared names: `ImportMapManager::require()` writes every name the resolver returns for the declared set, so an application's path entry under a name a declared library imports (`@floating-ui/utils`, which `@floating-ui/dom` imports) is replaced by a remote one, which the command cannot prevent.

### Every run requires the declared libraries again, in one resolution

Every declared range the application does not hold as a path entry goes into one `ImportMapManager::require()` call, the writer `importmap:require` calls, which resolves the whole set together and writes the latest release in each range.
A declared name the application already holds as a remote entry is required again with the entry's `package_specifier` alias and its `entrypoint` flag, as `importmap:update` requires it, so neither is lost on a rerun.
An entry marked `esm: false`, AssetMapper's form for a package's raw files, keeps that flag beside its alias and its entrypoint flag, so the rerun moves its version into the declared range without rebuilding it on jsDelivr's ESM build.
One call keeps the set coherent and repairs a drifted one: an entry pinned below its package's floor (`sortablejs` 1.14.0 under `^1.15.7`) moves into the range, as Flex's `composer update` moves it.
The cost is that every run resolves the set over jsDelivr, even with nothing to change: a rerun moves an in-range pin to the latest release in its range, and fails offline.
A `path:` name never reaches the resolver, so no `@sylament/*` name is sent to jsDelivr.

### Two Sylament packages at different ranges fail, and a UX package's range wins

Two `sylament/*` packages declaring one library at different ranges fail with a `RuntimeException` naming both packages and ranges before anything is required, because Sylament's packages are released together and must agree; two UX packages that disagree fail the same way, with the repair to update `symfony/stimulus-bundle` and `symfony/ux-live-component` to one release, since the application edits neither manifest.
A library a UX package and a Sylament package both declare (`@hotwired/stimulus`) takes the UX package's range, since the UX package owns that library and the application owns neither manifest; Flex instead lets the last package in lock order win, with no check in importmap mode.

### A missing controller is added as its package declares it, and an existing one is never changed

A controller a package declares and `assets/controllers.json` lacks is added under `@<package>` with its declared `enabled`, its `fetch` (`eager` when it declares none) and its `autoimport` paths, as Flex adds it, so a re-added `live` controller keeps the `@symfony/ux-live-component/dist/live.min.css` stylesheet.
A controller the file already holds keeps whatever the application set, an `enabled: false` or a `fetch` it changed included, and nothing is removed; the end-of-run check then reports an `enabled: false` of a declared controller as an error ([semantics](../support/check-command.md#a-controller-a-package-declares-and-controllersjson-lacks-renders-without-behavior)).
When it adds one, the command rewrites the file as indented JSON, keeping every other key and every empty object; when it adds none, it leaves the file as it is.
A file whose JSON is no object fails with a `RuntimeException`, and one whose `controllers` key, or a package's key under it, holds anything but an object fails with one naming that key, before the file is written; a missing key or an empty list reads as an empty object.
When `assets/controllers.json` is missing, the sync adds nothing and the end-of-run check reports the missing file as an error that points at StimulusBundle's recipe, which creates it.

### A library that cannot be resolved or downloaded ends the command with one error

When the resolver or the download fails (no network, a refused proxy, an unknown version), in the sync or in the download that declaring the entrypoint starts, the command prints one error carrying the cause's message, that every file written before the step stays, and the repair: fix the cause, then run `sylament:install` again; it exits with a failure, never with the HTTP client's raw exceptions, which a failed batch repeats once per request.
A failed resolution writes nothing; a failed download comes after `importmap.php` is written, so the file names a package `assets/vendor` lacks and every page fails until the rerun downloads it.

### A rerun of `--panels` asks for the ID before it looks for the provider

`--panels` asks for the panel's ID on every run, as Filament's `generatePanel()` asks before its `checkForCollision()`, because the ID names the provider's path.
The answer whose provider exists skips it, and any other answer writes a further provider, not the default when another registered panel is ([diverges](#the-panel-provider-is-written-from-a-stub-into-srcpanels-and-an-existing-one-is-skipped)).

### The provider discovers one directory pair per panel under `src/Sylament/`

The generated provider calls `discoverResources()` and `discoverPages()` before `->pages([Dashboard::class])`, as Filament's generated provider does, and writes the directory as `dirname(__DIR__) . '/Sylament/…'` because the provider sits in `src/Panels/` and a `%kernel.project_dir%` string would never be resolved inside a provider.
The default panel's pair carries no panel id: `src/Sylament/Resources` and `src/Sylament/Pages`, namespaces `App\Sylament\Resources` and `App\Sylament\Pages`, since most applications have one panel; whoever wants another layout changes `in:` and `for:`.
A panel beside the default one gets `src/Sylament/<Studly id>/Resources` and `App\Sylament\<Studly id>\Resources` (and the pages pair), so a new panel never lists the first panel's classes, and the namespace is one placeholder written as the provider reads it, unescaped in its single-quoted string.
Filament's generated provider uses `app/Filament/{Id}/` for a panel that is not the default, which the studly id mirrors under Sylament's name.

### A provider that exists fails in fail mode, and two ids are refused beside the default panel

With `$failIfExists` and no `$isForced`, `generatePanel()` throws a `RuntimeException` with a maker's collision message, `src/Panels/<Class>.php already exists: run the command again with --force to overwrite it.`, in place of printing "Skipped", so a caller that must not leave an old provider in place gets the failure; `--force` still overwrites.
`sylament:install --panels` leaves the fail mode off and keeps skipping.
A panel beside the default one whose studly id is `Resources` or `Pages`, in any letter case (`RESOURCES`, `re-sources`), is refused where the id is validated, before any write, because discovery matches a namespace prefix case-insensitively, so a directory `src/Sylament/ReSources` would sit under the default panel's prefix, and every class there would list in both panels; the default panel may take either id, since its directory carries no id.

## Divergences

### The steps keep Filament's names and take the console style and the options as arguments

`installAdminPanel()` and `installScaffolding()` are protected and `generatePanel()` is public, as Filament's are, and `writeFile()` is protected, as `CanManipulateFiles`' is, so the names are in place for a later promise; the class is `@internal`, so no subclass may override a step yet.
Each takes the `SymfonyStyle` and the options it reads as arguments, because a Symfony invokable command receives its options in `__invoke()` where Filament's steps read `$this->option()`, and `installAdminPanel()` and `installScaffolding()` each return early when their own option is unset, as Filament's do.
`generatePanel()` is `generatePanel(SymfonyStyle $io, ?string $id = null, string $defaultId = '', bool $isForced = false, bool $failIfExists = false)`: the style comes first, and Filament's `$placeholderId` is dropped, because a Symfony question has no placeholder.
It sits on the command itself rather than in a `CanGeneratePanels` trait, because the one other caller, [`make:sylament-panel`](makers.md#make-panel-fails-where-install-skips), reaches it through the registered command service, with the fail mode on.
`writeFile()` takes the path relative to the project, the contents and the force flag, and skips an existing file without `--force`, where Filament's writes unconditionally after its caller's `checkForCollision()`.
The entrypoint declaration and the sync have no Filament counterpart and stay private, and the sync reads the installed packages through the `@internal` [`InstalledPackageReader`](../../../packages/support/src/Commands/InstalledPackageReader.php), a seam over `Composer\InstalledVersions` and `vendor/composer/installed.json` a test replaces with fixture packages; the checks read the same reader.

### The panel provider is written from a stub into `src/Panels/`, and an existing one is skipped

`--panels` asks for the panel id (default `admin`, a letter followed by letters, digits, dashes and underscores, the pattern anchored with `\z` so an id that ends in a line break is refused), asking again after an answer that is no id, lowercases its first letter as Filament's `Str::lcfirst()` does, and writes `src/Panels/<Id>PanelProvider.php` in the `App\Panels` namespace, Symfony's default application namespace, where Filament writes `app/Providers/Filament/` in the application's own.
The class comes from [`PanelProvider.stub`](../../../packages/panels/stubs/PanelProvider.stub), in the package's `stubs/` directory as in Filament, with the id as its path, `Color::Plum` as its primary palette where Filament's names Amber, as the panel's default does ([diverges](../support/color-manager.md#primary-defaults-to-plum-where-filament-uses-amber)), and the `Dashboard` page, and the [discovery calls](#the-provider-discovers-one-directory-pair-per-panel-under-srcsylament); the login, the widgets and the middleware of Filament's generated provider have no Sylament counterpart yet.
It is marked `->default()` when no other registered panel is the default, where Filament's is marked only when the application has no panel at all: a provider `--force` regenerates over the application's only panel keeps `->default()`, where Filament's comes out without it and the next request fails with `NoDefaultPanelSetException`.
An id another provider already registers fails with a `RuntimeException` before the provider is written, because two panels under one id fail when the application next boots; the provider at the target path itself is not another provider, so `--force` regenerates it.
Nothing registers it: autoconfiguration tags every `PanelProvider` service, so the class is a panel once the application's `src/` is loaded as services, where Filament edits `bootstrap/providers.php`.
An existing provider is skipped where Filament asks to confirm an overwrite and fails on a no, so the command stays idempotent; [a caller that wants the failure](#a-provider-that-exists-fails-in-fail-mode-and-two-ids-are-refused-beside-the-default-panel) asks for it.

### `--scaffold` prints the stylesheet line and never edits a template

Filament's `--scaffold` copies a layout and a Tailwind entry into the application and `--notifications` edits that layout.
Sylament's stylesheet is precompiled and its notifications render through the application's own templates, so `--scaffold` only checks `templates/base.html.twig` for a `sylament_styles(` call and prints the line to add before the application's own stylesheets when it finds none; it never edits a template, and `--notifications` is not ported.
An empty template is one without the call, so the line is printed for it.
`--scaffold` without `--panels` still writes `assets/sylament.js`, declares the `sylament` entrypoint and writes `config/routes/sylament_panels.yaml`, as every run does: with no panel the route loader loads no route and no page loads the entrypoint, and a panel added later with `make:sylament-panel`, which writes only its provider, finds both in place; Filament's install likewise publishes the panel package's scripts through `filament:upgrade` whatever its options, and the package loads its route file whenever it is installed.

### Nothing is published, so nothing is upgraded, ignored or starred

Filament adds `filament:upgrade` to Composer's `post-autoload-dump` and its published asset directories to `.gitignore`, because it copies compiled assets into `public/`.
Sylament's assets reach the application through AssetMapper's bundle paths, so there is nothing to republish after an update and nothing to ignore; what an update can change is the libraries and controllers the packages declare, which Flex syncs on `composer update` and an application without Flex syncs by running this command again ([semantics](#the-sync-writes-what-flexs-would-for-an-application-without-flex)).
The prompt to star the repository and the `install:filament` alias are not ported either.
