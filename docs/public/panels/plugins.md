---
title: Plugins
description: "Add resources, pages, stylesheets and settings to a panel from a plugin class, and ship it in a Symfony bundle."
---

A plugin is a class that extends `Sylament\Panels\Plugin`, which `sylament/panels` provides, and adds resources, pages, stylesheets or settings to a panel.
`Plugin` implements `Sylament\Panels\Contracts\Plugin`, the interface that `plugin()` takes, which declares `getId()`, `register()` and `boot()`.

Create a plugin as a class that extends `Plugin`, in `src/Plugins/` under the `App\Plugins` namespace.
It must write `getId()` and `register()`.
`getId()` returns the plugin's ID, which must be unique among the plugins of a panel.
`register()` adds what the plugin brings to the panel it receives.
`boot()` does nothing until you write it, and runs on each request the panel serves.
The example is a blog plugin that adds the resources it finds in the `Blog/Resources` directory beside its class.

<Example name="panels/plugins/blog-plugin" no-preview />

## Adding the plugin to a panel

`plugin()`, called in the `panel()` method of a panel provider that [Panel](panel.md) explains, adds a plugin to the panel.
It takes the plugin that `make()` returns.
`make()` builds the plugin through the container, so its constructor can take services, and each call returns a new plugin.
Two panels that each call `make()` therefore hold two plugins, each configured by its own calls.
A plugin must be a service, because `make()` throws for a class that is none.
Symfony's default service configuration registers the classes of `src/`, as [Service Container](https://symfony.com/doc/current/service_container.html) explains.
Autoconfiguration tags each plugin with `SylamentPanelsBundle::PLUGIN_TAG`, and a plugin service you define by hand is tagged too.

`plugin()` runs the plugin's `register()` at once, and then stores the plugin under its ID.
A second plugin with an ID the panel holds throws a `LogicException` that names the plugin holding it, before its `register()` runs.
The panel keeps its plugins in the order they are added.
The example adds the blog plugin to the journal panel.

<Example name="panels/plugins/plugin" no-preview />

| Method | What it does |
| --- | --- |
| `plugins()` | Adds a list of plugins with `plugin()`, in the order of the list |

## Registering what the plugin adds

