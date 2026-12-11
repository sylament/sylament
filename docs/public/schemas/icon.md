---
title: Icon
description: Show an icon in a schema, with a size and a color.
---

`Icon` is a schema component of the schemas package (`sylament/schemas`) that draws one icon.

Create one with `Icon::make()` and the icon, which is an icon's name, a case of a backed enum or a `Markup` holding an SVG.
[Icons](../styling/icons.md#naming-an-icon) explains how to name an icon.
A case of a backed enum that implements `ScalableIcon` names its icon for the size the component draws it at, as [Icons](../styling/icons.md#giving-an-icon-enum-a-glyph-per-size) explains.
A `Template` renders a Twig template into the icon, as [Text](../support/text.md#rendering-a-template-as-a-text) explains.
The example draws Heroicons' information icon in the default size and color.

<Example name="schemas/icon/simple" />

`tooltip()` gives an icon a tooltip, the text the browser shows while the user hovers over the icon, as [Action features](../actions/actions.md#adding-a-tooltip) explains.

[Component features](components.md) explains the names every schema component has, such as `hidden()`, `visible()` and `record()`.

## Sizing the icon

`size()` sets the size of an icon to a case of `IconSize`, or to its value, `'xs'` to `'2xl'`.
The cases are `ExtraSmall`, `Small`, `Medium`, `Large`, `ExtraLarge` and `TwoExtraLarge`, drawn 0.75, 1, 1.25, 1.5, 1.75 and 2 rem wide and high.

An action and a section set the size of their icon with `iconSize()`, which takes the same cases, as [Icons](../styling/icons.md#sizing-an-icon) explains.

An icon with no `size()` is drawn as `Medium`.
The example draws a calendar icon in each size, the smallest first.

<Example name="schemas/icon/size" />

## Coloring the icon

`color()` paints an icon in a color, as [Colors](../styling/colors.md#coloring-a-component) explains.
An icon with no `color()` is gray, and `color('gray')` paints the same.
Any other palette paints the icon in its 500 shade, and in its 400 shade in dark mode.
The example draws an information icon in the default gray, then a check, a warning and an error icon in `success`, `warning` and `danger`.

<Example name="schemas/icon/color" />
