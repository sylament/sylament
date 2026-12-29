---
description: The panels' half of sylament:install --panels, which writes the panel entry and its importmap entrypoint, the panels' route import and the first panel provider, and generatePanel(), which make:sylament-panel shares.
ports:
  - vendor/filament/support/src/Commands/Concerns/CanGeneratePanels.php
  - vendor/filament/filament/src/Commands/FileGenerators/PanelProviderClassGenerator.php
owns:
  - packages/panels/src/Commands/PanelInstaller.php
---
# The panel installer (panels)

[`Commands\PanelInstaller`](../../../packages/panels/src/Commands/PanelInstaller.php) is what [`sylament:install --panels`](../support/install-command.md) runs after its import map sync: it writes `assets/sylament.js`, declares it as the `sylament` entrypoint, writes `config/routes/sylament_panels.yaml` and the provider of the panel it asks for.
It writes only what is missing, and overwrites a file it writes only under `--force`.
The class is `@internal`; the command's name and options are support's.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| The panels' half of `sylament:install --panels`, files written only when missing and again under `--force` | `installAdminPanel()` | done | — | [semantics](#a-second-run-skips-every-file-it-wrote-and-only---force-overwrites) · [diverges](#the-panels-half-sits-in-panels-and-support-reaches-it-through-an-interface) |
| `assets/sylament.js` and its `sylament` entrypoint in `importmap.php` | no counterpart: Filament publishes its own compiled scripts | done | — | [semantics](#the-entrypoint-is-declared-through-importmaprequires-writer) |
| `config/routes/sylament_panels.yaml` | no counterpart: a Laravel package registers its own routes | done | — | [semantics](#only---panels-writes-the-panel-entry-and-the-route-import) |
| `--panels`: a provider for the panel id it asks for | `installAdminPanel()`, `CanGeneratePanels::generatePanel()` and `PanelProviderClassGenerator` | done | — | [semantics](#a-rerun-of---panels-asks-for-the-id-before-it-looks-for-the-provider) · [diverges](#the-panel-provider-is-written-from-a-stub-into-srcpanels-and-an-existing-one-is-skipped) · [diverges](../support/install-command.md#the-steps-keep-filaments-names-and-take-the-console-style-and-the-options-as-arguments) |
| The discovery calls of the generated provider, one directory pair per panel under `src/Sylament/` | the provider's `discoverResources()` and `discoverPages()` lines | done | — | [semantics](#the-provider-discovers-one-directory-pair-per-panel-under-srcsylament) |
| `generatePanel()`'s fail mode and the refused `Resources` and `Pages` ids | no counterpart: Filament's maker confirms an overwrite on a collision and fails on a no | done | — | [semantics](#a-provider-that-exists-fails-in-fail-mode-and-two-ids-are-refused-beside-the-default-panel) |

## Semantics

### A second run skips every file it wrote, and only `--force` overwrites

Every file the panels' half writes is skipped when it exists, and the `sylament` entrypoint is skipped when `importmap.php` already declares it as an entrypoint, so a second run of `sylament:install --panels` says what it skipped and changes no file it wrote.
`--force` writes each file again and declares the entrypoint again, from what the half would write for the application as it stands when it runs, and says `Overwrote` for a file it replaced where it says `Created` for a new one.
An edited entry, route import or provider therefore gets the half's content back.

### The entrypoint is declared through `importmap:require`'s writer

`assets/sylament.js` holds `import './stimulus_bootstrap.js';`, and the command declares it with `ImportMapManager::require()`, the public writer `importmap:require` calls, as `'sylament' => ['path' => './assets/sylament.js', 'entrypoint' => true]`.
That writer regenerates the whole `importmap.php` from its entries, dropping hand formatting and comments, and downloads any remote package the file lists that is not downloaded yet, so the command's output says both whenever it declares the entry.
An entry of that name without `'entrypoint' => true`, which [`ImportmapEntrypointCheck`](panel-checks.md#a-panels-entrypoint-must-be-an-entrypoint-of-importmapphp-that-resolves-to-an-asset) reports, is declared again, since a panel cannot load it, so the check's repair, `sylament:install --panels`, repairs it; the repair says to answer with the ID of a panel the application has, because the command asks for an ID and writes the provider of any new one, `admin` under `--no-interaction`; an entrypoint at a path of the application's own stays.
A download that fails there, on a first run or under `--force`, ends the command with the sync's one error ([semantics](../support/install-command.md#a-library-that-cannot-be-resolved-or-downloaded-ends-the-command-with-one-error)), before the route import and the provider are written.

### Only `--panels` writes the panel entry and the route import

The half writes `config/routes/sylament_panels.yaml`, which imports the `sylament_panels.route_loader` service, after the entrypoint and before the provider, and it runs only under `--panels`, after the import map sync, so a sync that fails writes no file of a panel.
A run without `--panels`, `--scaffold` included, writes neither the entry nor the route import, so an application that installs without a panel and adds its first panel later runs `sylament:install --panels`, which writes both, where `make:sylament-panel` writes only a provider ([diverges](makers.md#make-panel-fails-where-install-skips)); `ImportmapEntrypointCheck` reports a panel whose entrypoint is missing, with that command as its repair.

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

### The panels' half sits in panels, and support reaches it through an interface

Filament's `CanGeneratePanels` sits in its support package and imports the panel builder's classes behind the install command's `class_exists()` check; support here cannot import a class of `sylament/panels`, which requires support, so [`PanelInstaller`](../../../packages/panels/src/Commands/PanelInstaller.php) implements support's `@internal` `Contracts\InstallsPanels`, and the panels bundle aliases the interface to it, which the install command takes null-on-invalid ([semantics](../support/install-command.md#--panels-runs-the-panels-half-and-throws-naming-sylamentpanels-without-it)).
`generatePanel()` is public, as Filament's is, and sits on that service rather than in a `CanGeneratePanels` trait, because its one other caller, [`make:sylament-panel`](makers.md#make-panel-fails-where-install-skips), reaches it through the registered service, with the fail mode on.
`generatePanel()` is `generatePanel(SymfonyStyle $io, ?string $id = null, string $defaultId = '', bool $isForced = false, bool $failIfExists = false)`: the style comes first, and Filament's `$placeholderId` is dropped, because a Symfony question has no placeholder.
The half writes through support's `Concerns\CanWriteProjectFiles`, as the install command does, and its entrypoint declaration has no Filament counterpart and stays private.

### The panel provider is written from a stub into `src/Panels/`, and an existing one is skipped

`--panels` asks for the panel id (default `admin`, a letter followed by letters, digits, dashes and underscores, the pattern anchored with `\z` so an id that ends in a line break is refused), asking again after an answer that is no id, lowercases its first letter as Filament's `Str::lcfirst()` does, and writes `src/Panels/<Id>PanelProvider.php` in the `App\Panels` namespace, Symfony's default application namespace, where Filament writes `app/Providers/Filament/` in the application's own.
The class comes from [`PanelProvider.stub`](../../../packages/panels/stubs/PanelProvider.stub), in the package's `stubs/` directory as in Filament, with the id as its path, `Color::Plum` as its primary palette where Filament's names Amber, as the panel's default does ([diverges](../support/color-manager.md#primary-defaults-to-plum-where-filament-uses-amber)), and the `Dashboard` page, and the [discovery calls](#the-provider-discovers-one-directory-pair-per-panel-under-srcsylament).
The widget calls and `middleware()` of Filament's generated provider are not ported, and its `authMiddleware()` has no counterpart, since [a firewall authenticates](authentication.md#a-firewall-authenticates-keeps-the-session-and-saves-the-target-path).
The class calls no `login()`, which Filament's calls for a default panel, because a panel with `login()` [throws without SecurityBundle](authentication.md#login-without-securitybundle-throws-where-the-panel-is-read), which `sylament/panels` only suggests, and signs in through a firewall that the application configures and the install command never writes.
It is marked `->default()` when no other registered panel is the default, where Filament's is marked only when the application has no panel at all: a provider `--force` regenerates over the application's only panel keeps `->default()`, where Filament's comes out without it and the next request fails with `NoDefaultPanelSetException`.
An id another provider already registers fails with a `RuntimeException` before the provider is written, because two panels under one id fail when the application next boots; the provider at the target path itself is not another provider, so `--force` regenerates it.
Nothing registers it: autoconfiguration tags every `PanelProvider` service, so the class is a panel once the application's `src/` is loaded as services, where Filament edits `bootstrap/providers.php`.
An existing provider is skipped where Filament asks to confirm an overwrite and fails on a no, so the command stays idempotent; [a caller that wants the failure](#a-provider-that-exists-fails-in-fail-mode-and-two-ids-are-refused-beside-the-default-panel) asks for it.