`register()` calls the setters of the `Panel` it receives, as a panel provider does.
It adds resources and pages with `discoverResources()` and `discoverPages()`, which [Resources](resources.md#adding-the-resource-to-a-panel) and [Pages](pages.md#adding-the-page-to-a-panel) explain.
It adds render hooks with `renderHook()`, as [Render hooks](../customization/render-hooks.md#registering-a-hook-for-one-panel) explains.
`plugin()` calls `register()` while the provider builds the panel, once per process, as the provider's `panel()` runs.
What a plugin sets there holds for every request, and what depends on the request goes in `boot()`.
A setter you chain on the plugin in the provider, before you add it, has run by then, so `register()` can read it.

`register()` reads no panel except the one it receives.
`Resource::getPanel()`, `Page::getPanel()` and `get()` without a panel throw a `LogicException` while the panels are built, and so does `CurrentPanel::get()` on a request a panel serves.
Keep per-request state out of the plugin's properties, because the panel and its plugins live as long as the process.
The example adds the resources of a newsletter plugin from the directory beside its class, and its archive pages only when the provider calls `withArchive()`.

<Example name="panels/plugins/register" no-preview />

## Configuring the plugin per panel

A plugin takes its settings through methods of its own.
Each keeps its value in a property and returns `static`, so the provider chains it after `make()`.
Each panel holds its own plugin object, so two panels configure the same plugin apart.
The example is a comments plugin with a `moderated()` setting.

<Example name="panels/plugins/comments-plugin" no-preview />

The provider chains the setting between `make()` and `plugin()`.
The example turns moderation on for the community panel, which serves the `CommentRules` page.

<Example name="panels/plugins/comments" no-preview />

`get()` returns the plugin of its class that the panel holds, so the plugin's pages and actions read its settings there.
It returns the first plugin of the panel that is an instance of the class, and throws a `LogicException` when there is none.
Without an argument, `get()` reads the panel that serves the request.
It answers while a page of the panel renders, in the live requests of its pages, relation managers, sidebar and topbar, in global search, and while a Live Component of your own inside a panel page renders or runs an action on a live request.
It throws in a console command, in a Live Component of your own rendered outside a panel page, and in what that component builds while it hydrates on a live request, such as the `table()` of a filterable table, where no panel is current yet.
There, pass the panel as `get($panel)`, and read one from the registry as [Panel](panel.md#reading-the-current-panel) shows.
The example is a page that tells the editors how the current panel treats comments, from the plugin's setting.

<Example name="panels/plugins/comment-rules" no-preview />

## Booting the plugin on each request

`boot()` runs once for each request a route of the panel serves, before the page is built.
It runs on each live request of the panel's pages too.
The plugins boot in the order the panel holds them, and the panel's `bootUsing()` callbacks, which [Panel](panel.md#running-code-when-the-panel-boots) explains, run after the last one.
Configure there what depends on the request, with `configureUsing()` as [Global settings](../support/global-settings.md#configuring-components-for-one-panel) explains.
A setting made in `boot()` applies to that panel's requests alone.
The example stripes the rows of every table of the panels that hold the plugin, with the `striped()` that [Table](../tables/table.md#striping-the-rows) explains.

<Example name="panels/plugins/striped-tables-plugin" no-preview />

> [!WARNING]
> Never call a `Panel` setter or write a static property in `boot()`.
> The panel is built once per process.
> In a worker, a setter that fills a list, such as `pages()`, then adds to it again on every request.

The panels package's [Testing](testing.md#testing-a-plugin) page explains how a test boots the panel a plugin runs in.

A plugin that needs another plugin never adds it itself, because the application's own `plugin()` call for it would then throw as a duplicate ID.
It checks in `boot()`, when the panel holds every plugin, whether the other plugin's ID is among them.
The example throws when the reactions plugin runs on a panel without the comments plugin.

<Example name="panels/plugins/reactions-plugin" no-preview />

## Shipping a theme as a plugin

A theme plugin restyles the panel from its `register()`, with the same setters an application calls in its provider.
It sets the palettes with `colors()` and the font with `font()`, as [Colors](../styling/colors.md#changing-the-colors-of-one-panel) and [Themes](../styling/themes.md#changing-the-font) explain.
Set the palettes there rather than in CSS.
A color policy picks each component's shade from the palette `colors()` names, as [Color policies](../customization/color-policies.md#writing-a-color-policy) explains.
A palette written in CSS does not change the shade it picks.
It adds its stylesheet with `assets()`, as [Themes](../styling/themes.md#adding-a-stylesheet) explains.

The second argument of `assets()`, `$package`, names the package the sheets belong to, and a plugin passes its Composer name.
The sheets of one package print together, and the packages print in the order `assets()` first names them, which is the order of the plugins.
The sheet prints after Sylament's stylesheet, or after the panel's `theme()`, which [Themes](../styling/themes.md) explains, when it sets one.
Write its rules in `@layer components`, where Sylament's own rules are, and a rule of equal specificity wins because the sheet prints later.

Several themes stack in the order of the plugins.
The later sheet wins a tie, and the last `colors()` call that names a color wins.
The example registers a theme that makes the primary color teal, sets the font Lora and adds the sheet `theme.css` of the package `acme/studio-theme`.

<Example name="panels/plugins/studio-theme-plugin" no-preview />

## Packaging the plugin as a bundle

A plugin that ships templates, assets or services is a Symfony bundle in a Composer package of the type `symfony-bundle`.
Flex registers it in `config/bundles.php` when an application requires the package.
The package requires `sylament/panels`, and [Best Practices for Reusable Bundles](https://symfony.com/doc/current/bundles/best_practices.html) explains the rest of its `composer.json`.

```json
{
    "name": "acme/studio-theme",
    "type": "symfony-bundle"
}
```

The bundle class extends Symfony's `AbstractBundle` directly, never `Sylament\Support\SylamentBundle`, which Sylament's own packages extend.
Flex 2.11 registers a bundle only when its class file names Symfony's `Bundle` or `AbstractBundle`.
`prependExtension()` maps the bundle's `assets/dist` directory into AssetMapper under the prefix `@acme/studio-theme`, so the plugin's sheet is `@acme/studio-theme/theme.css`.
`loadExtension()` registers the plugin as a service, as [How to Load Service Configuration inside a Bundle](https://symfony.com/doc/current/bundles/extension.html) explains.
Register it under its class ID with no alias, because the panels package refuses an alias of a plugin class.

The bundle's `templates/` directory is the Twig namespace named after the bundle, here `@AcmeStudioTheme`.
A Stimulus controller the bundle ships is declared under `symfony.controllers` in its `assets/package.json`.
Flex copies it into the application's `assets/controllers.json` only when the package's `composer.json` has the `symfony-ux` keyword.
`sylament:check` warns about a plugin that declares controllers or import map entries without the keyword, as [Installation](../getting-started/installation.md#checking-the-setup) explains.

The example is the bundle of the studio theme, whose class sits in the package's `src/`.

<Example name="panels/plugins/studio-theme-bundle" no-preview />
