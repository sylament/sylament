---
description: The make:sylament-field maker on MakerBundle, which writes a form field class and its Twig template where the application's PSR-4 map and templates directory say.
ports:
  - vendor/filament/forms/src/Commands/MakeFieldCommand.php
  - vendor/filament/forms/src/Commands/FileGenerators/FieldClassGenerator.php
owns:
  - packages/forms/src/Commands/Field.stub
  - packages/forms/src/Commands/FieldTemplate.stub
  - packages/forms/src/Commands/MakeFieldCommand.php
---
# The field maker (forms)

`make:sylament-field <name>` is the counterpart of Filament's `make:filament-form-field`, a [MakerBundle](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html) maker registered only in a kernel that runs MakerBundle.
It is `@internal`, as the other makers are, and is a subclass of [support's `MakeViewComponentCommand`](../support/makers.md#a-view-component-maker-names-six-things-and-the-base-does-the-rest) that names the field's namespace, its two stubs and the line it prints at the end.
The panel makers, the file writer and the guard are in [panels' makers.md](../panels/makers.md) and [support's makers.md](../support/makers.md).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`make:sylament-field <name>`](../../../packages/forms/src/Commands/MakeFieldCommand.php): the field class in `App\Sylament\Forms\Components` and its template, with a name that may hold a sub-namespace | [`MakeFieldCommand.php`](../../../vendor/filament/forms/src/Commands/MakeFieldCommand.php), [`FieldClassGenerator.php`](../../../vendor/filament/forms/src/Commands/FileGenerators/FieldClassGenerator.php) | done | — | [semantics](#a-field-is-a-class-and-a-template-named-after-its-namespace) |
| The registration behind `hasKernelBundle()` | no counterpart: Filament registers its commands unconditionally | done | — | [semantics](#the-maker-registers-only-in-a-kernel-that-runs-makerbundle) |
| `--force` and the collision check | `--force` and `checkForCollision()` | done | — | [diverges](../support/makers.md#the-collision-check-throws-where-filaments-asks-to-overwrite) |
| `--js`, `--react`, `--vue`, `--svelte`, `--typescript`, `--ts`, `--pm`, `--skip-install`, `--skip-build` and the renderer stubs | the same options and [`stubs/`](../../../vendor/filament/forms/stubs) | skipped | — | [diverges](#the-maker-writes-no-javascript-renderer-and-installs-nothing) |
| _rest not audited yet_ | — | — | — | — |

## Semantics

### A field is a class and a template named after its namespace

The class lands in `<root namespace>\Sylament\Forms\Components`, mirroring Filament's `App\Filament\Forms\Components`, at the path Composer's PSR-4 map gives, and extends [`Field`](field.md).
Its `protected string $template` names the Twig template `sylament/forms/components/<kebab>.html.twig`, written under `twig.default_path` and never under `templates/components/`, which ux-twig-component autodiscovers.
A name with a sub-namespace (`Admin\Rating`) puts both below it, so the class is `…\Components\Admin\Rating` and the template `sylament/forms/components/admin/rating.html.twig`.
The template wraps itself in the field wrapper the field names (`component.getFieldWrapperView`) and binds `data-model` as the shipped fields do, so the value a user types reaches the field's state, and prints `component.getAccessibilityAttributes`, so a generated field associates its error and hint as every shipped field does; the input is a plain text `<input>` to edit.
The input renders `placeholder()` and `autofocus()`, which Filament's `FieldView.stub` leaves out, because the port's `Field` has `placeholder()`.
It spreads no `extraAttributes()`, which the field wrapper already carries.
The command prints what to do next: add `Rating::make('<property>')` to a form schema, then shape the input in the template.
The class is a service only when the application's own `App\` glob registers it, which a Symfony application's `services.yaml` does for `src/`; the maker edits no configuration.

### The maker registers only in a kernel that runs MakerBundle

`SylamentFormsBundle::loadExtension()` registers `sylament_forms.make_field_command` with its class, `%twig.default_path%` and the `maker.command` tag only when [`hasKernelBundle()`](../support/support-bundle.md#a-class-that-extends-an-optional-bundles-class-is-registered-only-when-the-kernel-runs-that-bundle) finds `MakerBundle` in the kernel.
`symfony/maker-bundle` is a `suggest` of forms; the guard is in [dependencies.md](../../internals/dependencies.md#the-guarded-optionals-and-their-pins), and the bundle's test pins it with and without MakerBundle in `kernel.bundles`.

## Divergences

### The maker writes no JavaScript renderer and installs nothing

Filament's `make:filament-form-field` also generates a framework-free, React, Vue or Svelte renderer (`--js`, `--react`, `--vue`, `--svelte`, with `--typescript`), installs its dependencies with the package manager (`--pm`, `--skip-install`) and offers to build (`--skip-build`).
None of these exists here: a field is rendered by its Twig template, the package's assets are Stimulus controllers built by the workspace, and no field renders on the client from a JavaScript renderer.
The maker runs no package manager and no build.
