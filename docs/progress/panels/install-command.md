---
description: The sylament:install console command, which prepares an application's panel entry, panel routes and first panel provider, and checks what other recipes own.
ports:
  - vendor/filament/support/src/Commands/InstallCommand.php
  - vendor/filament/support/src/Commands/Concerns/CanGeneratePanels.php
  - vendor/filament/filament/src/Commands/FileGenerators/PanelProviderClassGenerator.php
owns:
  - packages/panels/src/Commands/
---
# The install command (panels)

[`Commands\InstallCommand`](../../../packages/panels/src/Commands/InstallCommand.php) is `bin/console sylament:install [--panels] [--scaffold] [--force]`, the counterpart of Filament's `filament:install`, and prepares a first install until a Flex recipe does.
It writes only what is missing, so a second run changes nothing, and it overwrites a file it writes only under `--force`.
It and its class are Internal: no row of [stability.md](../../internals/stability.md) lists a console command yet, so the name may change until the tooling rows do.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| `sylament:install`, idempotent, with `--force` | `filament:install` and its `--force` | done | — | [semantics](#a-second-run-changes-nothing-and-only---force-overwrites) |
| The Stimulus check: `assets/stimulus_bootstrap.js` and the `@symfony/stimulus-bundle` import map entry | no counterpart | done | — | [semantics](#a-missing-stimulus-setup-fails-before-anything-is-written) |
| `assets/sylament.js` and its `sylament` entrypoint in `importmap.php` | no counterpart: Filament publishes its own compiled scripts | done | — | [semantics](#the-entrypoint-is-declared-through-importmaprequires-writer) |
| `config/routes/sylament_panels.yaml`, and the warning for a missing live-component route | no counterpart: a Laravel package registers its own routes | done | — | [semantics](#the-command-checks-what-other-recipes-own-and-warns-instead-of-writing-it) |
| The warning for a stale stylesheet `autoimport` in `assets/controllers.json` | no counterpart | done | — | [semantics](#the-command-checks-what-other-recipes-own-and-warns-instead-of-writing-it) |
| `--panels`: a provider for the panel id it asks for | `installAdminPanel()`, `CanGeneratePanels::generatePanel()` and `PanelProviderClassGenerator` | done | — | [diverges](#the-panel-provider-is-written-from-a-stub-into-srcpanels-and-an-existing-one-is-skipped) · [diverges](#the-steps-keep-filaments-names-and-take-the-console-style-and-the-options-as-arguments) |
| `--scaffold`: the `sylament_styles()` line a base template lacks | `installScaffolding()` | done | — | [diverges](#--scaffold-prints-the-stylesheet-line-and-never-edits-a-template) · [diverges](#the-steps-keep-filaments-names-and-take-the-console-style-and-the-options-as-arguments) |
| `--notifications` | the option and the layout edit it makes | skipped | — | [diverges](#--scaffold-prints-the-stylesheet-line-and-never-edits-a-template) |
| `installUpgradeCommand()` and the `UpgradeCommand` call | the same | skipped | — | [diverges](#nothing-is-published-so-nothing-is-upgraded-ignored-or-starred) |
| `ignorePublishedAssets()` | the same | skipped | — | [diverges](#nothing-is-published-so-nothing-is-upgraded-ignored-or-starred) |
| `askToStar()` and the `install:filament` alias | the same | skipped | — | [diverges](#nothing-is-published-so-nothing-is-upgraded-ignored-or-starred) |

## Semantics

### A second run changes nothing, and only `--force` overwrites

Every file the command writes is skipped when it exists, and the `sylament` entrypoint is skipped when `importmap.php` already declares it, so a second run leaves every byte of the project as it found it and says what it skipped.
`--force` (`-F`, Filament's shortcut) writes each file again and declares the entrypoint again, from what the command would write for the application as it stands when it runs, and says `Overwrote` for a file it replaced where it says `Created` for a new one.
An edited entry, route import or provider therefore gets the command's content back.

### A missing Stimulus setup fails before anything is written

The command fails, naming each missing piece, when `assets/stimulus_bootstrap.js` or the `@symfony/stimulus-bundle` entry of `importmap.php` is missing, both of which StimulusBundle's recipe creates.
It advises the recipe once, as `composer recipes:install symfony/stimulus-bundle --force`, and says that `--force` rewrites every file the recipe owns, `assets/controllers.json` included, so the application reviews `git diff` and restores its own edits; Flex then re-adds every package's controllers to that file, so what is lost is local edits, not controllers.
The missing live-component route's warning gives UX LiveComponent's recipe the same caveat.
It checks both before it writes anything, because without them a panel page still renders, with every controller dead and only a warning in the `asset_mapper` log channel ([panel.md](panel.md#a-panel-page-loads-the-panels-own-entries-never-the-applications-app)).

### The entrypoint is declared through `importmap:require`'s writer

`assets/sylament.js` holds `import './stimulus_bootstrap.js';`, and the command declares it with `ImportMapManager::require()`, the public writer `importmap:require` calls, as `'sylament' => ['path' => './assets/sylament.js', 'entrypoint' => true]`.
That writer regenerates the whole `importmap.php` from its entries, dropping hand formatting and comments, and downloads any remote package the file lists that is not downloaded yet, so the command's output says both whenever it declares the entry.

### The command checks what other recipes own and warns instead of writing it

It writes `config/routes/sylament_panels.yaml`, which imports the `sylament_panels.route_loader` service, and warns when the router loads no `ux_live_component` route, because UX LiveComponent's recipe owns `config/routes/ux_live_component.yaml` and every live request of a panel page needs it.
It warns when the application's `assets/controllers.json` still autoimports `@sylament/support/styles/index.css`, because StimulusBundle reads the application's copy only, so the line survives the package's own removal and loads the sheet a second time beside `sylament_styles()`.
An empty or whitespace-only `assets/controllers.json` reads as one that autoimports nothing, so the command passes over it silently; any other content that is no JSON fails with a `RuntimeException` naming the file and carrying the decoder's message, after the entry and the route import are written.

## Divergences

### The steps keep Filament's names and take the console style and the options as arguments

`installAdminPanel()` and `installScaffolding()` are protected and `generatePanel()` is public, as Filament's are, and `writeFile()` is protected, as `CanManipulateFiles`' is, so the names are in place for a later promise; the class is `@internal`, so no subclass may override a step yet.
Each takes the `SymfonyStyle` and the options it reads as arguments, because a Symfony invokable command receives its options in `__invoke()` where Filament's steps read `$this->option()`, and `installAdminPanel()` and `installScaffolding()` each return early when their own option is unset, as Filament's do.
`generatePanel()` is `generatePanel(SymfonyStyle $io, ?string $id = null, string $defaultId = '', bool $isForced = false)`: the style comes first, and Filament's `$placeholderId` is dropped, because a Symfony question has no placeholder.
It sits on the command itself rather than in a `CanGeneratePanels` trait, since no second command generates a panel yet.
`writeFile()` takes the path relative to the project, the contents and the force flag, and skips an existing file without `--force`, where Filament's writes unconditionally after its caller's `checkForCollision()`.
The Stimulus check, the entrypoint declaration, the live-component route check and the stale autoimport check have no Filament counterpart and stay private.

### The panel provider is written from a stub into `src/Panels/`, and an existing one is skipped

`--panels` asks for the panel id (default `admin`, a letter followed by letters, digits, dashes and underscores), asking again after an answer that is no id, lowercases its first letter as Filament's `Str::lcfirst()` does, and writes `src/Panels/<Id>PanelProvider.php` in the `App\Panels` namespace, Symfony's default application namespace, where Filament writes `app/Providers/Filament/` in the application's own.
The class comes from [`PanelProvider.stub`](../../../packages/panels/src/Commands/PanelProvider.stub), beside the command that reads it, with the id as its path, Filament's amber primary palette and the `Dashboard` page; the login, the discovery calls, the widgets and the middleware of Filament's generated provider have no Sylament counterpart yet.
It is marked `->default()` when no other registered panel is the default, where Filament's is marked only when the application has no panel at all: a provider `--force` regenerates over the application's only panel keeps `->default()`, where Filament's comes out without it and the next request fails with `NoDefaultPanelSetException`.
An id another provider already registers fails with a `RuntimeException` before the provider is written, because two panels under one id fail when the application next boots; the provider at the target path itself is not another provider, so `--force` regenerates it.
Nothing registers it: autoconfiguration tags every `PanelProvider` service, so the class is a panel once the application's `src/` is loaded as services, where Filament edits `bootstrap/providers.php`.
An existing provider is skipped where Filament fails on the collision, so the command stays idempotent.

### `--scaffold` prints the stylesheet line and never edits a template

Filament's `--scaffold` copies a layout and a Tailwind entry into the application and `--notifications` edits that layout.
Sylament's stylesheet is precompiled and its notifications render through the application's own templates, so `--scaffold` only checks `templates/base.html.twig` for a `sylament_styles(` call and prints the line to add before the application's own stylesheets when it finds none; it never edits a template, and `--notifications` is not ported.
An empty template is one without the call, so the line is printed for it.

### Nothing is published, so nothing is upgraded, ignored or starred

Filament adds `filament:upgrade` to Composer's `post-autoload-dump` and its published asset directories to `.gitignore`, because it copies compiled assets into `public/`.
Sylament's assets reach the application through AssetMapper's bundle paths, so there is nothing to republish after an update and nothing to ignore.
The prompt to star the repository and the `install:filament` alias are not ported either.
