---
description: The LoadingIndicator Twig component, the LoadingIndicator contract with its default spinner SVG, and its stylesheet.
ports:
  - vendor/filament/support/resources/views/components/loading-indicator.blade.php
  - vendor/filament/support/src/View/DefaultLoadingIndicator.php
  - vendor/filament/support/src/Contracts/LoadingIndicator.php
  - vendor/filament/support/resources/css/components/loading-indicator.css
owns:
  - packages/support/assets/src/styles/components/loading-indicator.css
  - packages/support/src/Contracts/LoadingIndicator.php
  - packages/support/src/Twig/Components/LoadingIndicator.php
  - packages/support/src/Twig/DefaultLoadingIndicator.php
  - packages/support/templates/components/LoadingIndicator/
---
# Loading indicator (support)

[`Twig\Components\LoadingIndicator`](../../../packages/support/src/Twig/Components/LoadingIndicator.php) is the class-backed Twig component `<twig:SylamentSupport:LoadingIndicator>`, which prints the HTML of the [`LoadingIndicator`](../../../packages/support/src/Contracts/LoadingIndicator.php) contract's service, [`DefaultLoadingIndicator`](../../../packages/support/src/Twig/DefaultLoadingIndicator.php) unless the application aliases the contract to its own class, and [`loading-indicator.css`](../../../packages/support/assets/src/styles/components/loading-indicator.css) supplies its spin and size scale.
Schemas' [`Tabs`](../schemas/tabs.md) partial shows one in a lazy-loaded tab badge's placeholder, and tables' [`Table`](../tables/table.md) partial shows one while lazy-loaded records load.

