---
description: The shared machinery every make:sylament-* maker builds on, the file writer with its collision check and PSR-4 paths, and the abstract maker of an application's own view component.
ports:
  - vendor/filament/support/src/Commands/Concerns/CanManipulateFiles.php
owns:
  - packages/support/src/Commands/
---
# Makers' shared machinery (support)

The `make:sylament-*` commands are [MakerBundle](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html) makers, one set per package that owns what they generate ([panels](../panels/makers.md); forms, tables, schemas and infolists for their component makers).
Support holds what two or more of them share: [`Concerns\CanManipulateFiles`](../../../packages/support/src/Commands/Concerns/CanManipulateFiles.php), the writer, and [`MakeViewComponentCommand`](../../../packages/support/src/Commands/MakeViewComponentCommand.php), the base of the four makers that generate a view component.
Both are `@internal`, with the command classes themselves, while the commands' names, arguments and options are Stable by row C7 of [stability.md](../../internals/stability.md#configuration-and-routing).
Only the part of MakerBundle that is not `@internal` is used: `MakerBundle` as the class a bundle looks for in the kernel, `AbstractMaker`, `InputConfiguration`, `ConsoleStyle`, `DependencyBuilder` as a signature type, `Generator::dumpFile()`, `writeChanges()`, `getRootDirectory()` and `getRootNamespace()`, and `RuntimeCommandException`.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`CanManipulateFiles`](../../../packages/support/src/Commands/Concerns/CanManipulateFiles.php): `checkForCollision()`, `writeFiles()` and the `--force` option | [`Commands/Concerns/CanManipulateFiles.php`](../../../vendor/filament/support/src/Commands/Concerns/CanManipulateFiles.php) | done | — | [semantics](#every-target-is-checked-before-any-is-written) · [diverges](#the-collision-check-throws-where-filaments-asks-to-overwrite) |
| `getClassPath()` and `getNamespaceDirectory()`, the PSR-4 path of a class and of a namespace, with `normalizePath()` and `getRelativePath()` | no counterpart: Filament builds `app_path()` strings; its [`normalizePath()` and `getRelativePath()`](../../../vendor/filament/support/src/Commands/Concerns/CanManipulateFiles.php) serve its Vite generators | done | — | [semantics](#a-class-goes-where-composers-psr-4-map-loads-it) |
| `renderStub()` and `renderUses()` | [`copyStubToApp()`](../../../vendor/filament/support/src/Commands/Concerns/CanManipulateFiles.php) | done | — | [diverges](#a-skeleton-is-a-stub-in-the-packages-stubs-directory-and-an-application-cannot-replace-it) |
| `getTemplateName()`, the Twig path of a class | no counterpart: Filament names a Blade view the same way | done | — | [semantics](#a-template-is-named-after-its-class-and-never-sits-under-components) |
| [`MakeViewComponentCommand`](../../../packages/support/src/Commands/MakeViewComponentCommand.php) | no counterpart: Filament's component makers repeat their flow | done | — | [semantics](#a-view-component-maker-names-six-things-and-the-base-does-the-rest) · [semantics](#a-name-php-cannot-declare-is-refused-before-anything-is-written) |
| `copyStubToApp()`'s application override under `stubs/filament/`, `reportSkippedColumns()` and `escapeCssString()` | the same file | skipped | — | [diverges](#a-skeleton-is-a-stub-in-the-packages-stubs-directory-and-an-application-cannot-replace-it) |

## Semantics

### Every target is checked before any is written

`writeFiles()` takes each absolute path and its contents, runs `checkForCollision()` over every path, and only then hands each file to `Generator::dumpFile()` and calls `writeChanges()`, so a maker that writes a class and its template leaves neither behind when one exists.
`Generator::dumpFile()` does no collision check of its own and overwrites, which is why the check lives here and why `--force` can exist at all: MakerBundle's `generateClass()` refuses an existing file and offers no such option.
A collision throws `RuntimeCommandException` with `<paths> already exist: run the command again with --force to overwrite them.` (`exists` and `it` for a single path), the paths relative to the project directory the generator roots, or absolute outside it.
MakerBundle's `execute()` always returns 0, so the exit code 1 comes from that exception through the console's error handling, and a test expects the exception.

### A class goes where Composer's PSR-4 map loads it

`getClassPath()` reads the registered Composer loaders, takes the longest PSR-4 prefix that covers the class and appends the rest of the name as a path, as MakerBundle does for a class it generates through the `@internal` file manager.
It throws `RuntimeCommandException` when no prefix covers the class, and never guesses `src/`, so an application that maps its namespace elsewhere gets its files there.
Composer's loaders answer a path repository's package as `<vendor>/composer/../../packages/<name>/src`, so `normalizePath()` collapses the dot segments as text: `realpath()` would follow a symlink such as `vendor/sylament/support` out of `vendor/`, and the path a maker prints, a collision message names and a theme imports would no longer be the one the application's own tools show.
A maker that has a better answer, a panel that discovers a directory, uses that instead ([panels](../panels/makers.md#a-resource-or-page-goes-where-the-panel-discovers-it-else-where-psr-4-maps-the-default-namespace)).

### A template is named after its class and never sits under `components/`

`getTemplateName()` takes the class's namespace below the root namespace and kebab-cases each segment, so `App\Sylament\Pages\Settings` is `sylament/pages/settings.html.twig`, under `twig.default_path`.
A class outside the root namespace is refused, since no path can be derived.
The template never sits under `templates/components/`, which ux-twig-component autodiscovers: a template there would register as an anonymous component and be rendered without the `component` variable a view component's template reads ([twig/templates.md](../../../.claude/rules/twig/templates.md)).

### A view component maker names six things and the base does the rest

A subclass of `MakeViewComponentCommand` names `getComponentNamespace()`, `getComponentKind()`, `getNameExample()`, `getClassStubPath()`, `getTemplateStubPath()` and `getNextSteps()`, and the base owns the argument, `--force`, the name check, the class and template paths, the collision check, the writes and the success message.
The `name` may hold a sub-namespace written with either slash (`Admin/Rating`, `Admin\Rating`), each segment a class name, a name ending at the end of the string so that a trailing newline is refused, and the class lands in `<root namespace>\<component namespace>\<segments>`.
A name PHP cannot declare beside the stub [is refused](#a-name-php-cannot-declare-is-refused-before-anything-is-written).
The stub placeholders are `{{ namespace }}`, `{{ class }}` and `{{ template }}`; the template stub takes none.
The constructor takes the templates directory, so a subclass is registered with `twig.default_path` and a test with a directory of its own.

### A name PHP cannot declare is refused before anything is written

A class named as one the stub imports, the base it extends among them, or by a reserved word is a fatal error in the application that loads it, its console included, so the run could not even be repeated with `--force`.
`MakeViewComponentCommand` refuses such a name, whatever its case and sub-namespace, reading the imports from the stub and the reserved words from MakerBundle's `Validator::validateClassName()`, `mixed` and `never` added, and suggests another name.

## Divergences

### The collision check throws where Filament's asks to overwrite

Filament's `checkForCollision()` asks "already exists, do you want to overwrite it?" per file, skips the question when it runs unit tests, and writes the files it has not refused.
Ours throws before the first write and offers `--force`, because MakerBundle's commands are not built around a prompt per file and a maker that needs a prompt in a script would hang.
`--force` is Filament's `-F` shortcut too.

### A skeleton is a stub in the package's stubs directory, and an application cannot replace it

MakerBundle's skeletons are `.tpl.php` files read by its `generateClass()`; a `.tpl.php` under `src/` fails PHPStan, which analyzes it, and `generateClass()` resolves its paths through `@internal` classes and offers no `--force`.
A maker's skeleton is therefore a `.stub` in its package's `stubs/` directory, where Filament keeps its own, read by `renderStub()` and filled with `strtr()` on `{{ name }}` placeholders, the way [`PanelProvider.stub`](../../../packages/panels/stubs/PanelProvider.stub) is.
Filament lets an application put its own stub under `stubs/filament/` and the maker reads it first; nothing here does, since no application has asked for it and a stub's placeholders are not a promise.
`escapeCssString()` and `reportSkippedColumns()` serve Filament's Vite and column generators and have no use here, and its `normalizePath()` and `getRelativePath()` are ported for the paths a maker prints and writes into a theme.
