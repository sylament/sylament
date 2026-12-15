---
title: Themes
description: Build your own version of Sylament's stylesheet, add stylesheets and change the font.
---

A theme is your own build of Sylament's stylesheet, which Tailwind CSS compiles from Sylament's source with your changes.
A page then links the theme in place of the stylesheet Sylament ships.

`theme()` in the `panel()` method of a panel provider, which [Panel](../panels/panel.md) explains, links a compiled theme on every page of the panel.
It takes the compiled file's AssetMapper path, such as `'styles/backoffice-theme.css'`, a URL, or a `Theme` asset.
The example links the backoffice panel's compiled theme.

<Example name="styling/themes/panel" no-preview />

Every page of the panel fails to render, naming the theme, when its path is not an asset AssetMapper serves.
`sylament:check` reports a theme whose path no asset path holds, such as one not compiled yet, before a page does, as [Checking the setup](../getting-started/installation.md#checking-the-setup) explains.

## Creating a theme

`make:sylament-theme` writes the source of a theme for the panel you name:

```console
php bin/console make:sylament-theme backoffice
```

The command runs only where [MakerBundle](https://symfony.com/bundles/SymfonyMakerBundle/current/index.html) is enabled, which a Symfony application does in its development environment, as [Installation](../getting-started/installation.md#installing-makerbundle) explains.

The source is `tailwind/backoffice-theme.css`, outside the paths AssetMapper serves.
It imports Sylament's source stylesheet from `vendor/`, and lists your `src/` and `templates/` directories for Tailwind to scan for the classes you use.
Add your `@theme` values and your own rules after those lines.

The command then prints how to compile the source, with the [Tailwind CLI](https://tailwindcss.com/docs/installation/tailwind-cli) from version 4.1 on:

```console
tailwindcss --input tailwind/backoffice-theme.css --output assets/styles/backoffice-theme.css --minify
```

With [TailwindBundle](https://symfony.com/bundles/TailwindBundle/current/index.html) (`symfonycasts/tailwind-bundle`) installed, the source is `assets/styles/backoffice-theme.css` instead.
List it under `symfonycasts_tailwind.input_css`, and build it by its path:

```console
php bin/console tailwind:build assets/styles/backoffice-theme.css
```

The command prints the `theme()` line to add last, and leaves your panel provider for you to edit once the theme is compiled.

| Option | What it does |
| --- | --- |
| `panel`, `--panel` | The id of the panel the theme is for; left out, the only panel, else the command asks, with the default panel preselected |
| `--force`, `-F` | Overwrites a source that already exists |

## Linking Sylament's styles outside a panel

`sylament_styles()` prints the stylesheet links a page of your own needs: Sylament's stylesheet and fonts, and the palettes that `sylament.colors` sets, as [Colors](colors.md#changing-the-colors) explains.
Call it in the `<head>` of your layout, before your own stylesheets, so that yours override it:

```twig
{# templates/base.html.twig #}
<head>
    {{ sylament_styles() }}
</head>
```

Give it your compiled theme as `theme`, `{{ sylament_styles(theme: 'styles/backoffice-theme.css') }}`, to link the theme in place of Sylament's stylesheet.

`sylament_styles()` also takes `assets`, a list of `Css` assets to link after Sylament's sheets.
It adds the attributes in `attributes` to each tag it prints.
It gives `nonce` to the `<style>` tag holding the palettes, for a Content Security Policy.

## Using Sylament's palettes in your own Tailwind build

Sylament's `tailwind-bridge.css` makes your own Tailwind utilities paint with Sylament's palettes and follow its dark mode, without compiling Sylament's stylesheet into yours.

Import it into your application's Tailwind entry, after Tailwind itself:

```css
/* assets/styles/app.css */
@import "tailwindcss";
@import "../../vendor/sylament/support/assets/src/styles/tailwind-bridge.css";
```

Your `bg-primary-600` then paints Sylament's `primary` palette, a panel's own included, and your `dark:` utilities apply when Sylament's dark mode is on.
The bridge maps the six default palettes and the dark mode only, so your spacing, radius and type stay your own.

## Adding a stylesheet

`sylament.stylesheets` adds stylesheets to every page that calls `sylament_styles()`, each by an id under the name of the package it belongs to:

```yaml
# config/packages/sylament.yaml
sylament:
    stylesheets:
        app:
            print: 'styles/print.css'
        acme/blog:
            blog: false
```

A stylesheet is an AssetMapper path or a URL, linked after Sylament's own.
A stylesheet that selects `sy-` classes and sets `--sy-` tokens needs no build, as [CSS classes and tokens](../customization/css.md#adding-your-stylesheet) explains.
An id a package already registers replaces that package's stylesheet in place, and `false` removes it.

`assets()` in the `panel()` method of a panel provider adds `Css` assets to that panel's pages only.
The example adds a stylesheet for post cards to the blog panel.

<Example name="styling/themes/assets" no-preview />

Every page of the panel fails to render, naming the stylesheet, when its path is neither an absolute URL nor an asset AssetMapper serves.
`sylament:check` reports such a stylesheet, naming the panel and the path, before a page does.

## Changing the font

`font()` in the `panel()` method of a panel provider sets the font of the panel's pages, which is Inter by default.

It loads the font you name from [Bunny Fonts](https://fonts.bunny.net/), through `BunnyFontProvider`.
The example sets the magazine panel's font to Lora.

<Example name="styling/themes/font" no-preview />

`font()` takes the class of another font provider as `provider`, from `Sylament\Panels\FontProviders\`.
`GoogleFontProvider::class` loads from Google Fonts, and `LocalFontProvider::class` links a stylesheet of your own, given as `url` and printed as written.
`font()` preloads the font files listed in `preload`.

A provider of your own implements `Sylament\Panels\FontProviders\Contracts\FontProvider`, whose `getHtml()` returns, as a Twig `Markup`, the tags that load a family.
The panel builds it with `new`, so its constructor takes no argument.

| Method | What it does |
| --- | --- |
| `monoFont()` | Sets the monospaced font, with the same arguments as `font()` |
| `serifFont()` | Sets the serif font, with the same arguments as `font()` |
