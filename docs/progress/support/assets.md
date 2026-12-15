---
description: 'The asset classes a plugin or panel names a stylesheet with, `Asset`, `Css` and `Theme`, and the `sylament.stylesheets` configuration that registers a sheet on every page.'
ports:
  - vendor/filament/support/src/Assets/Asset.php
  - vendor/filament/support/src/Assets/Css.php
  - vendor/filament/support/src/Assets/Theme.php
  - vendor/filament/support/src/Assets/Js.php
  - vendor/filament/support/src/Assets/AlpineComponent.php
  - vendor/filament/support/src/Assets/Font.php
owns:
  - packages/support/src/Assets/
---
# Assets (support)

[`Asset`](../../../packages/support/src/Assets/Asset.php), [`Css`](../../../packages/support/src/Assets/Css.php) and [`Theme`](../../../packages/support/src/Assets/Theme.php) are Filament's asset classes as value objects: an id, a path and the package that registered it.
A path is an AssetMapper logical path (`@acme/blog/styles/blog.css`, or an application path such as `styles/blog.css`) or a remote URL.
A panel takes `Css` sheets through [`Panel::assets()`](../panels/panel.md#a-panels-sheets-are-a-panel-value-the-document-reads-at-render) and a `Theme` through [`Panel::theme()`](../panels/panel.md#a-panels-theme-replaces-sylaments-sheet); every page takes the sheets `sylament.stylesheets` configures, and [`sylament_styles()`](color-manager.md#sylament_styles-links-every-stylesheet-in-a-fixed-order) prints both.

## Surface

| Feature | Ports | Status | Blocked by | Detail |
| --- | --- | --- | --- | --- |
| [`Asset`](../../../packages/support/src/Assets/Asset.php): `__construct()`, `make()`, `getId()`, `getPath()`, `package()`, `getPackage()`, `isRemote()` | [`Assets/Asset.php`](../../../vendor/filament/support/src/Assets/Asset.php) | done | — | [diverges](#make-builds-an-asset-with-new-not-through-the-container) |
| [`Css`](../../../packages/support/src/Assets/Css.php) | [`Assets/Css.php`](../../../vendor/filament/support/src/Assets/Css.php) | done | — | — |
| [`Theme`](../../../packages/support/src/Assets/Theme.php) | [`Assets/Theme.php`](../../../vendor/filament/support/src/Assets/Theme.php) | done | — | — |
| `Asset::loadedOnRequest()` / `isLoadedOnRequest()` | [`Assets/Asset.php`](../../../vendor/filament/support/src/Assets/Asset.php) | skipped | — | [diverges](#a-sheet-loads-with-the-page-never-on-request) |
| `Asset::getVersion()` / `getInstalledVersion()` / `isDevVersion()` | [`Assets/Asset.php`](../../../vendor/filament/support/src/Assets/Asset.php) | skipped | — | [diverges](#assetmapper-serves-and-versions-the-file-so-no-publish-or-version-member-is-ported) |
| `Asset::getPublicPath()`, `Css::relativePublicPath()` / `getRelativePublicPath()` / `getHref()` | [`Assets/Asset.php`](../../../vendor/filament/support/src/Assets/Asset.php), [`Assets/Css.php`](../../../vendor/filament/support/src/Assets/Css.php) | skipped | — | [diverges](#assetmapper-serves-and-versions-the-file-so-no-publish-or-version-member-is-ported) |
| `Css::html()` / `getHtml()` | [`Assets/Css.php`](../../../vendor/filament/support/src/Assets/Css.php) | skipped | — | [diverges](#sylament_styles-prints-the-tag-so-a-sheet-carries-no-html) |
| `Js` | [`Assets/Js.php`](../../../vendor/filament/support/src/Assets/Js.php) | skipped | — | [diverges](#plugin-javascript-is-a-stimulus-controller-so-js-and-alpinecomponent-are-not-ported) |
| `AlpineComponent` | [`Assets/AlpineComponent.php`](../../../vendor/filament/support/src/Assets/AlpineComponent.php) | skipped | — | [diverges](#plugin-javascript-is-a-stimulus-controller-so-js-and-alpinecomponent-are-not-ported) |
| `FilamentAsset::registerScriptData()` | [`AssetManager::registerScriptData()`](../../../vendor/filament/support/src/Assets/AssetManager.php), printed by `renderScripts()` | skipped | — | [diverges](#script-data-reaches-a-controller-through-its-own-markup-so-registerscriptdata-is-not-ported) |
| `FilamentAsset::registerCssVariables()` | [`AssetManager::registerCssVariables()`](../../../vendor/filament/support/src/Assets/AssetManager.php), printed by `renderStyles()` | skipped | — | [diverges](#css-variables-come-from-the-plugins-stylesheet-so-registercssvariables-is-not-ported) |
| `Font` | [`Assets/Font.php`](../../../vendor/filament/support/src/Assets/Font.php) | todo | — | [detail](#font-waits-for-a-consumer) |
| [`sylament.stylesheets`](../../../packages/support/src/SylamentSupportBundle.php): app-wide sheets keyed by package, then by id | [`FilamentAsset::register()`](../../../vendor/filament/support/src/Assets/AssetManager.php) in a service provider | done | — | [semantics](#app-wide-sheets-merge-in-reverse-bundle-order-and-the-application-replaces-a-plugins-sheet-in-place-and-appends-its-own) · [semantics](#false-drops-a-sheet-and-any-other-non-path-fails-the-build) |

## Details

### `Font` waits for a consumer

Filament's `Font` names a directory of font files whose `index.css` it links as a `Css`.
A panel's fonts already arrive through `Panel::font()`, `monoFont()` and `serifFont()` ([panel.md](../panels/panel.md#the-document-prints-the-panels-favicon-fonts-and-sidebar-width-in-its-head)), and no code registers a font asset, so `Font` is ported once something does.

## Semantics

### App-wide sheets merge in reverse bundle order, and the application replaces a plugin's sheet in place and appends its own

A plugin bundle registers a sheet for every page by prepending configuration from its `prependExtension()`: `$container->prependExtensionConfig('sylament', ['stylesheets' => ['acme/blog' => ['blog' => '@acme/blog/styles/blog.css']]])`.
The node is keyed by package, then by id, as `FilamentAsset::register($assets, $package)` keys Filament's registry, and both levels keep a key as written (`normalizeKeys(false)`), so `acme/studio-theme` and `studio-theme` stay dashed.
`sylament_styles()` prints the sheets in the order the merged configuration holds them, a ruling chosen over registration order for the reason the last line gives.
Each bundle's `prependExtensionConfig()` puts its configuration in front of what the bundles registered before it prepended, so the first bundle in `config/bundles.php` prints last and wins a tie, as it wins every other key a bundle prepends (`sylament.colors`, `sylament.icons`).
The application's own `config/packages/sylament.*` is processed after every prepended layer: it replaces a plugin's path by the same package and id, keeping that sheet's position, and appends the packages and ids it adds.
True registration order is unreachable without breaking "the application wins": a bundle that feeds the node through the non-prepending `extension()` call instead lands after the application and beats its override, which [plugins.md](../panels/plugins.md#these-mistakes-fail-silently) lists as a silent mistake.

### `false` drops a sheet, and any other non-path fails the build

An application removes a plugin's sheet with `false` under its package and id; the node unsets the entry during processing, so the sheet never reaches the page.
Any other value that is no string, `null` included, fails the container build with `A stylesheet is an AssetMapper logical path or a URL, or false to drop the one a plugin registered under that id`, because it would otherwise survive the merge and break the render of every page.
A package or an id that is a number, which an id-less list or a numeric id becomes in PHP, fails the build too, naming the key and saying each sheet is keyed by package, then by id, because `Asset::make()` takes a string id.
A path string is checked when the page renders, by [the path rule](color-manager.md#a-stylesheet-path-assetmapper-does-not-know-fails-loudly-and-a-remote-url-prints-unchanged), because the compiled asset map is not known while the container builds.

## Divergences

### `make()` builds an asset with `new`, not through the container

Filament's `Asset::make()` is `app(static::class, ['id' => $id, 'path' => $path])`, a container build Laravel can do for any class.
An asset holds no service, so Sylament's `make()` is `new static($id, $path)`, and the final constructor keeps that safe for every subclass, as Filament's does.

### A sheet loads with the page, never on request

Filament's `loadedOnRequest()` keeps a sheet out of the page head for Alpine's `x-load-css` to fetch when a component needs it.
Sylament has no Alpine loader; a sheet that only one component needs is imported by that component's Stimulus controller, which AssetMapper loads with the controller.

### AssetMapper serves and versions the file, so no publish or version member is ported

Filament's `filament:assets` command copies each asset to `public/` under `getRelativePublicPath()`, and `getHref()` appends `?v=<getVersion()>` from Composer's installed version.
AssetMapper serves a bundle's `assets/dist` from its logical path and fingerprints every URL it prints, in development and in the compiled manifest alike, so there is no copy step to name a public path for and no version to append.

### `sylament_styles()` prints the tag, so a sheet carries no HTML

Filament's `Css::html()` lets a sheet carry its own `<link>` markup, the arm Vite output takes, and `getHtml()` builds the tag otherwise.
Here the tag is the [`Styles` partial](../../../packages/support/templates/partials/Styles/index.html.twig)'s, which writes every sheet's `<link>` with Sylament's own attributes, so a sheet's markup cannot drift from Sylament's; there is no Vite output to carry.

### Plugin JavaScript is a Stimulus controller, so `Js` and `AlpineComponent` are not ported

Filament's `Js` registers a script tag and `AlpineComponent` a lazily loaded Alpine component.
A plugin's JavaScript is a Stimulus controller its `assets/package.json` declares, which Flex adds to the application's `controllers.json` ([plugins.md](../panels/plugins.md#a-plugin-ships-as-a-symfony-bundle-flex-registers)), and Sylament has no Alpine.

### Script data reaches a controller through its own markup, so `registerScriptData()` is not ported

Filament's `registerScriptData()` merges an array per package into `window.filamentData`, which `renderScripts()` prints in an inline script before Filament's own.
Sylament ships no `window.filamentData`-style registry, and its two inline scripts carry only stored state: support's [`ThemeScript` partial](../../../packages/support/templates/partials/ThemeScript/index.html.twig) the theme ([theme-switcher.md](theme-switcher.md#the-first-paint-is-one-script-and-it-agrees-with-the-controller)) and panels' `SidebarScript` partial the sidebar's ([layout-templates.md](../panels/layout-templates.md#the-sidebars-stored-state-is-applied-by-a-head-script-before-the-first-paint)), so there is nothing for the data to merge into.
Data that belongs to an element reaches its controller as a Stimulus value the controller's own template renders, as every Sylament controller reads its texts and settings.
Page-wide data goes in a `<script type="application/json" id="…">` that a render hook prints, `panels::body.end` on a panel page, and the controller reads it with `JSON.parse()`; a data block executes nothing, so it needs no CSP nonce.

### CSS variables come from the plugin's stylesheet, so `registerCssVariables()` is not ported

Filament's `registerCssVariables()` merges variables per package, which `renderStyles()` prints as `:root` declarations in an inline `<style>` beside the colour palettes.
Sylament's palettes already reach the page through `sylament_styles()` ([color-manager.md](color-manager.md#sylament_styles-links-every-stylesheet-in-a-fixed-order)), so a plugin writes only its own variables.
A static one goes in the plugin's own stylesheet, under a prefix of its own, since only `--sy-` tokens are Sylament's.
One computed per request goes in a `<script type="application/json">` data block that a render hook prints, as [page-wide data does](#script-data-reaches-a-controller-through-its-own-markup-so-registerscriptdata-is-not-ported), and the plugin's Stimulus controller applies it with `element.style.setProperty()`, because under Turbo Drive a page keeps the Content Security Policy of its first full load and a later page's `<style>` with a new nonce is refused (without a policy Turbo keeps the earlier page's head styles), while CSSOM writes are not governed by `style-src`.
