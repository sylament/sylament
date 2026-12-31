---
description: The palette registry, the class and inline-style emitters that apply a contrast policy, and the `sylament_styles()` function that links the stylesheets and adds the color CSS on top.
ports:
  - vendor/filament/support/src/Colors/ColorManager.php
  - vendor/filament/support/src/Assets/AssetManager.php
  - vendor/filament/support/src/Facades/FilamentColor.php
  - vendor/filament/support/resources/css/utilities.css
owns:
  - packages/support/assets/src/styles/prose.css
  - packages/support/assets/src/styles/utilities.css
  - packages/support/src/Colors/ColorManager.php
  - packages/support/src/Twig/Extension/ColorExtension.php
  - packages/support/templates/partials/Styles/
---
# ColorManager (support)

`Sylament\Support\Colors\ColorManager` is the palette registry.
It holds what `primary`, `danger` and any consumer-registered name resolve to, and it is the one place that turns a color plus a [contrast policy](color-policies.md) into the class list or the inline declarations a template renders.
The palette data and the maths it measures with are [`color.md`](color.md).
[`utilities.css`](../../../packages/support/assets/src/styles/utilities.css) holds the `.sy-color-<palette>` swap classes and the per-shade `sy-bg-color-*` / `sy-text-color-*` utilities the emitted classes name.

