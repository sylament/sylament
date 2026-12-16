---
description: The ViewManager render-hook registry, the RenderHookProvider services that register app-wide hooks, the current scope's hooks it reads beside them, and the sy_render_hook() and sy_has_render_hook() Twig functions.
ports:
  - vendor/filament/support/src/View/ViewManager.php
  - vendor/filament/support/src/Facades/FilamentView.php
owns:
  - packages/support/src/Configuration/NullCurrentOverrides.php
  - packages/support/src/Contracts/CurrentOverrides.php
  - packages/support/src/Twig/Extension/RenderHookExtension.php
  - packages/support/src/Twig/RenderHookProvider.php
  - packages/support/src/Twig/ViewManager.php
---
# ViewManager (support)

[`Sylament\Support\Twig\ViewManager`](../../../packages/support/src/Twig/ViewManager.php) ports Filament's render-hook registry under the `View\` → `Twig\` idiom ([translations.md](../translations.md)): a hook is a closure registered under a name and, optionally, scopes, and a template renders every hook of a name at its position.
It is a shared container service (`sylament_support.view_manager`, aliased by its class), and a template reaches it through [`RenderHookExtension`](../../../packages/support/src/Twig/Extension/RenderHookExtension.php)'s `sy_render_hook()` and `sy_has_render_hook()`, which call it as a Twig runtime, so `Environment`, the extension and the manager depend on one another without a cycle.
An application registers app-wide hooks in a [`RenderHookProvider`](../../../packages/support/src/Twig/RenderHookProvider.php) service, and one panel's through `Panel::renderHook()`; the manager reads the current panel's hooks through the `@internal` [`CurrentOverrides`](../../../packages/support/src/Contracts/CurrentOverrides.php) contract, whose default [`NullCurrentOverrides`](../../../packages/support/src/Configuration/NullCurrentOverrides.php) contributes none, so support never depends on panels.

```php
final class AnalyticsHooks extends RenderHookProvider
{
    public function __construct(private readonly AnalyticsConfig $config) {}

    public function renderHooks(ViewManager $view): void
    {
        $view->registerRenderHook(PanelsRenderHook::HEAD_END, fn () => template('analytics/snippet.html.twig', ['id' => $this->config->id]));
        $view->registerRenderHook(PanelsRenderHook::PAGE_HEADER_ACTIONS_BEFORE, fn () => '<span class="app-badge">beta</span>', scopes: EditPost::class);
    }
}
```

