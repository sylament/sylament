---
description: The make:sylament-entry maker on MakerBundle, which writes an infolist entry class and its Twig template where the application's PSR-4 map and templates directory say.
ports:
  - vendor/filament/infolists/src/Commands/MakeEntryCommand.php
  - vendor/filament/infolists/src/Commands/FileGenerators/EntryClassGenerator.php
owns:
  - packages/infolists/src/Commands/MakeEntryCommand.php
---
# The entry maker (infolists)

`make:sylament-entry <name>` is the counterpart of Filament's `make:filament-infolist-entry`, a [MakerBundle](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html) maker registered only in a kernel that runs MakerBundle.
It is `@internal`, as the other makers are, and is a subclass of [support's `MakeViewComponentCommand`](../support/makers.md#a-view-component-maker-names-six-things-and-the-base-does-the-rest) that names the entry's namespace, its two stubs and the line it prints at the end.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`make:sylament-entry <name>`](../../../packages/infolists/src/Commands/MakeEntryCommand.php): the entry class in `App\Sylament\Infolists\Components` and its template, with a name that may hold a sub-namespace | [`MakeEntryCommand.php`](../../../vendor/filament/infolists/src/Commands/MakeEntryCommand.php), [`EntryClassGenerator.php`](../../../vendor/filament/infolists/src/Commands/FileGenerators/EntryClassGenerator.php) | done | — | [semantics](#an-entry-is-a-class-and-a-template-that-draws-its-wrapper) · [diverges](#the-maker-takes-no-alias-and-no-location-question) |
| The registration behind `hasKernelBundle()` | no counterpart: Filament registers its commands unconditionally | done | — | [semantics](#the-maker-registers-only-in-a-kernel-that-runs-makerbundle) |
| `--force` and the collision check | `--force` and `checkForCollision()` | done | — | [diverges](../support/makers.md#the-collision-check-throws-where-filaments-asks-to-overwrite) |

## Semantics

### An entry is a class and a template that draws its wrapper

The class lands in `<root namespace>\Sylament\Infolists\Components`, mirroring Filament's `App\Filament\Infolists\Components`, at the path Composer's PSR-4 map gives, and extends [`Entry`](entry.md).
Its `protected string $template` names the Twig template `sylament/infolists/components/<kebab>.html.twig`, written under `twig.default_path` and never under `templates/components/`, which ux-twig-component autodiscovers; a sub-namespace (`Admin\Shout`) puts both below it.
The template is Filament's `EntryView.stub` in Twig: the [entry wrapper](entry.md#the-label-column-is-drawn-only-when-it-holds-something) around a `<div>` carrying the entry's extra attributes and its state.
An array prints as JSON, or a line that says JSON cannot hold it, a backed enum its value, a pure enum its name and a date its date and time; a collection at the entry's path reaches the template as the list of its items, and any other object with no string form is the first thing to edit.
The command prints what to do next: add `ShoutEntry::make('<property>')` to an infolist's components, then shape what it shows in the template.
The class is a service only when the application's own `App\` glob registers it, which a Symfony application's `services.yaml` does for `src/`; the maker edits no configuration.

### The maker registers only in a kernel that runs MakerBundle

`SylamentInfolistsBundle::loadExtension()` registers `sylament_infolists.make_entry_command` with its class, `%twig.default_path%` and the `maker.command` tag only when [`hasKernelBundle()`](../support/support-bundle.md#a-class-that-extends-an-optional-bundles-class-is-registered-only-when-the-kernel-runs-that-bundle) finds `MakerBundle` in the kernel.
`symfony/maker-bundle` is a `suggest` of infolists; the guard is in [dependencies.md](../../internals/dependencies.md#the-guarded-optionals-and-their-pins), and the bundle's test pins it with and without MakerBundle in `kernel.bundles`.

## Divergences

### The maker takes no alias and no location question

Filament's command answers to six aliases and asks where the class and its view go when several locations exist.
The port has the one name, takes the class name as a required argument and writes both files to the places above, as the other view component makers do.
