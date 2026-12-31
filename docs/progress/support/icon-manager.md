---
description: The `IconManager` registry mapping icon aliases to icon references, and its `renderIcon()` bridge to Symfony UX Icons.
ports:
  - vendor/filament/support/src/Icons/IconManager.php
  - vendor/filament/support/src/Facades/FilamentIcon.php
owns:
  - packages/support/src/Components/Concerns/HasIconManager.php
  - packages/support/src/Icons/
---
# IconManager (support)

`Sylament\Support\Icons\IconManager` is the registry that maps icon aliases (`panels::pages.dashboard.navigation-item`) to concrete icon references (`heroicons:home`, a `BackedEnum`, or a `Markup`).
It ports Filament's `IconManager` `register`/`resolve` pair and adds a `renderIcon()` shim that turns a resolved name into SVG markup through `symfony/ux-icons`, the rendering half Filament keeps outside the manager.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`register()`](../../../packages/support/src/Icons/IconManager.php) | [`IconManager::register()`](../../../vendor/filament/support/src/Icons/IconManager.php) | done | — | [diverges](#the-manager-is-a-process-lifetime-singleton-not-request-scoped) · [diverges](helpers.md#a-pages-breadcrumbs-and-iconmanagerregister-take-no-template) |
| [`resolve()`](../../../packages/support/src/Icons/IconManager.php) | [`IconManager::resolve()`](../../../vendor/filament/support/src/Icons/IconManager.php) | done | — | [semantics](#the-current-scopes-icon-wins-per-alias) |
| [`HasIconManager`](../../../packages/support/src/Components/Concerns/HasIconManager.php): a component's alias lookup | `FilamentIcon::resolve($alias) ?? <default>` at each Filament call site | done | — | [diverges](#a-component-resolves-its-icons-through-one-trait-and-fails-loudly-without-the-manager) |
| [`IconFinder`](../../../packages/support/src/Icons/IconFinder.php): every icon the shipped PHP and `sylament.icons` name, for `ux:icons:lock` | no Filament equivalent | done | — | [semantics](#the-icon-lock-sees-every-icon-sylament-names) |
| [`renderIcon()`](../../../packages/support/src/Icons/IconManager.php) | no Filament equivalent | done | — | [diverges](#icon-rendering-is-delegated-to-symfony-ux-icons) · [semantics](#an-unprefixed-heroicon-case-is-the-mini-20px-set-and-our-literals-must-spell-it) · [semantics](#the-painted-size-is-resolved-by-the-generator-not-by-the-callers-size) |
| Global reachability | [`FilamentIcon`](../../../vendor/filament/support/src/Facades/FilamentIcon.php) facade | done | — | [diverges](#the-facade-is-replaced-by-plain-injection) |
| [`sylament.icons` config](../../../packages/support/src/SylamentSupportBundle.php) | no Filament equivalent | done | — | [diverges](#alias-overrides-are-declarable-from-bundle-configuration) |

## Semantics

### An unprefixed Heroicon case is the mini 20px set, and our literals must spell it

This note and the next are about the icon name a template or a PHP default writes, which is what every icon in the toolkit hands `renderIcon()`, so they govern every package rather than this class alone.

Filament never writes an icon name; it writes a case of [`Filament\Support\Icons\Heroicon`](../../../vendor/filament/support/src/Icons/Heroicon.php), which implements Filament's [`ScalableIcon`](../../../vendor/filament/support/src/Contracts/ScalableIcon.php) and resolves to a *set* at render time.
`getIconForSize()` is the whole contract:

```php
if (str_starts_with($this->value, 'o-')) {
    return "heroicon-{$this->value}";               // 24px outline, size-independent
}

return match ($size) {
    IconSize::ExtraSmall, IconSize::Small       => "heroicon-c-{$this->value}",  // 16px micro solid
    IconSize::Medium                            => "heroicon-m-{$this->value}",  // 20px mini solid
    IconSize::Large, ExtraLarge, TwoExtraLarge  => "heroicon-s-{$this->value}",  // 24px solid
};
```

`generate_icon_html()` defaults `$size ??= IconSize::Medium`, so an **unprefixed** case rendered without an explicit size is the **mini 20px solid** set, and an `Outlined*` case (the `o-` values) is the 24px outline set at every size.
The enum carries that choice; a literal cannot, which is the whole point of this note.
Our port speaks Iconify names through `symfony/ux-icons`, and the Iconify vocabulary spells the variant in the name:

| Filament resolves to | Ours |
| --- | --- |
| `heroicon-o-<n>` | `heroicons:<n>` |
| `heroicon-m-<n>` | `heroicons:<n>-20-solid` |
| `heroicon-c-<n>` | `heroicons:<n>-16-solid` |

So porting `Heroicon::ChevronRight` as `heroicons:chevron-right` is **wrong** — that is the outline set, which Filament reaches only for `OutlinedChevronRight`.
The bare name is correct exactly when the vendor case is an `Outlined*` one.
Read the vendor case before writing the literal: the two look identical at the call site and differ by 4px and a stroke.

The rule reaches PHP defaults as well as templates — `ActionGroup`'s `ellipsis-vertical`, `CreateAction`'s `plus`, the four `Repeater` action icons — because those are `icon()` defaults Filament sets from the same enum.
Nothing in the toolchain checks a name against its vendor case, so the only standing guard is the fixture set: the root test kernel disables Iconify's on-demand fetch, and `IconManager::renderIcon()` hands the name to ux-icons' `IconRenderer`, which always throws `IconNotFoundException` for a name no registry holds; `ux_icons`' `ignore_not_found` never reaches it, since the bundle passes that flag only to the `ux_icon()` Twig function, so a rendered icon with no fixture file throws.
That `IconManager` bypasses `ignore_not_found` is a recorded choice, not an oversight: a missing icon throws in every environment, which is what pins this spelling rule, and a page with a misspelled icon fails in development rather than rendering an empty button with no accessible name.
That catches a name reverted to one nobody vendored and misses a name whose old spelling is still on disk — which is why the two places both spellings coexist carry a pin of their own (the badge's delete icon is told apart by its fixture's `<title>`, and the table's sort chevron is pinned by its `viewBox`) and why the sidebar chevron, whose two candidates share a `0 0 20 20` viewBox, is told apart by its fixture's `<title>` instead.

**One shipped site is micro rather than mini**, and it is the exception that proves the size argument matters: Filament renders the badge's delete button at an explicit `IconSize::ExtraSmall` ([`badge.blade.php`](../../../vendor/filament/support/resources/views/components/badge.blade.php)), which resolves to `heroicon-c-x-mark`, so ours is `heroicons:x-mark-16-solid`.

### The painted size is resolved by the generator, not by the caller's `Size`

The second half of the same trap, and the reason "Medium" can never be assumed.
`Size` (the *control's* size) and `IconSize` (the *glyph's*) are different enums, and every HTML generator maps between them differently — a control at `Size::Small` does not imply an icon at `IconSize::Small`:

| Generator | `Size::Small` resolves the icon to | Set |
| --- | --- | --- |
| [`CanGenerateIconButtonHtml`](../../../vendor/filament/support/src/View/Concerns/CanGenerateIconButtonHtml.php) | `null` → the `generate_icon_html()` default, Medium | mini |
| [`CanGenerateButtonHtml`](../../../vendor/filament/support/src/View/Concerns/CanGenerateButtonHtml.php) | `IconSize::Small` | micro |
| [`CanGenerateLinkHtml`](../../../vendor/filament/support/src/View/Concerns/CanGenerateLinkHtml.php) | `IconSize::Small` | micro |
| [`CanGenerateDropdownItemHtml`](../../../vendor/filament/support/src/View/Concerns/CanGenerateDropdownItemHtml.php) | no map at all → Medium | mini |
| [`CanGenerateBadgeHtml`](../../../vendor/filament/support/src/View/Concerns/CanGenerateBadgeHtml.php) | `?? IconSize::Small` whatever the control size | micro |

The icon-button row is the one that misleads: its `match` names only `ExtraSmall`, `Large` and `ExtraLarge`, so `Size::Small` falls to `default => null` and the glyph stays medium while the **button** carries `fi-size-sm`.
A port reading the button's class as the icon's shrinks the glyph.

The mirror image is a control with **no** size class at all.
`.fi-icon-btn`'s base rule is `size-9` and its `&.fi-size-md` block adds only negative-margin arms, no box change ([`icon-button.css`](../../../vendor/filament/support/resources/css/components/icon-button.css)), so a bare `fi-icon-btn` **is** the medium button — which is why our notification close button, our tables sort chevron and our tables search prefix all render at `md` rather than the `sm` that reads like the smaller, tidier choice.

### The current scope's icon wins per alias

`IconManager` takes support's `@internal` `CurrentOverrides` contract as a required constructor argument, which panels answers from the current panel's [`icons()`](../panels/panel.md#a-panels-colors-and-icons-layer-over-the-app-wide-ones-for-its-own-requests).
`resolve()` walks the aliases in order and, for each, answers the scope's icon before the registered one, so the first alias either layer names wins, as Filament's merge of the panel's icons over the registered ones does.
It keeps no cache, so nothing it answers outlives the request's panel.
The scope is the panel `CurrentPanel` knows, and an application's own live component inside a panel page resolves the panel's icons on its live requests too ([panel.md](../panels/panel.md#an-applications-own-live-component-in-a-panel-page-carries-the-panel-through-its-live-requests)).

### The icon lock sees every icon Sylament names

ux-icons' own finder reads only Twig templates, so `ux:icons:lock` and the cache warmer see no icon a PHP class names, neither a component's default nor a `sylament.icons` value.
`IconFinder`, `@internal` and tagged `ux_icons.finder`, adds those: each `'heroicons:…'` literal in the `src/` of every `Sylament\` bundle, read from the bundle's path, and every configured override.
Panels adds [`PanelIconFinder`](../../../packages/panels/src/Icons/PanelIconFinder.php), which yields each registered panel's `icons()` values, building the panels as routing already does during cache warm-up; `icons()` takes an array, never a closure, and the finder reads it as set, through the `@internal` `getRawIcons()`, so reading it renders nothing, as it must outside any request.
A `Markup` or [`Template`](../panels/panel.md#icons-takes-a-template-rendered-whenever-the-map-is-read) icon is no name and is skipped, and a `BackedEnum` yields its value.

## Divergences

### A component resolves its icons through one trait, and fails loudly without the manager

Filament's components call the `FilamentIcon` facade inline at each default, as `FilamentIcon::resolve(TablesIconAlias::ACTIONS_FILTER) ?? Heroicon::Funnel`.
A Sylament component takes the manager through `HasIconManager`'s `#[Required] setIconManager()` and calls `resolveIcon($alias, $default)`.
The trait sits once per class hierarchy, on `Action`, `ActionGroup`, `Table`, `HasIconItems` (which `IconColumn` composes), `Repeater`, `Select` and `KeyValue`: a private property of a trait used by both a parent and its child gives each its own copy, and the container fills only the child's, so `CopyAction`, `HidePasswordAction` and `ShowPasswordAction` inherit `Action`'s.
A component built with `new` never runs the setter, and `resolveIcon()` then throws a `LogicException` naming the class, the setter and the alias, because a fallback manager would bypass both `sylament.icons` and the current panel's icons.

### Icon rendering is delegated to Symfony UX Icons

Filament's `IconManager` is a pure alias registry — `register` and `resolve`, nothing more; turning a name into SVG is a separate Blade/`svg()` concern.
Sylament folds that step onto the manager as `renderIcon(string $name, array $attributes)`, which delegates to [`Symfony\UX\Icons\IconRendererInterface`](../../../packages/support/src/Icons/IconManager.php).
`symfony/ux-icons` is a `require` of `sylament/support`, but the renderer is constructor-injected `nullOnInvalid()`, so the manager still builds in a kernel that does not register `UXIconsBundle`, and `renderIcon()` then throws a `LogicException` naming that bundle rather than silently returning nothing.
`register()` keeps Filament's last-wins merge and `resolve()` its first-match walk, but neither runs Filament's `normalizeAlias()`, since Sylament has no deprecated alias to map.
`resolve()` puts the current scope's layer over the registered icons ([semantics](#the-current-scopes-icon-wins-per-alias)).
Otherwise it differs only by the `Arr::wrap` → `(array)` and `isset` → `array_key_exists` idiom swaps, neither observable for the non-null icon values the type allows.
`Htmlable` → `Markup` on the icon value type is a systematic [translation](../translations.md#idiom).

### The facade is replaced by plain injection

Filament reaches the singleton through the `FilamentIcon` facade over a container binding.
Sylament wires the manager as an ordinary DI service (`sylament_support.icon_manager`, aliased to the FQCN), and every consumer receives it by injection, through its constructor or a `#[Required]` setter: there is no facade class, no `FilamentIcon::register()` deferred-resolve wrapper, and no static accessor.
The ported `generate_icon_html()` body lives on [`IconExtension`](../../../packages/support/src/Twig/Extension/IconExtension.php), which has the manager injected, rather than in a free function that would need a static reach ([helpers.md](helpers.md#generate_icon_html-moved-to-the-twig-extension)).
An app registering alias overrides injects the manager or fetches it from the container; it cannot reach it statically, which is the Symfony answer to what a facade was doing.

The alias stays **private**, unlike [the color policies](color-policies.md), even though shipped closures type-hint the manager — [`Dashboard::getNavigationIcon()`](../panels/dashboard.md) is one.
The [`Invoker`](../../../packages/support/src/Evaluation/Invoker.php) resolving that parameter through `ContainerInterface::has()`/`get()` would need a public alias, but it consults the evaluating object's `resolveDefaultClosureDependencyForEvaluationByType()` hook first, and `NavigationItem` — the object that evaluates every navigation closure — takes the manager through a `#[Required]` setter and hands it over from there ([the item hands its own services to evaluated closures](../panels/navigation-item.md#the-item-hands-its-own-services-to-evaluated-closures)).
Closure access to the manager rides that injected set, so nothing has to be published to make sylament's own icons resolve.

### Alias overrides are declarable from bundle configuration

Filament has one way to override an alias: call `FilamentIcon::register([...])` from a service provider's `boot()`.
Sylament keeps the equivalent runtime call but adds the Symfony-native route, since an app overriding an icon is configuration rather than code:

```yaml
# config/packages/sylament.yaml
sylament:
    icons:
        modal.close-button: 'lucide:x'
        section.collapse-button: 'lucide:chevron-up'
```

The node is declared in [`SylamentSupportBundle::configure()`](../../../packages/support/src/SylamentSupportBundle.php) and applied as a `->call('register', [...])` on the manager's definition, so it is container-time and costs nothing at runtime.
A later runtime `register()` still wins, because `register()` merges last-wins — config sets the floor, code can still override it.

One flat map covers **every** package's aliases, rather than a per-bundle `icons` key.
That matches what the registry is — a single global map whose keys are already package-namespaced (`modal.*`, `section.*`, `tables.*`) — and avoids real machinery: `IconManager` is support's service, and a higher bundle's `loadExtension()` cannot reliably reach its definition, because extension load order follows bundle registration order in `bundles.php`.

The extension is `sylament`, not `sylament_support`: support sets `protected string $extensionAlias = 'sylament'` and owns the tree for whatever the whole toolkit shares.
Overriding a *tables* icon under a key named for the *support* package would be the tell that the alias is wrong: the registry is not support-specific, only its implementation is.
Package-owned settings still live under the derived `sylament_<pkg>` alias, since a bundle cannot extend another bundle's config tree.

A package shipping its own *default* aliases has a clean seam regardless: `prependExtensionConfig('sylament', ['icons' => ...])` lands below the app's config in the merge, so defaults and overrides compose.

**`->normalizeKeys(false)` is load-bearing and its absence is silent.**
`ArrayNode::preNormalize()` rewrites any key that holds a dash and no underscore, which is the shape of most aliases the toolkit ships, such as `modal.close-button`: the override would register as `modal.close_button`, `resolve()` would never match it, and the app would simply keep seeing the default icon with no error anywhere.
A test that configures an override under `modal.close-button` and sees the modal's close icon swap fails if the call is removed.

### The manager is a process-lifetime singleton, not request-scoped

Filament binds `IconManager` with `$this->app->scoped(...)`, so it is rebuilt at each request boundary and a mid-request `register()` cannot leak into the next.
Sylament's is one process-lifetime service (`$icons` mutated by `register()`) with no per-request reset: harmless under a classic per-request kernel, but under a FrankenPHP/RoadRunner worker a request-time `register()` would persist across requests.
The component manager closes the same gap with a [request layer](component-manager.md#a-per-request-layer-replaces-the-scoped-clone) that `kernel.reset` clears; the icon manager has no such seam yet, and it lands with the live-component-state work.