```twig
{{ sy_render_hook('panels::body.start', scopes: renderHookScopes) }}
{% if sy_has_render_hook('panels::footer', scopes: renderHookScopes) %}…{% endif %}
```

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`registerRenderHook(string $name, Closure $hook, string\|array\|null $scopes = null)`](../../../packages/support/src/Twig/ViewManager.php) | [`ViewManager::registerRenderHook()`](../../../vendor/filament/support/src/View/ViewManager.php) | done | — | [diverges](#a-registration-is-accepted-only-while-a-provider-registers) |
| [`RenderHookProvider::renderHooks(ViewManager $view)`, autoconfigured with `SylamentSupportBundle::RENDER_HOOK_PROVIDER_TAG`](../../../packages/support/src/Twig/RenderHookProvider.php) | [`FilamentView::registerRenderHook()`](../../../vendor/filament/support/src/Facades/FilamentView.php) | done | — | [diverges](#app-wide-hooks-come-from-provider-services-not-the-facade) · [semantics](#the-providers-register-once-and-their-hooks-outlive-a-kernel-reset) · [semantics](#a-provider-that-throws-leaves-no-hook-registered) |
| [`hasRenderHook(string $name, string\|array\|null $scopes = null)`](../../../packages/support/src/Twig/ViewManager.php) | [`ViewManager::hasRenderHook()`](../../../vendor/filament/support/src/View/ViewManager.php) | done | — | [semantics](#hooks-render-global-scope-first-app-wide-before-the-current-panels) |
| [`renderHook(string $name, string\|array\|null $scopes = null, array $data = [])`, returning `Markup`](../../../packages/support/src/Twig/ViewManager.php) | [`ViewManager::renderHook()`](../../../vendor/filament/support/src/View/ViewManager.php) | done | — | [semantics](#hooks-render-global-scope-first-app-wide-before-the-current-panels) · [semantics](#a-hook-receives-data-and-scopes-and-returns-html-a-markup-a-template-or-null) · [diverges](#a-hook-that-returns-any-other-value-throws) |
| [The current scope's hooks: `CurrentOverrides::getRenderHooks()`, `NullCurrentOverrides` by default](../../../packages/support/src/Contracts/CurrentOverrides.php) | — (no Filament source) | done | — | [semantics](#hooks-render-global-scope-first-app-wide-before-the-current-panels) |
| [`sy_render_hook()` and `sy_has_render_hook()`](../../../packages/support/src/Twig/Extension/RenderHookExtension.php) | [`FilamentView::renderHook()` / `hasRenderHook()`](../../../vendor/filament/support/src/Facades/FilamentView.php) in Blade | done | — | [semantics](#a-template-passes-its-scopes-and-a-hook-name-as-a-string) |
| `normalizeRenderHookName()` and its alias table | [`ViewManager.php`](../../../vendor/filament/support/src/View/ViewManager.php) | skipped | — | [diverges](#the-alias-table-is-not-ported) |
| `spa()`, `spaUrlExceptions()`, `hasSpaMode()`, `hasSpaPrefetching()` | [`ViewManager.php`](../../../vendor/filament/support/src/View/ViewManager.php) | skipped | — | [diverges](#the-spa-members-are-not-ported) |

## Semantics

### Hooks render global scope first, app-wide before the current panel's

`renderHook()` walks the global scope and then each passed scope in order, and within each it renders the app-wide hooks, then the current panel's, each in registration order, as Filament renders a panel's hooks it pushed into the one registry after the application's.
A hook registered under several of the passed scopes renders once, and the app-wide hooks and the panel's keep separate registration indexes, so one never hides the other.
`hasRenderHook()` answers whether either source holds a hook for the global scope or one of the passed scopes.
There is no priority argument, as there is none in Filament.

### The providers register once, and their hooks outlive a kernel reset

`ViewManager` calls every `RenderHookProvider`'s `renderHooks()` once, on its first `hasRenderHook()` or `renderHook()`, so a request that renders no hook builds no provider's hooks.
It does not implement `ResetInterface`, so `kernel.reset` between a worker's requests keeps the hooks, and a provider holds only what its constructor received for the process.

### A provider that throws leaves no hook registered

When a provider's `renderHooks()` throws, `ViewManager` drops every hook registered so far and rethrows, so the next `hasRenderHook()` or `renderHook()` asks every provider again and meets the same failure.
Keeping the half-registered set would render, for the rest of a worker's process, without the hooks of the providers the failure skipped.

### A hook receives `data` and `scopes`, and returns HTML, a `Markup`, a `Template` or null

The closure is evaluated by support's `Invoker` with Filament's injection names, `data` (what the call site passes) and `scopes` (the passed scopes, without the global one), and public services by type ([component.md](component.md#closure-resolution-lives-in-a-service)); a private service reaches it through the provider's constructor and `$this`.
A returned string is HTML, as Filament casts the result to a string and prints it raw, a `Markup` prints as it is, a `Template` renders through [support's template renderer](helpers.md#template-names-a-template-that-a-getter-renders-once-per-request), and `null` renders nothing.

### A template passes its scopes, and a hook name as a string

No partial sees its caller's variables, so a call site passes its scopes explicitly (`scopes: renderHookScopes`, a page's `this.getRenderHookScopes`), as Filament's Blade views do; `sy_render_hook()` works in a partial rendered from PHP, an anonymous component and a page alike.
A shipped template names a hook by its string value (`'panels::body.start'`), and `RenderHookNamesTest` fails a constant of a `*RenderHook` class that no template or `RenderHook::make()` renders, and a literal no constant carries.
A ported host renders its Filament positions and adds their constants in the same change ([`.claude/rules/twig/templates.md`](../../../.claude/rules/twig/templates.md)).

## Divergences

### A registration is accepted only while a provider registers

`registerRenderHook()` throws a `LogicException` naming `RenderHookProvider` and `Panel::renderHook()` unless a provider's `renderHooks()` is running.
Filament's facade call from a service provider's `boot()` runs once per process, but the same call from a controller, a listener or a `bootUsing()` here would add the hook again on every request a worker serves, the request-path write `.claude/rules/shipped/php.md` rules out for static setters.

### App-wide hooks come from provider services, not the facade

Filament registers a hook through the `FilamentView` facade, deferred until the manager resolves; the facade is not ported, and an application extends `RenderHookProvider`, which autoconfiguration tags `sylament.render_hook_provider` (`SylamentSupportBundle::RENDER_HOOK_PROVIDER_TAG`), so its closures use the provider's constructor services.
`RenderHookProvider` declares no constructor, so an application's provider declares its own ([`docs/internals/stability.md`](../../internals/stability.md#a-class-an-application-extends-never-gains-a-constructor)).

### A hook that returns any other value throws

Filament casts whatever a hook returns to a string, so a number prints and an object without `__toString()` fails in the cast.
The port throws a `LogicException` naming the hook and the returned type for anything but a string, a `Markup`, a `Template` or `null`, so a hook that returns the wrong thing fails when its position renders rather than printing a stray value.

### The alias table is not ported

Filament's `normalizeRenderHookName()` maps two deprecated `mobile-menu` spellings onto their `module-menu` names; Sylament ships no deprecated hook name, so there is nothing to map.
A hook renamed after the first tag is caught at registration, as row E3 of [`docs/internals/stability.md`](../../internals/stability.md#events-and-hooks) describes.

### The SPA members are not ported

`spa()` and its three companions switch Livewire's `wire:navigate` mode, and Sylament's `ViewManager` keeps only the render-hook registry, so they are not members of it.
The four live on the panel, as Filament's `Panel` has them, and drive Turbo Drive instead: [spa-mode.md](../panels/spa-mode.md) records each.
