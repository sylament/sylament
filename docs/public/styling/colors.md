---
title: Colors
description: Change the palettes components paint with, for the whole application or for one panel.
---

A component takes its color by a name such as `danger`, and the support package (`sylament/support`) resolves the name to a palette of eleven shades.

`color()` sets the name, and the component picks the shades it paints from the palette.
The example paints a delete action red, the palette named `danger`.

<Example name="styling/colors/action" />

## Coloring a component

`color()` colors an action, an [Action group](../actions/action-group.md), a [Notification](../notifications/notification.md#coloring-the-notification), the tags of a [Tags input](../forms/tags-input.md), a schema's [Text](../schemas/text.md) and [Icon](../schemas/icon.md), and a table filter's indicator.
[Action features](../actions/actions.md#drawing-the-action-as-a-button-or-a-link) explains the color an action draws in without one.
[Filters](../tables/filters.md#indicating-the-filters-state) explains the indicator's color.

Six names are registered by default:

| Name | Default palette |
| --- | --- |
| `primary` | Plum |
| `gray` | Zinc |
| `danger` | Red |
| `warning` | Amber |
| `success` | Green |
| `info` | Indigo |

`gray` also paints the neutral surfaces, borders and text of the components.

The example shows an action in each of the six colors.

<Example name="styling/colors/names" />

| Method | What it does |
| --- | --- |
| `defaultColor()` | Sets the color a component takes when `color()` sets none, for a component class of your own to call in its `setUp()` |

## Changing the colors

Set the names you want to change under `sylament.colors`, and every component of the application paints with the new palettes:

```yaml
# config/packages/sylament.yaml
sylament:
    colors:
        primary: !php/const Sylament\Support\Colors\Color::Teal
        danger: '#e11d48'
```

A name you leave out keeps its default palette.

| Method | What it does |
| --- | --- |
| `register()` | Registers names and their colors from code, as `sylament.colors` does from configuration, on the `ColorManager` service your class takes in its constructor; call it before anything renders, because the palettes are read once |

## Changing the colors of one panel

`colors()` in the `panel()` method of a panel provider, which [Panel](../panels/panel.md) explains, changes the names for that panel's pages.
The example makes the customer panel's primary color teal.

<Example name="styling/colors/panel" no-preview />

A panel that `sylament:install` creates, as [Installation](../getting-started/installation.md#installing-sylament-with-a-panel) describes, already names `'primary' => Color::Plum` there.

Each name resolves in layers, a later one winning: the defaults, then `sylament.colors` and `register()`, then the panel's `colors()`.
A panel that sets only `primary` keeps the application's `danger`.

## Adding a color of your own

`sylament.colors` takes a name of your own beside the six default names:

```yaml
# config/packages/sylament.yaml
sylament:
    colors:
        brand: '#0d9488'
```

Pass `'brand'` to `color()` as you pass a default name.
A panel's `colors()` takes a name of your own the same way.

The name reaches the browser through `sylament_styles()`, which prints its palette into the page, as [Themes](themes.md#linking-sylaments-styles-outside-a-panel) explains, and a panel's pages call it for you.

> [!WARNING]
> A name that nothing registered paints nothing, save `neutral` on a [Text](../schemas/text.md#coloring-the-text): the component renders without a color, and no error says why.

## What a color can be

A palette you register under a name is one of three things:

- **A palette constant** of `Sylament\Support\Colors\Color`, such as `Color::Teal`.
  The class holds the 26 palettes of Tailwind CSS's [Colors](https://tailwindcss.com/docs/colors), `Color::Slate` to `Color::Rose`, and `Color::Plum`, Sylament's own.
- **One CSS color** in three- or six-digit hex (`'#0d9488'`, `'#fff'`), `rgb()` with commas or spaces (`'rgb(13, 148, 136)'`, `'rgb(13 148 136)'`) or `oklch()` with its lightness from 0 to 1 or as a percentage (`'oklch(0.6 0.1 185)'`, `'oklch(60% 0.1 185)'`).
  Sylament generates a palette from it that keeps its hue, with a lightness and saturation of its own for each shade.
  The color you give is therefore not necessarily one of the shades.
- **A shade map**, each shade to a color in any of those notations: `[50 => '#f0fdfa', 100 => '#ccfbf1', …, 950 => '#042f2e']`.

`sylament.colors` and a panel's `colors()` take all three.
`color()` takes a name, a palette constant or a shade map, and reads a string as a name.
The example paints an action with Tailwind CSS's Teal palette, which no name holds.

<Example name="styling/colors/palette" />

A shade map must fill the eleven shades exactly: 50, 100, 200, 300, 400, 500, 600, 700, 800, 900 and 950.
A map that misses a shade or adds another throws an `InvalidArgumentException` when a page renders, not when the container compiles.
For a registered name, the message names it: `The color palette [primary] is missing the shades [950].`

| Method | What it does |
| --- | --- |
| `Color::all()` | Returns the 27 palettes, keyed by their lowercase names |
| `Color::generatePalette()` | Returns the palette Sylament generates from one CSS color |
| `Color::hex()`, `Color::rgb()` | Return the palette generated from a hex or an `rgb()` color, as `generatePalette()` does |
| `ColorManager::SHADES` | Lists the eleven shades a shade map must fill |

## Overriding a shade in CSS

Each shade of each registered name is a CSS variable named `--sy-<name>-<shade>`, such as `--sy-primary-600`.

Sylament's stylesheet declares the six default palettes on `:root` inside its `theme` cascade layer.
A rule in your own stylesheet, outside any layer, overrides them:

```css
:root {
    --sy-primary-600: oklch(0.5 0.16 318);
}
```

A variable set in CSS changes the color painted but not the shade a component picks.
Components measure the palette Sylament resolves on the server, from the defaults, `sylament.colors` and `colors()`.
For more than a small change, change the color through `sylament.colors` or `colors()` instead, so the shades are picked for the new palette.

## How a component picks its shades

Palettes do not share a lightness curve, so text that reads well on one palette's button can be unreadable on another's.
A filled button therefore measures the contrast of each palette's shades, and picks its background and text shades per palette.
A color of your own gets the same treatment.
A color policy picks the shades of each element, as [Color policies](../customization/color-policies.md) explains.

The example shows a Plum button with white text beside an Amber one, which is too pale for white text and takes dark text instead.

<Example name="styling/colors/contrast" />