Filament's view is a one-liner delegating to `generate_loading_indicator_html()`, which resolves a container-bound `LoadingIndicator` contract, by default [`DefaultLoadingIndicator`](../../../vendor/filament/support/src/View/DefaultLoadingIndicator.php), a class emitting an empty `<svg>` classed `fi-loading-indicator-default`, which `loading-indicator.css` paints through a CSS mask.
The port keeps the contract and the default class under Filament's names, and its default draws the spinner with inline paths ([detail](#the-spinner-is-drawn-by-inline-paths-where-filament-masks-an-empty-svg)).

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [The masked empty SVG + `aria-hidden`](../../../packages/support/src/Twig/DefaultLoadingIndicator.php) | [`DefaultLoadingIndicator::toHtml()`](../../../vendor/filament/support/src/View/DefaultLoadingIndicator.php) | in progress | — | [detail](#the-spinner-is-drawn-by-inline-paths-where-filament-masks-an-empty-svg) |
| [`size` → `sy-size-*`](../../../packages/support/src/Twig/Components/LoadingIndicator.php) | [`generate_loading_indicator_html(size:)`](../../../vendor/filament/support/src/helpers.php) | done | — | [diverges](#the-root-carries-sy-loading-indicator-without-sy-icon-so-the-size-scale-is-its-own) |
| [`loading-indicator.css`](../../../packages/support/assets/src/styles/components/loading-indicator.css) | [`components/loading-indicator.css`](../../../vendor/filament/support/resources/css/components/loading-indicator.css) | in progress | — | [detail](#the-spinner-is-drawn-by-inline-paths-where-filament-masks-an-empty-svg) · [diverges](#the-root-carries-sy-loading-indicator-without-sy-icon-so-the-size-scale-is-its-own) |
| [`LoadingIndicator` contract](../../../packages/support/src/Contracts/LoadingIndicator.php) | [`Contracts/LoadingIndicator.php`](../../../vendor/filament/support/src/Contracts/LoadingIndicator.php) | done | — | [semantics](#an-application-replaces-every-spinner-by-aliasing-the-contract-to-its-own-class) |
| [`DefaultLoadingIndicator`, the contract's service under `sylament_support.loading_indicator`](../../../packages/support/src/Twig/DefaultLoadingIndicator.php) | [`View/DefaultLoadingIndicator.php`](../../../vendor/filament/support/src/View/DefaultLoadingIndicator.php), [`SupportServiceProvider`'s `bind()`](../../../vendor/filament/support/src/SupportServiceProvider.php) | done | — | [semantics](#an-application-replaces-every-spinner-by-aliasing-the-contract-to-its-own-class) |
| [The component prints the contract's HTML, resolved once per container](../../../packages/support/src/Twig/Components/LoadingIndicator.php) | [`generate_loading_indicator_html()`](../../../vendor/filament/support/src/helpers.php) | done | — | [diverges](#the-component-takes-the-contract-through-its-constructor-so-filaments-static-memo-is-not-ported) |

## Blocks

`LoadingIndicator` declares no block: the template prints the contract's HTML, so its one region is the spinner, which an application replaces through the contract.

## Details

### The spinner is drawn by inline paths, where Filament masks an empty SVG

Filament's `DefaultLoadingIndicator::toHtml()` emits an empty `<svg viewBox="0 0 24 24">` classed `fi-loading-indicator-default` ([`DefaultLoadingIndicator.php:15-19`](../../../vendor/filament/support/src/View/DefaultLoadingIndicator.php)).
`loading-indicator.css` paints that class `inline-block shrink-0 bg-current` under a `mask` holding the two-path spinner as a data URI, and under `forced-colors: active` sets `forced-color-adjust: none` with `CanvasText`, or `ButtonText` inside a `<button>` ([`loading-indicator.css:5-18`](../../../vendor/filament/support/resources/css/components/loading-indicator.css)).
The port's [`DefaultLoadingIndicator::toHtml()`](../../../packages/support/src/Twig/DefaultLoadingIndicator.php) emits both `<path>` elements inline with `fill="currentColor"` and no `sy-loading-indicator-default` class, and its stylesheet has no forced-colors arm.
**Next step:** have `DefaultLoadingIndicator::toHtml()` emit an empty `<svg>` classed `sy-loading-indicator-default`, port the mask and forced-colors rule into `loading-indicator.css`, and pin the class and the absence of `<path>` in a render case.

## Semantics

### An application replaces every spinner by aliasing the contract to its own class

Filament binds `LoadingIndicator` to `DefaultLoadingIndicator` in its service provider, and an application rebinds the contract to swap every spinner in the UI at once.
The port registers `DefaultLoadingIndicator` under `sylament_support.loading_indicator` with the contract as its alias, so an application's class implementing `LoadingIndicator` takes over every `<twig:SylamentSupport:LoadingIndicator>` with `#[AsAlias(LoadingIndicator::class)]`, since the application's alias wins over the bundle's.
`toHtml()` receives a [`ComponentAttributeBag`](component-attribute-bag.md) already carrying the caller's attributes and the `sy sy-loading-indicator sy-size-*` classes, as Filament's helper adds `fi-icon fi-loading-indicator fi-size-*` before it calls the contract, so a replacement keeps the size scale by rendering the bag.
The contract is an interface an application implements by hand, so it never gains a method ([P8](../../internals/stability.md#php)), and its alias is a replacement seam ([C3](../../internals/stability.md#configuration-and-routing)).

## Divergences

### The component takes the contract through its constructor, so Filament's static memo is not ported

`generate_loading_indicator_html()` resolves the contract with `app()` once and keeps it in a function-level `static`, so a later rebind is never seen by the same process.
The port's component receives the contract's shared service through its constructor, so the container already gives every render of a request one instance, while a function-level `static` would keep the first container's service across every kernel reboot of a worker.
Its callers, schemas' `Tabs` and tables' `Table` partials, pass only the tag and its `size` prop, and the constructor's contract reaches the component from the container.

### The root carries `sy-loading-indicator` without `sy-icon`, so the size scale is its own

`generate_loading_indicator_html()` classes the SVG `fi-icon fi-loading-indicator fi-size-{size}`, so it inherits `icon.css`'s size scale, and Filament's own `loading-indicator.css` gives `.fi-loading-indicator` only `motion-safe:animate-spin` and `.fi-loading-indicator-default` only its mask and forced-colors paint.
The port emits `sy sy-loading-indicator sy-size-{size}`: the bare `sy` marker is mandatory ([styling.md](../../internals/styling.md#why-does-every-component-root-carry-the-bare-marker-class)), and `sy-icon` is absent because `icon.css` also gives `.sy-icon > svg` an inherited box for the wrapped `<span>` shape the icon extension emits, while the indicator is the `<svg>` itself.
The stylesheet therefore repeats `icon.css`'s scale value for value: `@apply size-5 motion-safe:animate-spin` plus the six `&.sy-size-*` rules.
The `size-5` base matters because a `size` outside the component's `KNOWN_SIZES` list emits no size class at all, and the SVG would otherwise render dimensionless.
The `motion-safe:` guard is Filament's and stays: a spinner is the graphic a `prefers-reduced-motion` user asked to have frozen.
