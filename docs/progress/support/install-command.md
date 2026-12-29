---
description: The sylament:install console command, which synchronizes the installed packages' JavaScript for an application without Flex, runs the panels' half under --panels, and runs the checks of sylament:check at its end.
ports:
  - vendor/filament/support/src/Commands/InstallCommand.php
owns:
  - packages/support/src/Commands/InstallCommand.php
  - packages/support/src/Commands/Concerns/CanWriteProjectFiles.php
  - packages/support/src/Commands/Contracts/InstallsPanels.php
---
# The install command (support)

[`Commands\InstallCommand`](../../../packages/support/src/Commands/InstallCommand.php) is `bin/console sylament:install [--panels] [--scaffold] [--force]`, the counterpart of Filament's `filament:install`, and prepares a first install until a Flex recipe does.
It writes only what is missing, so a second run changes no entry but the pin of a declared library a newer release in its range has reached; under `--panels`, the [panels' half](../panels/panel-installer.md) writes the panel entry, the route import and the first provider.
Its name, arguments and options, like those of [`sylament:check`](check-command.md) and the [makers](makers.md), are Stable by row C7 of [stability.md](../../internals/stability.md#configuration-and-routing), and its class is `@internal`.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| `sylament:install`, rerunnable, with `--force` | `filament:install` and its `--force` | done | — | [semantics](#a-second-run-changes-no-file-it-wrote-and---force-reaches-only-the-panels-half) |
| The Stimulus check: `assets/stimulus_bootstrap.js` and the `@symfony/stimulus-bundle` import map entry, run first through `StimulusSetupCheck` | no counterpart | done | — | [semantics](#a-missing-stimulus-setup-fails-before-anything-is-written) |
| The checks of `sylament:check` at the end of the run, on a fresh context, and the exit code: 1 when an error remains, the files it wrote kept | no counterpart | done | — | [semantics](#the-command-checks-what-other-recipes-own-at-its-end-and-exits-with-a-failure-for-an-error) · [check-command.md](check-command.md) |
| The import map sync: every installed package's missing `path:` entries and declared libraries in `importmap.php`, in one require | no counterpart: Filament publishes its own compiled scripts | done | — | [semantics](#the-sync-writes-what-flexs-would-for-an-application-without-flex) · [semantics](#a-declared-name-the-application-holds-as-a-path-entry-stays-the-applications) · [semantics](#every-run-requires-the-declared-libraries-again-in-one-resolution) · [semantics](#two-sylament-packages-at-different-ranges-fail-and-a-ux-packages-range-wins) |
| The controller sync: every installed package's missing controllers in `assets/controllers.json` | no counterpart | done | — | [semantics](#a-missing-controller-is-added-as-its-package-declares-it-and-an-existing-one-is-never-changed) |
| One error for a library that cannot be resolved or downloaded | no counterpart | done | — | [semantics](#a-library-that-cannot-be-resolved-or-downloaded-ends-the-command-with-one-error) |
| `--panels`: the panels' half, which `sylament/panels` provides, and a `LogicException` naming that package without it | `installAdminPanel()` and its `class_exists(PanelProvider::class)` check | done | — | [semantics](#--panels-runs-the-panels-half-and-throws-naming-sylamentpanels-without-it) · [panel-installer.md](../panels/panel-installer.md) |
| `--scaffold`: the `sylament_styles()` line a base template lacks | `installScaffolding()` | done | — | [diverges](#--scaffold-prints-the-stylesheet-line-and-never-edits-a-template) · [diverges](#the-steps-keep-filaments-names-and-take-the-console-style-and-the-options-as-arguments) |
| `--notifications` | the option and the layout edit it makes | skipped | — | [diverges](#--scaffold-prints-the-stylesheet-line-and-never-edits-a-template) |
| `installUpgradeCommand()` and the `UpgradeCommand` call | the same | skipped | — | [diverges](#nothing-is-published-so-nothing-is-upgraded-ignored-or-starred) |
| `ignorePublishedAssets()` | the same | skipped | — | [diverges](#nothing-is-published-so-nothing-is-upgraded-ignored-or-starred) |
| `askToStar()` and the `install:filament` alias | the same | skipped | — | [diverges](#nothing-is-published-so-nothing-is-upgraded-ignored-or-starred) |

## Semantics

### A second run changes no file it wrote, and `--force` reaches only the panels' half

The sync requires the declared libraries again on every run ([semantics](#every-run-requires-the-declared-libraries-again-in-one-resolution)), which rewrites `importmap.php` in `importmap:require`'s format: with no entry changed, a file that writer last wrote keeps every byte, and a hand-formatted one loses its formatting, its comments and its key order.
It adds a missing controller to `assets/controllers.json` and never changes one the file holds ([semantics](#a-missing-controller-is-added-as-its-package-declares-it-and-an-existing-one-is-never-changed)), so a second run leaves that file as the first left it.
`--force` (`-F`, Filament's shortcut) is handed to the panels' half, which writes each of its files again and declares the entrypoint again ([semantics](../panels/panel-installer.md#a-second-run-skips-every-file-it-wrote-and-only---force-overwrites)); the command itself writes no other file, so without `--panels` the option changes nothing, as Filament's changes nothing without `--panels`.

### A missing Stimulus setup fails before anything is written

The command fails, naming each missing piece, when `assets/stimulus_bootstrap.js` or the `@symfony/stimulus-bundle` entry of `importmap.php` is missing, both of which StimulusBundle's recipe creates; it runs [`StimulusSetupCheck`](check-command.md#the-stimulus-setup-is-the-precondition-install-runs-first) alone, first, and returns before any write when that check finds its error.
It advises the recipe once, with the check's `--force` caveat; that `--force` rewrites `assets/controllers.json` too, and Flex then re-adds every package's controllers to it, so what is lost is local edits, not controllers.
It checks both before it writes anything, because without them a panel page still renders, with every controller dead and only a warning in the `asset_mapper` log channel ([panel.md](../panels/panel.md#a-panel-page-loads-the-panels-own-entries-never-the-applications-app)).

### The command checks what other recipes own at its end and exits with a failure for an error

It leaves what other recipes own to [the checks](check-command.md): after the sync, the panels' half and the scaffold line it runs every check on a fresh context, so each one reads `importmap.php` and `assets/controllers.json` as the run left them, and a controller the sync just added is not reported.
It exits `Command::FAILURE` when an error remains, as `sylament:check` does, and keeps every file it wrote; warnings and notes print and exit 0.
A panel provider the panels' half wrote is no service of the container this run started with, so the checks that read the panels judge it from the next command on, and `sylament:check` after a first install is what warns that no `access_control` rule covers the new panel.
A missing `ux_live_component` route, which UX LiveComponent's recipe owns in `config/routes/ux_live_component.yaml` and every live request of a component on UX's route needs, is therefore an error that fails the run.
A missing `assets/controllers.json` is an error of the checks, since the sync adds nothing without it.
The controller sync fills an empty or whitespace-only `assets/controllers.json` as a file holding no controller; any other content that is no JSON fails the sync with a `RuntimeException` naming the file and carrying the decoder's message, before the panels' half writes anything, because the sync's own exceptions stop a write the checks could not make safe.
The controller sync adds a missing controller to that file but never edits one it holds ([semantics](#a-missing-controller-is-added-as-its-package-declares-it-and-an-existing-one-is-never-changed)).

### The sync writes what Flex's would, for an application without Flex

Flex adds each package's `symfony.importmap` and `symfony.controllers` to the application's `importmap.php` and `assets/controllers.json` on `composer require` and `composer update`, never on `composer install`; the command does the same on every run, before the panels' half, so an application without Flex gets what Flex's would have written.
It reads the `assets/package.json` of every installed `sylament/*` package and of `symfony/stimulus-bundle` and `symfony/ux-live-component`, the two UX packages Sylament builds on, finding each through `Composer\InstalledVersions` as StimulusBundle does, which is why support requires `composer-runtime-api` `^2.2`.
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
A controller the file already holds keeps whatever the application set, an `enabled: false` or a `fetch` it changed included, and nothing is removed; the end-of-run check then reports an `enabled: false` of a declared controller as an error ([semantics](check-command.md#a-controller-a-package-declares-and-controllersjson-lacks-renders-without-behavior)).
When it adds one, the command rewrites the file as indented JSON, keeping every other key and every empty object; when it adds none, it leaves the file as it is.
A file whose JSON is no object fails with a `RuntimeException`, and one whose `controllers` key, or a package's key under it, holds anything but an object fails with one naming that key, before the file is written; a missing key or an empty list reads as an empty object.
When `assets/controllers.json` is missing, the sync adds nothing and the end-of-run check reports the missing file as an error that points at StimulusBundle's recipe, which creates it.

### A library that cannot be resolved or downloaded ends the command with one error

When the resolver or the download fails (no network, a refused proxy, an unknown version), in the sync or in the download that declaring the panels' entrypoint starts ([semantics](../panels/panel-installer.md#the-entrypoint-is-declared-through-importmaprequires-writer)), the command prints one error carrying the cause's message, that every file written before the step stays, and the repair: fix the cause, then run `sylament:install` again; it exits with a failure, never with the HTTP client's raw exceptions, which a failed batch repeats once per request.
A failed resolution writes nothing; a failed download comes after `importmap.php` is written, so the file names a package `assets/vendor` lacks and every page fails until the rerun downloads it.

### `--panels` runs the panels' half, and throws naming `sylament/panels` without it

`--panels` hands the console style and `--force` to the `InstallsPanels` service of `sylament/panels` after the sync ([panel-installer.md](../panels/panel-installer.md)), as Filament's `installAdminPanel()` generates the panel.
Without that package the command throws a `LogicException` naming it, before the Stimulus check and before any write, where Filament prints an error naming `filament/filament` and exits with a failure.
A run without `--panels`, `--scaffold` included, writes no file of a panel.

## Divergences

### The steps keep Filament's names and take the console style and the options as arguments

`installAdminPanel()` and `installScaffolding()` are protected, as Filament's are, so the names are in place for a later promise; the class is `@internal`, so no subclass may override a step yet.
Each takes the `SymfonyStyle` and the options it reads as arguments, because a Symfony invokable command receives its options in `__invoke()` where Filament's steps read `$this->option()`, and each returns early when its own option is unset, as Filament's do; `installAdminPanel()` returns false when the panels' half failed, which that half reports, where Filament's throws `FailureCommandOutput`.
The panels' half is the `@internal` interface [`Contracts\InstallsPanels`](../../../packages/support/src/Commands/Contracts/InstallsPanels.php), which the command takes null-on-invalid, where Filament's support command calls the panel builder's `CanGeneratePanels` trait behind a `class_exists()` check: support cannot import a class of `sylament/panels`, which requires support, so the panels bundle provides the service.
[`Concerns\CanWriteProjectFiles`](../../../packages/support/src/Commands/Concerns/CanWriteProjectFiles.php) holds `writeFile()`, protected as `CanManipulateFiles`' is, and the import map require that reports a failed download as one error, which the command and the panels' half share; `writeFile()` takes the path relative to the project, the contents and the force flag, and skips an existing file without `--force`, where Filament's writes unconditionally after its caller's `checkForCollision()`.
The sync has no Filament counterpart and stays private, and it reads the installed packages through the `@internal` [`InstalledPackageReader`](../../../packages/support/src/Commands/InstalledPackageReader.php), a seam over `Composer\InstalledVersions` and `vendor/composer/installed.json` a test replaces with fixture packages; the checks read the same reader.

### `--scaffold` prints the stylesheet line and never edits a template

Filament's `--scaffold` copies a layout and a Tailwind entry into the application and `--notifications` edits that layout.
Sylament's stylesheet is precompiled and its notifications render through the application's own templates, so `--scaffold` only checks `templates/base.html.twig` for a `sylament_styles(` call and prints the line to add before the application's own stylesheets when it finds none; it never edits a template, and `--notifications` is not ported.
An empty template is one without the call, so the line is printed for it.
`--scaffold` writes no file of a panel: the panel entry, its `sylament` entrypoint and the panels' route import are the panels' half's, which only `--panels` runs, so an application without a panel holds none of them, and its first panel comes from `sylament:install --panels`, which writes them, where [`make:sylament-panel`](../panels/makers.md#make-panel-fails-where-install-skips) writes only a provider.

### Nothing is published, so nothing is upgraded, ignored or starred

Filament adds `filament:upgrade` to Composer's `post-autoload-dump` and its published asset directories to `.gitignore`, because it copies compiled assets into `public/`.
Sylament's assets reach the application through AssetMapper's bundle paths, so there is nothing to republish after an update and nothing to ignore; what an update can change is the libraries and controllers the packages declare, which Flex syncs on `composer update` and an application without Flex syncs by running this command again ([semantics](#the-sync-writes-what-flexs-would-for-an-application-without-flex)).
The prompt to star the repository and the `install:filament` alias are not ported either.
