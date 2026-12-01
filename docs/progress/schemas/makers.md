---
description: The make:sylament-component maker on MakerBundle, which writes a schema component class with its own make() and its Twig template where the application's PSR-4 map and templates directory say.
ports:
  - vendor/filament/schemas/src/Commands/MakeComponentCommand.php
  - vendor/filament/schemas/src/Commands/FileGenerators/ComponentClassGenerator.php
owns:
  - packages/schemas/src/Commands/Component.stub
  - packages/schemas/src/Commands/ComponentTemplate.stub
  - packages/schemas/src/Commands/MakeComponentCommand.php
---
# The component maker (schemas)

`make:sylament-component <name>` is the counterpart of Filament's `make:filament-schema-component`, a [MakerBundle](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html) maker registered only in a kernel that runs MakerBundle.
It is `@internal`, as the other makers are, and is a subclass of [support's `MakeViewComponentCommand`](../support/makers.md#a-view-component-maker-names-six-things-and-the-base-does-the-rest) that names the component's namespace, its two stubs and the line it prints at the end.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`make:sylament-component <name>`](../../../packages/schemas/src/Commands/MakeComponentCommand.php): the component class in `App\Sylament\Schemas\Components` and its template, with a name that may hold a sub-namespace | [`MakeComponentCommand.php`](../../../vendor/filament/schemas/src/Commands/MakeComponentCommand.php), [`ComponentClassGenerator.php`](../../../vendor/filament/schemas/src/Commands/FileGenerators/ComponentClassGenerator.php) | done | — | [semantics](#a-component-writes-its-own-make-and-renders-its-child-schema) |
| The registration behind `hasKernelBundle()` | no counterpart: Filament registers its commands unconditionally | done | — | [semantics](#the-maker-registers-only-in-a-kernel-that-runs-makerbundle) |
| `--force` and the collision check | `--force` and `checkForCollision()` | done | — | [diverges](../support/makers.md#the-collision-check-throws-where-filaments-asks-to-overwrite) |
| `--js`, `--react`, `--vue`, `--svelte`, `--typescript`, `--ts`, `--pm`, `--skip-install`, `--skip-build` and the renderer stubs | the same options and [`stubs/`](../../../vendor/filament/schemas/stubs) | skipped | — | [diverges](#the-maker-writes-no-javascript-renderer-and-installs-nothing) |
| _rest not audited yet_ | — | — | — | — |

## Semantics

### A component writes its own make and renders its child schema

The class lands in `<root namespace>\Sylament\Schemas\Components`, mirroring Filament's `App\Filament\Schemas\Components`, at the path Composer's PSR-4 map gives, and extends [`Component`](component.md).
Its `protected string $template` names the Twig template `sylament/schemas/components/<kebab>.html.twig`, written under `twig.default_path` and never under `templates/components/`, which ux-twig-component autodiscovers; a sub-namespace (`Admin\Banner`) puts both below it.
`Component` has no `make()`, where Filament's has one, so the class writes its own: it builds the instance through `newInstance()`, which hands the container's services to a component, and calls `configure()`.
The template renders the component's extra attributes and id, and its child schema through `sy_render_component`, so `InlineSection::make()->components([...])` renders its children inside it.
The command prints what to do next: add `InlineSection::make()->components([...])` to a schema, then shape the markup in the template.
The class is a service only when the application's own `App\` glob registers it, which a Symfony application's `services.yaml` does for `src/`; the maker edits no configuration.

### The maker registers only in a kernel that runs MakerBundle

`SylamentSchemasBundle::loadExtension()` registers `sylament_schemas.make_component_command` with its class, `%twig.default_path%` and the `maker.command` tag only when [`hasKernelBundle()`](../support/support-bundle.md#a-class-that-extends-an-optional-bundles-class-is-registered-only-when-the-kernel-runs-that-bundle) finds `MakerBundle` in the kernel.
`symfony/maker-bundle` is a `suggest` of schemas; the guard is in [dependencies.md](../../internals/dependencies.md#the-guarded-optionals-and-their-pins), and the bundle's test pins it with and without MakerBundle in `kernel.bundles`.

## Divergences

### The maker writes no JavaScript renderer and installs nothing

Filament's `make:filament-schema-component` also generates a framework-free, React, Vue or Svelte renderer (`--js`, `--react`, `--vue`, `--svelte`, with `--typescript` or `--ts`), installs its dependencies with the package manager (`--pm`, `--skip-install`) and offers to build (`--skip-build`).
None of these exists here: a component is rendered by its Twig template, the package's assets are Stimulus controllers built by the workspace, and no component renders on the client from a JavaScript renderer.
The maker runs no package manager and no build.
