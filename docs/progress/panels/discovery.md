---
description: 'Which resources and pages a panel lists: the explicit and discovered registration arms of Panel, the compile-time list of discoverable classes and the namespace filter a panel applies to it.'
ports:
  - vendor/filament/filament/src/Panel/Concerns/HasComponents.php
owns:
  - packages/panels/src/DependencyInjection/DiscoverableComponents.php
  - packages/panels/src/Panel/Concerns/HasComponents.php
---
# Discovery and registration of resources and pages (panels)

`Panel` lists its pages and resources through [`HasComponents`](../../../packages/panels/src/Panel/Concerns/HasComponents.php): `pages()` and `resources()` name classes, and `discoverPages()` and `discoverResources()` name a namespace whose classes the panel finds, with Filament's signatures.
Discovery is a filter over the classes the container already tags as pages and resources, so it scans no directory and reflects no class while a request runs.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`pages()` / `resources()` / `getPages()` / `getResources()`](../../../packages/panels/src/Panel/Concerns/HasComponents.php) | [`Panel/Concerns/HasComponents.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasComponents.php) | done | — | [diverges](#getpages-re-indexes-where-filament-keeps-array_uniques-gapped-keys) · [semantics](#a-registered-page-or-resource-is-validated-by-the-route-loader-not-at-registration) |
| [`discoverPages()` / `discoverResources()`](../../../packages/panels/src/Panel/Concerns/HasComponents.php) | [`Panel/Concerns/HasComponents.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasComponents.php) | done | — | [semantics](#discovery-filters-the-classes-the-container-tags-from-a-list-built-at-compile-time) · [semantics](#a-discovered-class-lists-after-the-classes-the-panel-already-lists-in-class-name-order) · [semantics](#a-namespace-is-trimmed-and-matched-as-a-case-insensitive-prefix-of-whole-segments) · [diverges](#a-blank-directory-or-namespace-discovers-nothing-and-stores-nothing) · [diverges](#a-wildcard-namespace-is-refused) |
| [`getResourceDirectories()` / `getResourceNamespaces()` / `getPageDirectories()` / `getPageNamespaces()`](../../../packages/panels/src/Panel/Concerns/HasComponents.php) | [`Panel/Concerns/HasComponents.php`](../../../vendor/filament/filament/src/Panel/Concerns/HasComponents.php) | done | — | [semantics](#the-directory-is-stored-for-the-tooling-and-never-scanned) |
| [`setDiscoverableComponents()`](../../../packages/panels/src/Panel/Concerns/HasComponents.php) and the refusal of a panel built with `new` | no counterpart: Filament's panel scans the filesystem itself | done | — | [semantics](#a-panel-built-with-new-cannot-discover) |
| [`DiscoverableComponents`](../../../packages/panels/src/DependencyInjection/DiscoverableComponents.php) | no counterpart | done | — | [semantics](#discovery-filters-the-classes-the-container-tags-from-a-list-built-at-compile-time) · [semantics](#an-abstract-class-an-opted-out-class-and-a-simple-page-are-left-out-of-the-list) |
| `$isDiscovered` / `isDiscovered()` on [resources](resource.md), [pages](page.md) and [resource pages](resource-pages.md) | [`Resource.php`](../../../vendor/filament/filament/src/Resources/Resource.php), [`Page.php`](../../../vendor/filament/filament/src/Pages/Page.php) | done | — | [semantics](#an-abstract-class-an-opted-out-class-and-a-simple-page-are-left-out-of-the-list) |
| `discoverClusters()` | the cluster discovery arm | blocked | a `Cluster` page class | — |
| `discoverWidgets()`, `widgets()` / `getWidgets()` | the widget arms | blocked | a `Widget` class in `sylament/widgets` | — |
| `discoverLivewireComponents()`, `livewireComponents()` and the component cache | the Livewire arm and `cacheComponents()` | skipped | — | [diverges](#the-livewire-arm-and-the-component-cache-have-no-counterpart) |
| Page and resource configurations, clusters, `getModelResource()`, the relation-manager read-only default and the create / edit page redirects | the rest of `HasComponents.php` | todo | — | [custom-pages.md](custom-pages.md#the-configuration-object-is-not-ported) |
| _rest not audited yet_ | — | — | — | — |

## Semantics

### Discovery filters the classes the container tags, from a list built at compile time

`ResourcePass` and `PageComponentPass` already visit every tagged `Resource` and `Page` definition, and each also writes the discoverable ones, sorted by class name, as two literal arrays on the `@internal` `DiscoverableComponents` service.
`discoverResources()` and `discoverPages()` ask it for the classes under their namespace while the provider builds the panel, which is plain string comparison: no directory is read, no class is autoloaded and no attribute is reflected, so a request pays one constructor call.
A class the container does not register is never listed, where Filament registers whatever its scan finds: a resource must be a service ([resource.md](resource.md#resources-are-collected-from-a-tag-not-discovered-on-the-filesystem)), so the application's own service glob decides what exists and discovery only decides which panel lists it.
[`sylament:check`](panel-checks.md#a-class-in-a-discovery-directory-that-no-service-registers-is-left-out-of-the-panel) reports a class in a discovery directory that no service registers.
A namespace no registered class sits under lists nothing, as Filament returns for a directory that does not exist, so a new panel's provider discovers its directories before they hold a class.
A decorator is never tagged, because Symfony adds an autoconfigured tag to the decorated service only, so only the original class is listed and the decorator renders in its place.

### The directory is stored for the tooling and never scanned

`in:` is kept, as Filament keeps it, so `getResourceDirectories()` and `getPageDirectories()` tell a tool where a panel's classes live; nothing reads it while a request runs.
A new file under it reaches a panel when the container is rebuilt, which a debug kernel does on its own, because the compiled container is a resource of the cached routes.
[The generated provider](panel-installer.md#the-provider-discovers-one-directory-pair-per-panel-under-srcsylament) pairs each directory with its namespace.

### A discovered class lists after the classes the panel already lists, in class-name order

`discoverResources()` appends to the same list `resources()` does, and `getResources()` keeps the first occurrence of a class, so what a plugin's `register()` or an earlier `resources()` call listed keeps its place and is listed once when the discovered namespace holds it too.
The discovered classes follow in sorted class-name order, so the navigation (which sorts by each item's sort value and keeps the order of equals) and the route registration are the same on every run, where Filament's order is the filesystem's.

### A namespace is trimmed and matched as a case-insensitive prefix of whole segments

`for:` is stored without its leading and trailing backslashes and whitespace, and a class is listed when its name starts with `<namespace>\`, compared case-insensitively through `mb_strtolower()` on both sides, which folds non-ASCII letters too, where PHP's class-name comparison folds only ASCII.
So `\App\Sylament\Resources\` and `app\sylament\resources` list the same classes, a sub-namespace is included, and `App\Sylament\ResourcesExtra` is not under `App\Sylament\Resources`.

### An abstract class, an opted-out class and a simple page are left out of the list

`isDiscovered()` is Filament's pair on `Resource` and `Page`: `protected static bool $isDiscovered = true` and the static getter, with `Resources\Pages\Page` redeclaring `false`, so a resource's page classes never list, whichever namespace a panel discovers.
Only the two passes, once per class while the container compiles, and [`sylament:check`](panel-checks.md#a-class-in-a-discovery-directory-that-no-service-registers-is-left-out-of-the-panel) read it, so nothing reads it on a request, and a class that declares `false` is listed only by an explicit `pages()` or `resources()`.
An abstract class has no service, and a `SimplePage` is never listed: Filament's `SimplePage` is no `Page`, so its discovery never finds one, and ours extends `Page` only so `pages()` can route it, so the pass leaves it out to keep the same pages discoverable.

### A panel built with `new` cannot discover

`DiscoverableComponents` reaches the panel through an `@internal` `#[Required]` setter, as the [resource registry](panel-navigation.md#a-new-built-panel-cannot-assemble-resource-navigation) does, so a panel built with `new` holds none.
`discoverResources()` and `discoverPages()` then throw a `LogicException` naming `Panel::make()`, because a panel with no list would discover nothing and read as a namespace that happens to be empty.

### A registered page or resource is validated by the route loader, not at registration

`pages()` and `resources()` accumulate across calls and type their entries `class-string<Page>` and `class-string<Resource>`, but nothing checks an entry when it is registered.
[`PanelRouteLoader`](routing.md#panelrouteloader-mounts-the-whole-panel-surface-in-one-pass-over-the-panel-registry) is where a non-`Page` or non-`Resource` entry is refused, at route-build time.

## Divergences

### A blank directory or namespace discovers nothing and stores nothing

An `in:` or `for:` that is empty or only whitespace, or a `for:` that is only backslashes, makes the call a silent no-op: it discovers nothing, as Filament's `discoverComponents()` returns for a blank value, and it stores neither argument, where Filament stores both (`HasComponents::discoverPages()` and `discoverResources()`) before it looks at either.
The getters therefore never hold a blank entry for a tool to trip over.

### A wildcard namespace is refused

Filament's `for:` may hold `*`, which stands for one directory name resolved from the file's path, so one call serves several directories.
A wildcard here throws a `LogicException`, because the namespace is matched against class names and no directory is read to bind the `*` to: name each namespace in a call of its own.

### The Livewire arm and the component cache have no counterpart

`discoverLivewireComponents()` and `livewireComponents()` register Livewire components, and `cacheComponents()` stores the scan so a request skips it.
Live components register through UX and the pages' compiler pass, and the compile-time list is the cache.

### `getPages()` re-indexes where Filament keeps `array_unique()`'s gapped keys

Filament returns `array_unique($this->pages)` directly, which preserves the original keys and therefore leaves gaps wherever a duplicate was removed.
Ours wraps it in `array_values()`.
Order is unchanged and the surviving entry is still the first occurrence — the only difference is that the result is a list.
It matters because the return is a collection every caller iterates or serializes, and a gapped integer-keyed array is the shape that silently becomes a JSON object instead of an array the first time something encodes it.
Nothing here depends on the keys, so there is nothing to lose by dropping them.
`getResources()` is built the same way, for the same reason.
