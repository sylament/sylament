---
description: The registry behind configureUsing(), which runs each component's setUp() and its registered closures in class-hierarchy order.
ports:
  - vendor/filament/support/src/Components/ComponentManager.php
  - vendor/filament/support/src/Components/Contracts/ScopedComponentManager.php
owns:
  - packages/support/src/Configuration/
---
# ComponentManager (support)

The [`Configurable`](../../../packages/support/src/Components/Concerns/Configurable.php) trait calls into [`Sylament\Support\Configuration\ComponentManager`](../../../packages/support/src/Configuration/ComponentManager.php): `X::configureUsing($closure)` registers a class-keyed closure, and `configure()`, which each component's `make()` calls (a `Panel`'s `id()`, as Filament's), walks the component's class hierarchy root-first, calling `setUp()` at its declaring class's position, each class's registered closures after it, and `isImportant` closures last.
Each class's closures run in two layers, the base layer before the request layer, and the important ones likewise per class.
Components reach it through `resolve()`, the static-instance pattern, so they need no constructor injection.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`configureUsing()`](../../../packages/support/src/Configuration/ComponentManager.php) | [`ComponentManager::configureUsing()`](../../../vendor/filament/support/src/Components/ComponentManager.php) | done | — | [diverges](#the-manager-lives-in-configuration-not-components) |
| [`configure()`](../../../packages/support/src/Configuration/ComponentManager.php) | [`ComponentManager::configure()`](../../../vendor/filament/support/src/Components/ComponentManager.php) | done | — | — |
| [`resolve()`](../../../packages/support/src/Configuration/ComponentManager.php) | [`ComponentManager::resolve()`](../../../vendor/filament/support/src/Components/ComponentManager.php) | done | — | [diverges](#resolve-uses-the-static-instance-pattern-not-a-scoped-container) · [semantics](#a-reboot-starts-from-an-empty-manager) |
| `extractPublicMethods()` | [`ComponentManager::extractPublicMethods()`](../../../vendor/filament/support/src/Components/ComponentManager.php) | skipped | — | [diverges](view-component.md#extractpublicmethods-is-not-ported) |
| Scoped manager (`resolveScoped()` / `clone()`) | [`Contracts/ScopedComponentManager.php`](../../../vendor/filament/support/src/Components/Contracts/ScopedComponentManager.php) | skipped | — | [diverges](#a-per-request-layer-replaces-the-scoped-clone) |

## Semantics

### A reboot starts from an empty manager

[`SylamentSupportBundle::shutdown()`](../../../packages/support/src/SylamentSupportBundle.php) unsets the manager's static instance as the kernel shuts support down (bundles registered after it have not shut down yet), so the next boot's container creates a fresh manager and the static instance is that container's service.
Support's `boot()` runs every [`ConfiguresDefaults`](../../../packages/support/src/Contracts/ConfiguresDefaults.php) service on each real boot, so a `configureUsing()` one makes lands in that boot's fresh manager exactly once, where a surviving manager would run the closure once more after every reboot.
Unsetting it while the kernel is still booted would split the container's manager from the static one, which is why the reset sits in `shutdown()`.
Production never reboots in one process; a functional test's client does, before every request after its first.
So a `configureUsing()` made after boot, `Repeater::fake()` among them, lasts until the client's next reboot, like any service state in a Symfony functional test, and a test whose premise spans several requests takes a `disableReboot()` client.

A `configureUsing()` made before the kernel's first boot lands in the manager the container's service then returns, because the service's factory is `resolve()`.
A cold container builds and warms its cache while the kernel boots, and `KernelTestCase::bootKernel()` then shuts that kernel down and boots a second one, so the first kernel's `shutdown()` would unset the manager with the registration in it.
A kernel whose container initialized `cache_warmer` therefore puts the manager back to the registrations it held before that boot, the defaults that boot ran dropped and its request layer emptied, a remover a request registration returned before it retired as `reset()` retires one, and leaves it as the static instance; the second boot adopts it and runs the defaults once.
Any other kernel unsets it, so a pre-boot registration, like one made after boot, lasts until the client's next reboot, on a cold container as on a warm one.

## Divergences

### A per-request layer replaces the scoped clone

Filament binds a clone of the manager as a Laravel scoped service under `ScopedComponentManager` (`SupportServiceProvider`), so `configureUsing()` calls made during one request are discarded with that request's copy; `resolveScoped()` fetches the copy.
Sylament keeps one manager and gives it a second pair of lists, the request layer: a `configureUsing()` made inside `withinRequest()` lands there, and `reset()` clears it.
The service is tagged `kernel.reset`, so `services_resetter` clears the layer as a worker's next main request starts, and the base layer, registered at boot, stays.
`configure()` runs each class's request closures right after its base ones, and its important request closures right after its important base ones, which is the order the clone gives, since a request registration appends to the cloned lists.
`during:` and the removal closure work in the request layer as in the base one; a removal closure from a request whose layer `reset()` has since cleared does nothing, so it never removes a later request's registration.
`withinRequest()` and `reset()` are `@internal`, and neither `resolveScoped()`, `clone()` nor the `ScopedComponentManager` contract is ported.

### `resolve()` uses the static-instance pattern, not a scoped container

Filament's `resolve()` reads Laravel's container: it returns the request-scoped manager when one is bound (`app()->resolved(ScopedComponentManager::class)`), otherwise it `singletonIf`s a shared `ComponentManager`.
Sylament's `resolve()` returns the booted static instance or lazily creates one through the [static-instance pattern](../../../packages/support/src/DependencyInjection/Concerns/HasStaticInstance.php) (`StaticInstance` + `HasStaticInstance`), the same object the bundle defines with `factory(ComponentManager::resolve(...))`.
Per-request isolation comes from the manager's own [request layer](#a-per-request-layer-replaces-the-scoped-clone), not from a second binding.

### The manager lives in `Configuration/`, not `Components/`

Filament files it under `Components/` beside `Component` and `ViewComponent`, which is where the class it configures lives, not where the manager belongs: it is not a component.
Sylament files an engine by its capability ([php.md](../../internals/php.md#engines)), so [`EvaluatesClosures`](../../../packages/support/src/Concerns/EvaluatesClosures.php) pairs with [`Evaluation/Invoker`](../../../packages/support/src/Evaluation/Invoker.php) and [`Configurable`](../../../packages/support/src/Components/Concerns/Configurable.php) pairs with `Configuration/ComponentManager`.
Filament itself puts a manager at `src/` root when no directory fits (`CliManager`, `TimezoneManager`), so `Components/` is not a considered placement there either.
Under `Components/` it would also fall in the bundle's `Components/*.php` service glob ([`SylamentSupportBundle`](../../../packages/support/src/SylamentSupportBundle.php)), which registers component classes, beside the manager's own factory definition.
[`StaticInstancePass`](../../../packages/support/src/DependencyInjection/Compiler/StaticInstancePass.php) would tag both definitions, and `StaticInstanceRegistry` would call `setInstance()` twice with different objects.
