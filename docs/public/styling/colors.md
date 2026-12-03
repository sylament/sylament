---
title: Colors
description: Change the palettes components paint with, for the whole application or for one panel.
---

A component takes its color by name, and the support package (`sylament/support`) resolves the name to a palette.
`color('danger')` on an action paints it with the palette named `danger`.
Six names are registered by default.

| Name | Default palette |
| --- | --- |
| `primary` | Plum |
| `gray` | Zinc |
| `danger` | Red |
| `warning` | Amber |
| `success` | Green |
| `info` | Indigo |

`gray` also paints the neutral surfaces, borders and text of the components.
An action renders Sylament's Twig button and passes it the name from `color()`.
The example shows that button in each of the six colors, named through its `color` prop.

<Example name="styling/colors/defaults" />

## Changing a color

For the whole application, set the names you want to change under `sylament.colors`:

```yaml
# config/packages/sylament.yaml
sylament:
    colors:
        primary: !php/const Sylament\Support\Colors\Color::Teal
        danger: '#e11d48'
```

For one panel, pass them to `colors()` in its provider:

```php
use Sylament\Support\Colors\Color;

return $panel
    ->id('admin')
    ->path('admin')
    ->colors([
        'primary' => Color::Teal,
    ]);
```

A panel that `sylament:install` creates already names `'primary' => Color::Plum` there.

Each name resolves in three layers, a later one winning: the defaults, then `sylament.colors`, then the panel's `colors()`.
A panel that sets only `primary` keeps the application's `danger`.
The panel's colors apply to its own pages, and the application's colors apply everywhere else.

## What a color can be

A color is one of three things.

- **A palette constant** of `Sylament\Support\Colors\Color`, such as `Color::Teal`.
  The class holds Tailwind CSS's 26 palettes, `Color::Slate` to `Color::Rose`, and `Color::Plum`, Sylament's own.
- **One color** in hex (`'#0d9488'`), `rgb()` (`'rgb(13, 148, 136)'`) or `oklch()` (`'oklch(0.6 0.1 185)'`).
  Sylament generates a palette from it that keeps its hue, with a lightness and saturation of its own for each shade.
  The color you give is therefore not necessarily one of the shades.
- **A shade map**, each shade to a color in any of those notations: `[50 => '#f0fdfa', 100 => '#ccfbf1', …, 950 => '#042f2e']`.

A shade map must fill the shade grid exactly, with no shade missing and no other shade.
The grid holds the eleven shades 50, 100, 200, 300, 400, 500, 600, 700, 800, 900 and 950.
A map that misses one or adds one throws an `InvalidArgumentException` naming the palette (`The color palette [primary] is missing the shades [950].`).
It throws the first time the palettes are read, which is the first render, not when the container compiles.

## Adding a color of your own

`sylament.colors` takes any name of your own beside the six default names:

```yaml
# config/packages/sylament.yaml
sylament:
    colors:
        brand: '#0d9488'
```

Then use the name wherever a component takes a color, for example `Action::make('publish')->color('brand')`.
A panel's `colors()` takes new names the same way, for its own pages.
A name of your own reaches the browser through `sylament_styles()`, which prints its palette into the page; a panel page calls it for you.
A name that nobody registered paints nothing: the component renders without a color, and no error says why.

## Shades picked per palette

Palettes do not share a lightness curve, so text readable on one palette's button can be unreadable on another's.
A filled button therefore measures the contrast of each palette's shades, and picks its background and text shades per palette.

A filled button on Plum paints shade 600 with white text, in light and dark mode.
Amber is too pale for white text, so in light mode a filled button on it paints shade 400 with shade 900 text.
In dark mode, it paints shade 600 with shade 950 text.
A color of your own gets the same treatment, so you choose a palette and the button picks its shades.
A few palettes have no readable pair in every state: on Red, a filled `danger` button's hover stays under the 4.5:1 contrast asked of text.
The example shows a filled Plum button beside a filled Amber button, each with the text shade picked for its palette.

<Example name="styling/colors/contrast" />

## Overriding shades in CSS

Each shade of each palette is a CSS variable named `--sy-<name>-<shade>`, such as `--sy-primary-600`.
Sylament's stylesheet declares the six default palettes on `:root` inside its `theme` cascade layer.
A rule in your own stylesheet, outside any layer, overrides them:

```css
:root {
    --sy-primary-600: oklch(0.5 0.16 318);
}
```

A variable set in CSS changes the color painted but not the shade a component picks, because components measure the palette configured in PHP.
For more than a small change, change the color through `sylament.colors` or `colors()` instead, so the shades are picked for the new palette.