Templates reach the manager through two functions on [`ColorExtension`](../../../packages/support/src/Twig/Extension/ColorExtension.php).
`sylament_styles()` has rows below: its Filament counterpart is `AssetManager::renderStyles()`, the stylesheet links and the color half.
The asset classes a sheet is named with and the `sylament.stylesheets` configuration that ports `FilamentAsset::register()` are [assets.md](assets.md)'s.
`sy_color_attributes()` has its row in [`component-attribute-bag.md`](component-attribute-bag.md#surface), because it ports `ComponentAttributeBag::color()`.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`DEFAULT_COLORS`](../../../packages/support/src/Colors/ColorManager.php) | [`DEFAULT_COLORS`](../../../vendor/filament/support/src/Colors/ColorManager.php) | done | — | [diverges](#primary-defaults-to-plum-where-filament-uses-amber) · [diverges](#info-defaults-to-indigo-where-filament-uses-blue) |
| [`SHADES`](../../../packages/support/src/Colors/ColorManager.php) | — (Sylament addition) | done | — | [diverges](#a-registered-palette-must-fill-the-shade-grid-exactly) |
| [`register()`](../../../packages/support/src/Colors/ColorManager.php) | [`register()`](../../../vendor/filament/support/src/Colors/ColorManager.php) | done | — | [semantics](#registration-is-lazy-and-last-write-wins-per-name) |
| [`getColors()` / `getColor()`](../../../packages/support/src/Colors/ColorManager.php) | [`getColors()` / `getColor()`](../../../vendor/filament/support/src/Colors/ColorManager.php) | done | — | [diverges](#a-registered-palette-must-fill-the-shade-grid-exactly) · [diverges](#shade-aliases-are-not-supported) · [semantics](#a-registered-shade-maps-oklch-values-are-checked-when-the-palettes-are-read-an-inline-maps-are-not) |
| [`getComponentClasses()`](../../../packages/support/src/Colors/ColorManager.php) | [`getComponentClasses()`](../../../vendor/filament/support/src/Colors/ColorManager.php) | done | — | [semantics](#an-unregistered-color-name-emits-the-two-base-classes-and-nothing-else) · [semantics](#the-class-suffix-is-sanitized-the-palette-is-looked-up-by-the-name-as-given) · [diverges](#the-policy-cache-key-is-the-class-name-not-a-serialization) |
| [`getComponentCustomStyles()`](../../../packages/support/src/Colors/ColorManager.php) | [`getComponentCustomStyles()`](../../../vendor/filament/support/src/Colors/ColorManager.php) | done | — | [diverges](#every-emitted-custom-property-carries-the---sy--prefix) · [semantics](#a-registered-shade-maps-oklch-values-are-checked-when-the-palettes-are-read-an-inline-maps-are-not) |
| [`sanitizeCssColor()`](../../../packages/support/src/Colors/ColorManager.php) | — (Sylament addition) | done | — | [diverges](#the-css-color-sanitizer-is-a-method-on-the-manager-and-drops-rather-than-nulls) |
| [The current scope's colors and `reset()`](../../../packages/support/src/Colors/ColorManager.php) | [`FilamentColor::register()` in `Panel::boot()`](../../../vendor/filament/filament/src/Panel.php) | done | — | [semantics](#a-scopes-colors-layer-over-the-registered-ones-under-its-own-cache-key) |
| [`sylament.colors` config node](../../../packages/support/src/SylamentSupportBundle.php) | [`FilamentColor::register()` in a service provider](../../../vendor/filament/support/src/Facades/FilamentColor.php) | done | — | [semantics](#the-config-node-is-a-variable-prototype-with-key-normalization-off) |
| [`sylament_styles()`](../../../packages/support/src/Twig/Extension/ColorExtension.php) | [`AssetManager::renderStyles()`, color half](../../../vendor/filament/support/src/Assets/AssetManager.php) | done | — | [diverges](#sylament_styles-emits-only-the-delta-over-the-shipped-css-floor) |
| [`sylament_styles()`'s stylesheet links, through `@SylamentSupport/partials/Styles/index.html.twig`](../../../packages/support/templates/partials/Styles/index.html.twig) | [`AssetManager::renderStyles()`, the stylesheet half](../../../vendor/filament/support/src/Assets/AssetManager.php) | done | — | [semantics](#sylament_styles-links-every-stylesheet-in-a-fixed-order) · [semantics](#a-stylesheet-path-assetmapper-does-not-know-fails-loudly-and-a-remote-url-prints-unchanged) · [assets.md](assets.md#app-wide-sheets-merge-in-reverse-bundle-order-and-the-application-replaces-a-plugins-sheet-in-place-and-appends-its-own) |
| [`sylament_styles(theme: …)`](../../../packages/support/src/Twig/Extension/ColorExtension.php) | the theme link Filament's panel layout prints after `@filamentStyles` | done | — | [diverges](#the-theme-is-an-argument-where-filaments-panel-layout-links-its-own) |
| [`sylament_styles(assets: …)`](../../../packages/support/src/Twig/Extension/ColorExtension.php), the `Css` sheets a caller hands in, a panel's from the Document | the panel sheets Filament's `renderStyles()` prints from `FilamentAsset`'s registry | done | — | [semantics](#sylament_styles-links-every-stylesheet-in-a-fixed-order) · [panel.md](../panels/panel.md#a-plugins-sheet-prints-after-the-theme-where-filament-prints-plugin-styles-before-it) |
| [`sylament_styles(attributes: …)`](../../../packages/support/src/Twig/Extension/ColorExtension.php) | — (Sylament addition, the shape of `importmap()`'s attributes) | done | — | [semantics](#sylament_styles-links-every-stylesheet-in-a-fixed-order) |
| [`sylament_styles(nonce: …)`](../../../packages/support/src/Twig/Extension/ColorExtension.php) | the `nonce` Filament's `renderStyles()` reads from `Vite::cspNonce()` for its `<script>` only | done | — | [diverges](#sylament_styles-carries-a-nonce-it-is-handed) |
| `overrideShades()` / `getOverridingShades()` / `addShades()` / `getAddedShades()` / `removeShades()` / `getRemovedShades()` | [same names](../../../vendor/filament/support/src/Colors/ColorManager.php) | todo | — | [detail](#the-six-shade-mutation-methods-are-not-ported) |
| [`utilities.css`](../../../packages/support/assets/src/styles/utilities.css): the `.sy-color-<palette>` swap classes, the per-shade utilities and `.sy-sr-only` | [`utilities.css`](../../../vendor/filament/support/resources/css/utilities.css) | done | — | — |
| [`prose.css`](../../../packages/support/assets/src/styles/prose.css): `.sy-prose` for long rich text, and `.sy-not-prose` | [`.fi-prose` in `utilities.css`](../../../vendor/filament/support/resources/css/utilities.css) | done | — | [diverges](#a-link-in-sy-prose-is-underlined-in-the-primary-palette-in-dark-mode-too) · [diverges](#the-variables-of-sy-prose-are-private-knobs-over-the---sy--tokens) · [semantics](#a-sy-not-prose-part-still-takes-the-unguarded-rules-of-sy-prose) · [semantics](#sy-prose-scrolls-nothing-that-is-wider-than-its-box) |

## Details

### The six shade-mutation methods are not ported

`overrideShades()`, `addShades()` and `removeShades()`, with their three getters, restate per component alias which shades of a palette are emitted as `--color-<shade>` variables.
Their only reader in Filament is the `get_color_css_variables()` helper, and no Filament code calls that helper.
Sylament ports neither: the helper is a todo row in [helpers.md](helpers.md#surface), and the six methods only mean something once it exists.
The shade set the port emits is `ColorManager::SHADES`, pinned against the stylesheet by [`CssPaletteFloorTest`](../../../tests/Architecture/CssPaletteFloorTest.php).

## Semantics

### A `sy-not-prose` part still takes the unguarded rules of `sy-prose`

Filament guards most selectors of `.fi-prose` against its `fi-not-prose`, not all of them, and Sylament ports the block as it is.
Inside a `sy-not-prose` part a `blockquote` keeps its bar, padding, italics and quotation marks, `img + img` and `p br` lose their margins, an `h2` right after an `hr` keeps its top margin, and the text inherits the color, the size and the line height of `.sy-prose`.
The rule that spaces siblings guards both of its sides, so neither the part nor the element after it has a top margin.

### `sy-prose` scrolls nothing that is wider than its box

No rule of Filament's `.fi-prose` sets `overflow` or breaks a word, so a long line in a `pre`, an unbroken word and a table of unbreakable cells run past a narrow box, and Sylament ports that as it is.

### Registration is lazy and last-write-wins per name

`register()` only appends to a list; it neither validates nor resolves.
The whole list is walked once per scope, on that scope's first `getColors()` call, which layers `DEFAULT_COLORS` in front of it and the current scope's colors after it, then merges name by name, so a later registration of `primary` replaces the default and a later registration of `brand` replaces an earlier one.
A `Closure` registration is evaluated at that same moment, through `EvaluatesClosures`, so a closure registered at bundle-load time runs after the container is up.

Three things follow that the signatures do not say.
A palette written out shade by shade is only validated when `getColors()` first runs, so a bad palette in `sylament.colors` surfaces at first render, not at container compile.
The app-wide result is memoized in `cachedColors` for the process, so a `register()` call made after anything outside a panel has rendered has no effect there; a panel's palettes are rebuilt after each `kernel.reset`, so a late registration does reach them from the next request on.
And a registered closure evaluates with an **empty-container** `Invoker`: the service definition is a plain `set()` with explicit `args()`, not `->autowire()`, so the `#[Required]` `setInvoker()` never runs and `getInvoker()` takes its `new Invoker(new Container())` fallback.
`fn () => [...]` works; `fn (SomeService $x) => [...]` throws.
Nothing needs the injection, and closing it is one `->autowire()` on the definition.

### The class suffix is sanitized, the palette is looked up by the name as given

`getComponentClasses()` removes every character outside `[a-zA-Z0-9_-]` from the `sy-color-<name>` suffix, as `sylament_styles()` removes it from the swap class, so the class attribute cannot be broken out of.
The palette is looked up by the name as given, as in Filament, so an unregistered name with stray characters gets its sanitized name's swap class and no shade class, which is the [unregistered-name path](#an-unregistered-color-name-emits-the-two-base-classes-and-nothing-else).

### A registered shade map's `oklch()` values are checked when the palettes are read, an inline map's are not

`getColors()` converts every shade of a registered map through [`Color::convertToOklch()`](color.md#an-unparseable-color-throws-instead-of-yielding-black), which reads an `oklch()` value and returns it as written, so one it cannot read throws an `InvalidArgumentException` naming it at the first read, and a percent-lightness one reaches the CSS in its own spelling.
An inline map handed to `getComponentCustomStyles()` is read at render and is not converted, because it may hold a `var()` shade: `assertCompletePalette()` checks its grid and `sanitizeCssColor()` its characters, and the value is written out as given.
A policy that measures nothing (one answering `[]`) therefore writes an `oklch()` value it cannot read into the CSS, and a policy that measures contrast throws at render, from `Color::calculateContrastRatio()`.

### A scope's colors layer over the registered ones under its own cache key

`ColorManager` takes support's `@internal` `CurrentOverrides` contract as a required constructor argument, which panels answers from the current panel ([panel.md](../panels/panel.md#a-panels-colors-and-icons-layer-over-the-app-wide-ones-for-its-own-requests)).
`getColors()` merges `DEFAULT_COLORS`, every registered set and the scope's colors, a later one winning per palette name, into an entry of its own for the scope's key, `''` outside any scope.
`getComponentClasses()` and `getComponentCustomStyles()` key their caches by the same scope key, the second too because nine policies read `gray` from the manager inside `getColorMap()`; without the key, the second panel a worker served would get the first one's shades.
The app-wide entry stays for the process, while `reset()`, which `kernel.reset` calls, drops every scope's entry, so a panel's color closure is evaluated once per request.
The scope is the panel `CurrentPanel` knows, and an application's own live component inside a panel page reads the panel's colors on its live requests too ([panel.md](../panels/panel.md#an-applications-own-live-component-in-a-panel-page-carries-the-panel-through-its-live-requests)).
Filament reaches the same result by registering the panel's colors into `FilamentColor` on every `Panel::boot()`; writing process-wide state per request is what Sylament avoids, so the panel's values are read where they are used instead.

### An unregistered color name emits the two base classes and nothing else

`getComponentClasses()` has three outcomes, and only the middle one is easy to misread.
A blank color, or `gray` on a policy implementing `HasDefaultGrayColor`, emits **nothing**: the component falls to its `:not(.sy-color)` branch.
A **known** color emits `sy-color`, `sy-color-<name>` and one shade class per slot the policy resolved.
An **unknown** color emits `sy-color` and `sy-color-<name>` and stops: the marker is on the element, so the `.sy-color` branch of the component's CSS applies, but no `.sy-color-<name>` rule exists to point the dynamic palette anywhere and no slot variable is set.

The element therefore renders with its color declarations invalid at computed-value time, inherited or unset, never the default palette.
That is Filament's behavior; see [styling.md](../../internals/styling.md#how-does-a-component-take-a-color-per-instance).
The stylesheet declares no default for the dynamic `--sy-color-*` palette, so a typo'd or unregistered name looks broken rather than deliberate, and a name that ought to work is registered instead.

The map a policy returns is keyed from a closed set of eight (`bg` and `text`, each also as `hover:`, `dark:` and `dark:hover:`), and that set exists only as the `match` in `getComponentClasses()`.
For a known color name any other key throws `LogicException: Invalid color mapping key [<key>].` at render time.
The inline-shade-map path, `getComponentCustomStyles()`, checks no key: it emits whatever the policy returns as a `--sy-<key>` declaration, colons turned to dashes, and a key no stylesheet reads paints nothing.

### The config node is a variable prototype with key normalization off

`sylament.colors` mirrors `register()`'s `array<string, array<int, string>|string>`, so a value is either a color string to generate a palette from or an explicit shade map.
Because that is a union, the prototype is a `variablePrototype()`; `icons` next to it uses a `scalarPrototype()` and could not express the map arm.

`->normalizeKeys(false)` is on it for the reason `docs/internals/bundles.md` gives for the icons node: `ArrayNode::preNormalize()` rewrites any key containing a dash and no underscore, so a palette registered as `brand-alt` would silently become `brand_alt` and match no class the templates emit.

The `Color::` constants reach the node from YAML too: Symfony's `YamlFileLoader` parses config files with `Yaml::PARSE_CONSTANT`, so `rose: !php/const Sylament\Support\Colors\Color::Rose` under `sylament.colors` registers the catalog palette.
PHP-side registration stays available by injecting the service: `$colorManager->register(['primary' => Color::Rose])`.

### `sylament_styles()` links every stylesheet in a fixed order

`sylament_styles(nonce, theme, attributes, assets)` prints, in this order:
1. a `<link rel="stylesheet">` to `theme`, a path or a `Theme`, or, without one, to `@sylament/support/styles/index.css`;
2. a `<link rel="stylesheet">` to `@sylament/support/styles/fonts.css`;
3. one `<link rel="stylesheet">` per app-wide sheet of `sylament.stylesheets`, in configuration order ([assets.md](assets.md#app-wide-sheets-merge-in-reverse-bundle-order-and-the-application-replaces-a-plugins-sheet-in-place-and-appends-its-own));
4. one `<link rel="stylesheet">` per `Css` of `assets`, in order, which the panels Document fills with the panel's sheets ([panel.md](../panels/panel.md#a-panels-sheets-are-a-panel-value-the-document-reads-at-render)) and an application's own page leaves empty;
5. the palette `<style>`.

So a plugin's sheet loads after Sylament's sheet or the theme that replaces it, and an application's own CSS after every plugin's (row S9 in [stability.md](../../internals/stability.md#layers-and-the-importants-that-stay)).
It renders [`@SylamentSupport/partials/Styles/index.html.twig`](../../../packages/support/templates/partials/Styles/index.html.twig) with the context `stylesheet` and `fontsStylesheet` (the first two URLs), `stylesheets` (the URLs of the app-wide and handed-in sheets, in order), `palette` (the CSS, empty when nothing is registered), `nonce` and `attributes`, so an application overrides the markup under `templates/bundles/SylamentSupportBundle/partials/Styles/` instead of the function.
Each URL comes from symfony/asset's `Packages`, as `importmap()` resolves its own, so a CDN, a base path or AssetMapper's dev server applies to both alike, and the font files the fonts sheet names resolve relative to it.
`attributes` goes on every `<link>` and `<style>` it prints, the shape of `importmap()`'s own second argument; the panels Document passes `{'data-turbo-track': 'reload'}` ([routing.md](../panels/routing.md#a-panel-head-is-tracked-for-turbo-and-an-application-page-is-not)), and an application's own page passes none, so a plugin's `<link>` carries exactly what Sylament's own carries.
The call is required on an application's own page, before its own CSS, because the stylesheet arrives through no `autoimport` ([support-bundle.md](support-bundle.md#the-eager-core-controller-loads-the-package-and-no-stylesheet)): printed first, Sylament's sheet loses every tie to the application's CSS in the same layer ([stability.md](../../internals/stability.md#layers-and-the-importants-that-stay)).
`nonce` stays the first argument and `theme`, `attributes` and `assets` follow it, so a positional call of the one-argument form keeps working.

### A stylesheet path AssetMapper does not know fails loudly, and a remote URL prints unchanged

One rule covers every sheet the function prints, the theme included.
A path starting `http://`, `https://` or `//`, Filament's `isRemote()` prefixes, prints unchanged.
Any other path must be a logical path AssetMapper knows: before resolving a URL, the function asks `AssetMapperInterface::getPublicPath()` for it, which reads the compiled manifest first, so a production page builds no asset to check it, and throws a `LogicException` naming the sheet (`The stylesheet "<id>" of package "<package>"` for a `Css`, `The theme "<path>"` for a theme an application or panel passed, `The stylesheet "sylament" names "@sylament/support/styles/index.css"` for Sylament's own sheet on an application's page, and `The theme "@sylament/support/styles/index.css"` for it on a panel page, whose Document hands it in as the panel's `getDefaultTheme()`, either of which an unbuilt `assets/dist` leaves unmapped) and `debug:asset-map` when AssetMapper knows no such asset, which Twig surfaces as the render's `RuntimeError`.
A `Css` with no path throws `The stylesheet "<id>" of package "<package>" has no path.`, and a theme with no path, as `Panel::theme(Theme::make('studio'))` passes it, throws `The theme "<id>" has no path.`
`Packages` alone would print `/styles/nope.css` for a mistyped sheet, a page that renders unstyled with no error anywhere.
A remote URL is no such mistake, and Filament admits it for every asset, so a remote theme prints too; it needs its host in the page's `style-src`.

## Divergences

### A link in `sy-prose` is underlined in the primary palette in dark mode too

Filament underlines a link with `primary-400` in light mode and with Tailwind's fixed `sky-400` in dark mode.
Sylament takes `--sy-primary-400` in both, because a panel chooses its palette at runtime and the stylesheet declares no `sky`.

### The variables of `sy-prose` are private knobs over the `--sy-` tokens

Filament's `--prose-*` variables are `--_sy-prose-*`, so they are no token an application sets, and each reads a `--sy-` token or a literal where Filament reads one of Tailwind's variables, which the Sylament build does not declare ([styling.md](../../internals/styling.md#why-do-the-scales-read-tokens-instead-of-tailwinds-variables)).
The heading's scroll margin reads `--sy-topbar-height`, which `core.css` declares, so it needs no fallback.
The variables that the content itself sets, `--color`, `--dark-color`, `--cols` and `--col-span`, keep Filament's names, because stored rich text carries them.

### `primary` defaults to Plum where Filament uses Amber

Filament maps `primary` to Amber.
Sylament maps it to `Color::Plum`, its brand color ([diverges](color.md#plum-is-a-palette-of-sylaments-own-listed-beside-filaments-26)), so a panel that configures no `colors()` paints in Sylament's color rather than Filament's.
Plum also keeps white text on a filled button, where Amber cannot: the ported [`ButtonComponent`](../../../packages/support/src/Colors/Components/ButtonComponent.php) policy paints Plum's 600 with white text at 6.07:1 and its 500 hover at 4.58:1, in light and dark mode alike, while Amber's 600 holds white at only 3.17:1, so an Amber button falls back to dark text, on a pale 400 in light mode ([semantics](color-policies.md#the-filled-button-picks-a-background-first-and-a-text-shade-after)).
A primary badge's and link's text paint Plum's 600 in light mode, and its 200 and 300 in dark mode.

`warning` stays Amber, as in Filament, so `primary` and `warning` render differently, where Filament's two render identically.

### `info` defaults to Indigo where Filament uses Blue

Filament maps `info` to Blue.
Sylament maps it to Indigo, chosen on measurement rather than taste: running the ported [`ButtonComponent`](../../../packages/support/src/Colors/Components/ButtonComponent.php) policy over each candidate's four filled-button states (resting, hover, dark, dark hover), Blue fails hover in both modes at 3.74:1, and Indigo clears all four.
Sky fails the dark state at 3.97:1; Amber, which `warning` keeps, clears all four with dark text on each.

The claim is about *those* candidates, not about the catalog: 16 of the 27 palettes `Color::all()` ships clear all four states, and the eleven that do not are red, emerald, teal, cyan, sky, blue, violet, purple, fuchsia, pink and rose.

`danger` (Red) is the palette that does not come out clean, and it is Filament's too: a filled danger button fails AA in its hover and dark-hover states at 3.85:1.
That is not fixable by shade selection: red-500, the shade the candidate list hovers to, admits **no** readable text at all, neither white nor any shade of its own palette, the best being red-950 at 4.34:1.
The failing pair is pinned by an exact list of the filled button's short states over every catalog palette, so it goes red in either direction; closing it means changing which shades a filled button paints, a visible change to every danger button rather than a port fix.

The CSS floor moves with `DEFAULT_COLORS` and is pinned to it shade by shade by [`CssPaletteFloorTest`](../../../tests/Architecture/CssPaletteFloorTest.php).

### A registered palette must fill the shade grid exactly

`ColorManager::SHADES` is a Sylament-only constant naming the eleven steps (50 … 950) that `Color::generatePalette()` produces and that `utilities.css` hand-writes a rule for.
Any palette written out shade by shade, registered by name or handed inline to `color()`, is checked against it by `assertCompletePalette()`, and an `InvalidArgumentException` names the palette and lists what is wrong.
Both directions are rejected: a **missing** grid shade, and a shade **off** the grid.

Filament has no such check, and the two failure modes it leaves open are why this one exists.
A palette missing shades does not fail where anyone would look for it: `findShade()` walks whatever it is handed and settles on some other shade or on the declared fallback, so the component renders in the wrong color rather than erroring, and a policy that indexes a shade directly (`$color[50]` on the badge, `$color[950]` on the dropdown item) dies inside the policy instead.
A shade off the grid renders nothing at all: the `sy-bg-color-<shade>` / `sy-text-color-<shade>` utilities and the `@theme inline` entries that read them are one per step, so an emitted class no rule matches sets no variable, and the declaration reading it is dropped at computed-value time with nothing in the console.

Filament degrades an empty palette silently and crashes on a sparse one, so there is no parity argument in either direction; consistency was chosen.

A palette generated from a color string always carries the whole grid, so only an explicit map can trip either check.

### Shade aliases are not supported

Filament allows one shade of a palette to *point at* another by writing an int value (`950 => 900`), or at white by writing `0`; `AssetManager::resolveColorShadeFromPalette()` follows the chain when it emits the CSS.
Sylament types a palette `array<int, string>` and converts every value, so an int value is rejected: it surfaces as `InvalidArgumentException: Unable to parse the color "900"`, the [unparseable-color throw](color.md#an-unparseable-color-throws-instead-of-yielding-black).

The feature has no consumer here: nothing in the port writes an aliased palette, and the one place `0` means white is the *color map*, where a policy may resolve a text slot to shade 0, which `getComponentCustomStyles()` emits as `oklch(1 0 0)` and `utilities.css` carries `sy-text-color-0` rules for.
That is a map value, not a palette value, and it is unaffected.
Reversing this means widening the palette type and following the chain in both emitters.

### Every emitted custom property carries the `--sy-` prefix

Filament's inline styles are `--color-600: …` and `--text: var(--color-900)`; Sylament's are `--sy-color-600: …` and `--sy-text: var(--sy-color-900)`.
The same holds for the `:root` and swap-class output of `sylament_styles()`, and for the slot variables the component stylesheets read.

The reasoning is in [`styling.md`](../../internals/styling.md#why-are-per-instance-values-inline-variables) and is not color-specific: custom properties inherit, `--primary-600` and `--text` are among the most common token names in the wild, and Sylament embeds into a page it does not own, so one `:root { --text: … }` in the host app would repaint every Sylament component.
The porting cost is close to nil, because component CSS reaches palettes through `@apply bg-color-600` and the `@theme inline` bridge makes the two spellings identical.
Filament's per-component stylesheets name a palette variable directly only inside the `color-mix()` expressions of `callout.css` and notifications' `notification.css`, and in the selected-row `inset-shadow-[…var(--primary-600)]` utilities of tables' `row.css`; the notification port writes them as `var(--sy-color-400)` and `var(--sy-gray-900)`, the tables port paints the same edge with `bg-primary-600` / `bg-primary-500` in `table.css`, and the callout gains the same prefix when it is ported.

### The policy cache key is the class name, not a serialization

Filament keys its two per-component caches on `serialize($component)` when it is handed an instance.
Sylament keys on `$component::class`.

It has to.
A Sylament policy is a container service holding a `ColorManager`, which holds the container; `serialize()` would walk that whole graph, and `ContainerBuilder` is not serializable.
The key is not lossy either, because a policy carries no per-instance state: the one variant Filament expresses as constructor state, the outlined button, is [a subclass here](color-policies.md#the-outlined-button-is-a-subclass-not-a-constructor-flag), so the class *is* the whole identity.
A policy instance is pinned to be cached apart from a sibling policy sharing its dependencies.

### The CSS color sanitizer is a method on the manager and drops rather than nulls

Filament's `getComponentCustomStyles()` passes each shade through the `Str::sanitizeCssColor` macro, which accepts only recognized color syntaxes and returns `null` for anything else, coerced to `''`.
The macro's own port is [`sanitize_css_color()`](helpers.md#sanitize_css_color-is-the-second-macro-that-lands-as-a-helper) in `helpers.php`; the two emitters, the manager's `getComponentCustomStyles()` and [`ColorExtension::sylamentStyles()`](../../../packages/support/src/Twig/Extension/ColorExtension.php), call the manager's own `sanitizeCssColor()` instead, which asks only whether the whole string is safe to interpolate.

It is one allow-list regex over the whole value (`[a-zA-Z0-9\s.,%()#/-]`), and any value carrying a character outside it (a quote, a semicolon, a brace, an angle bracket) is dropped whole, returning `''`.
That is the security boundary for both sinks, because the value is interpolated raw into a `style` attribute by `getComponentCustomStyles()` and into a `<style>` element by `sylament_styles()`.
Palette *names* are stripped separately with `[^a-zA-Z0-9_-]`; shade keys are not stripped at all, because [the grid check](#a-registered-palette-must-fill-the-shade-grid-exactly) has already rejected anything that is not one of the grid's integers.

### `sylament_styles()` carries a nonce it is handed

`sylament_styles(nonce: …)` writes the nonce, escaped, on the `<style>` element it emits, so the palette applies under a `style-src` that allows only nonced inline styles; with no nonce the element carries none, with nothing to emit there is no element to carry it, and the `<link>`s carry none, a plugin's included: a nonce on a `<link rel="stylesheet">` would satisfy `style-src` too, but the links pass the documented policy through its `'self'` source, so they rely on it.
Filament's `renderStyles()` nonces only the `<script>` that carries `window.filamentData`, never its `<style>`; the nonce on the `<style>` is a Sylament addition, because under `style-src 'self' 'nonce-…'` an un-nonced `<style>` does not apply, so the palette would silently not paint.
The function generates no nonce: the panels Document passes the one a CSP bundle's `csp_nonce('style')` answers ([routing.md](../panels/routing.md#a-panel-page-runs-under-a-nonce-policy-with-strict-dynamic-and-inline-style-attributes)), and an application's own base template passes it the same way.

### `sylament_styles()` emits only the delta over the shipped CSS floor

Filament's `AssetManager::renderStyles()` emits a `:root` block for **every** palette in the registry and a swap class for every non-default name, because its compiled `theme.css` defines no palette values at all.
A Filament page that omits `@filamentStyles` has no colors.

Sylament keeps the six default palettes in the shipped stylesheet ([styling.md on the CSS floor](../../internals/styling.md#why-are-the-default-palettes-defined-twice)), so `sylament_styles()` emits only what a consumer added on top: a `:root` override for a palette redefined or newly named, a `.sy-color-<name>` swap class for a name the stylesheet has none for, and **no `<style>` element**, only the stylesheet links, when no palette differs from the floor.

Two consequences follow from the floor and the registry being separate.
Overriding a `--sy-<palette>-<shade>` token in an application's own CSS changes the value painted but not the shade a policy picks, because the policies measure the palette `ColorManager` holds, so anything beyond a nudge is registered instead.
And a theme an application compiles from the source entry carries the same floor, since it imports `core.css`, so the function's delta applies over a theme exactly as over the precompiled sheet.

The trade is deliberate.
The floor keeps the six default palettes painting from the stylesheet alone, so a palette `<style>` that is empty, or that a `style-src` without its nonce blocks, costs only what a consumer registered, never the shipped colors.
The cost is that the six palettes exist twice, once in `ColorManager::DEFAULT_COLORS` and once in support's `core.css`, which [`CssPaletteFloorTest`](../../../tests/Architecture/CssPaletteFloorTest.php) keeps in step.

### The theme is an argument, where Filament's panel layout links its own

Filament's `@filamentStyles` prints the registered stylesheets and the palette, and the panel layout links the panel's theme itself, from `filament()->getTheme()`.
Here the stylesheet is `sylament_styles()`'s `theme` argument, a path or a `Theme`, which replaces Sylament's sheet and keeps the fonts sheet and palette beside it, so the panels Document passes `panel.getTheme` ([panel.md](../panels/panel.md#a-panels-theme-replaces-sylaments-sheet)) and an application's own page passes the path of its own compiled theme.
The function reads no panel state, so support needs neither a panel nor a configuration key to know which sheet a page wants.
