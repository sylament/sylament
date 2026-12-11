---
title: Text
description: Show a piece of text in a schema, with a size and a color.
---

`Text` is a schema component of the schemas package (`sylament/schemas`) that shows a piece of text in a `span`.

Create one with `Text::make()` and its content.
The example shows the sentence "Orders placed before 2 pm ship the same day." in gray.

<Example name="schemas/text/simple" />

A string is escaped, so HTML in it shows as its tags.
A message made by `t()` is translated, as [Text](../support/text.md#translating-a-text) explains.
A `Markup` is shown as HTML, as [Text](../support/text.md#writing-html-in-a-text) explains.
A `Template` renders a Twig template, as [Text](../support/text.md#rendering-a-template-as-a-text) explains.

A string or a message among a schema's components becomes a `Text`.
Call `Text::make()` yourself to set its size, its color or another of its names.

`weight()` and `fontFamily()` set its font weight and font family, as they do on a table's `TextColumn`, which [Text column](../tables/text-column.md#setting-the-font-weight-and-family) explains.
[Component features](components.md) explains the names every schema component has, such as `hidden()`, `disabled()`, `record()` and `extraAttributes()`.

## Sizing the text

`size()` sets the size of the text to a case of `TextSize`: `ExtraSmall`, `Small`, `Medium` or `Large`.
A text with no `size()` is drawn as `Small`.
The example draws the same sentence in the four sizes, the smallest first.

<Example name="schemas/text/size" />

## Coloring the text

`color()` paints the text in a color by its name, as [Colors](../styling/colors.md#coloring-a-component) explains.
A text with no `color()` is gray, and `color('gray')` paints the same.
`color('neutral')` paints the text near black, and white in dark mode, though no palette is named `neutral`.
A registered name, such as `danger`, paints the shade of its palette that stays readable on the page's background.
The example draws three order statuses, in the default gray, in `danger` and in `success`, then a total in `neutral`.

<Example name="schemas/text/color" />
