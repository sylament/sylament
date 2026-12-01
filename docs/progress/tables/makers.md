---
description: The make:sylament-column maker on MakerBundle, which writes a table column class and its Twig template where the application's PSR-4 map and templates directory say.
ports:
  - vendor/filament/tables/src/Commands/MakeColumnCommand.php
  - vendor/filament/tables/src/Commands/FileGenerators/ColumnClassGenerator.php
owns:
  - packages/tables/src/Commands/Column.stub
  - packages/tables/src/Commands/ColumnTemplate.stub
  - packages/tables/src/Commands/MakeColumnCommand.php
---
# The column maker (tables)

`make:sylament-column <name>` is the counterpart of Filament's `make:filament-table-column`, a [MakerBundle](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html) maker registered only in a kernel that runs MakerBundle.
It is `@internal`, as the other makers are, and is a subclass of [support's `MakeViewComponentCommand`](../support/makers.md#a-view-component-maker-names-six-things-and-the-base-does-the-rest) that names the column's namespace, its two stubs and the line it prints at the end.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`make:sylament-column <name>`](../../../packages/tables/src/Commands/MakeColumnCommand.php): the column class in `App\Sylament\Tables\Columns` and its template, with a name that may hold a sub-namespace | [`MakeColumnCommand.php`](../../../vendor/filament/tables/src/Commands/MakeColumnCommand.php), [`ColumnClassGenerator.php`](../../../vendor/filament/tables/src/Commands/FileGenerators/ColumnClassGenerator.php) | done | — | [semantics](#a-column-is-a-class-and-a-template-that-prints-its-state) |
| The registration behind `hasKernelBundle()` | no counterpart: Filament registers its commands unconditionally | done | — | [semantics](#the-maker-registers-only-in-a-kernel-that-runs-makerbundle) |
| `--force` and the collision check | `--force` and `checkForCollision()` | done | — | [diverges](../support/makers.md#the-collision-check-throws-where-filaments-asks-to-overwrite) |
| `--embedded-view` / `-E` | the same option | skipped | — | [diverges](#the-maker-always-writes-a-separate-template) |
| _rest not audited yet_ | — | — | — | — |

## Semantics

### A column is a class and a template that prints its state

The class lands in `<root namespace>\Sylament\Tables\Columns`, mirroring Filament's `App\Filament\Tables\Columns`, at the path Composer's PSR-4 map gives, and extends [`Column`](column.md).
Its `protected string $template` names the Twig template `sylament/tables/columns/<kebab>.html.twig`, written under `twig.default_path` and never under `templates/components/`, which ux-twig-component autodiscovers; a sub-namespace (`Admin\Shout`) puts both below it.
The template is Filament's `ColumnView.stub` in Twig: a `<div>` carrying the column's extra attributes and its state.
A backed enum prints its value, a pure enum its name and a date its date and time, never the object, which Twig cannot convert to a string; any other state prints as it is, so an array or an object with no string form is the first thing to edit.
`Column` has no state formatting of its own, which only [`TextColumn`](text-column.md) composes, so the template prints `component.getState` rather than a formatted one.
The command prints what to do next: add `ShoutColumn::make('<property>')` to a table's columns, then shape the cell in the template.
The class is a service only when the application's own `App\` glob registers it, which a Symfony application's `services.yaml` does for `src/`; the maker edits no configuration.

### The maker registers only in a kernel that runs MakerBundle

`SylamentTablesBundle::loadExtension()` registers `sylament_tables.make_column_command` with its class, `%twig.default_path%` and the `maker.command` tag only when [`hasKernelBundle()`](../support/support-bundle.md#a-class-that-extends-an-optional-bundles-class-is-registered-only-when-the-kernel-runs-that-bundle) finds `MakerBundle` in the kernel.
`symfony/maker-bundle` is a `suggest` of tables; the guard is in [dependencies.md](../../internals/dependencies.md#the-guarded-optionals-and-their-pins), and the bundle's test pins it with and without MakerBundle in `kernel.bundles`.

## Divergences

### The maker always writes a separate template

Filament's `--embedded-view` writes the column's HTML into a `toEmbeddedHtml()` method instead of a Blade view.
No Twig counterpart of an embedded view exists, since a column renders from its `$template`, so the class and the template are always two files.
