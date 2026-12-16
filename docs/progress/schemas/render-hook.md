---
description: The RenderHook schema component, which renders a named render hook inside a schema, and the HasRenderHookScopes contract a host names its scopes through.
ports:
  - vendor/filament/schemas/src/Components/RenderHook.php
  - vendor/filament/schemas/src/Contracts/HasRenderHookScopes.php
owns:
  - packages/schemas/src/Components/RenderHook.php
  - packages/schemas/src/Contracts/HasRenderHookScopes.php
  - packages/schemas/templates/partials/RenderHook/
---
# RenderHook (schemas)

[`Sylament\Schemas\Components\RenderHook`](../../../packages/schemas/src/Components/RenderHook.php) extends the schemas [`Component`](component.md) and renders the hooks registered under its name, through support's [`ViewManager`](../support/view-manager.md), wherever it sits in a schema.
[`Sylament\Schemas\Contracts\HasRenderHookScopes`](../../../packages/schemas/src/Contracts/HasRenderHookScopes.php) is the contract a host implements to name the scopes its hooks render for, as Filament's pages and relation managers do.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`make(string $name, string\|array\|null $scopes = null)`](../../../packages/schemas/src/Components/RenderHook.php) | [`RenderHook::make()`](../../../vendor/filament/schemas/src/Components/RenderHook.php) | done | — | [diverges](#make-builds-through-newinstance-not-a-constructor) |
| [`name()` / `getName()`, `scopes()` / `getScopes()`](../../../packages/schemas/src/Components/RenderHook.php) | [`Components/RenderHook.php`](../../../vendor/filament/schemas/src/Components/RenderHook.php) | done | — | [semantics](#the-hook-renders-for-its-own-scopes-then-its-hosts) |
| [`RenderHook/index.html.twig`](../../../packages/schemas/templates/partials/RenderHook/index.html.twig) | [`RenderHook::toEmbeddedHtml()`](../../../vendor/filament/schemas/src/Components/RenderHook.php) | done | — | [component.md](component.md#each-template-ports-a-php-toembeddedhtml-not-a-blade-view) · [semantics](#extraattributes-reaches-nothing-because-the-component-renders-no-element-of-its-own) |
| `liberatedFromContainerGrid()` in `setUp()` | [`RenderHook::setUp()`](../../../vendor/filament/schemas/src/Components/RenderHook.php) | todo | — | [detail](#the-hook-renders-inside-its-grid-cell) |
| [`HasRenderHookScopes::getRenderHookScopes()`](../../../packages/schemas/src/Contracts/HasRenderHookScopes.php) | [`Contracts/HasRenderHookScopes.php`](../../../vendor/filament/schemas/src/Contracts/HasRenderHookScopes.php) | done | — | — |

## Details

### The hook renders inside its grid cell

Filament's `setUp()` calls `liberatedFromContainerGrid()`, so a `RenderHook`'s output sits outside the schema's grid columns.
The port's schema has no `CanBeLiberatedFromContainerGrid` (an Unported row in the [schemas README](README.md#unported)), so the hook renders inside the grid cell and the component wrapper every child gets.
A `RenderHook` with no hook registered for its name therefore still leaves an empty cell in the grid, with the gap around it.
**Next step:** call `liberatedFromContainerGrid()` in `setUp()` once that concern is ported.

## Semantics

### extraAttributes() reaches nothing, because the component renders no element of its own

`extraAttributes()` is accepted and reaches no element, as in Filament: the template prints the hook's output bare, with no root element to carry the attributes.
Put the attributes in the markup the registered hook renders.
A `configureUsing()` registered on `Component` sets them on every component, `RenderHook` among them, and the call is right for the components that do render an element, so nothing refuses it.

### The hook renders for its own scopes, then its host's

`getScopes()` returns the scopes passed to `make()` or `scopes()`, then those of the live component that hosts the schema when it implements `HasRenderHookScopes`, without duplicates, as Filament's does.
`ViewManager` renders the global hooks first and then each scope's in that order, and a hook registered under several of them renders once.
A schema rendered with no host, or with one that names no scopes, renders the global hooks and its own scopes' only.

## Divergences

### `make()` builds through `newInstance()`, not a constructor

Filament's `RenderHook` declares a final constructor taking the name and the scopes, and `make()` resolves it through the container with them.
The port's `make()` keeps the signature and builds through `newInstance()`, then `name()` and `scopes()`, because a component declares no constructor (`.claude/rules/shipped/stability.md`) and `make()` returns the container's instance (`.claude/rules/shipped/php.md`, "Construction").
