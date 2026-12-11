---
title: Color column
description: Show a CSS color value of each row as a swatch, and let the user copy it.
---

`ColorColumn` is a table column of the tables package (`sylament/tables`) that shows a CSS color as a swatch.

Create one with `ColorColumn::make()` and the name of a property of the table's records that holds the color.
List it in the table's `columns()`, as [Table](table.md) explains.

A name that reaches several values, such as `tags.color` on a post, draws one swatch for each.
[Column features](columns.md#naming-the-value-a-column-shows) explains how a name reaches them.

A swatch is a rounded square painted with the value.
A hex value such as `#7c3aed`, a keyword such as `teal` and a function such as `rgb()`, `hsl()` or `oklch()` all paint it.
A backed enum case paints the value it holds.
Any other value draws an empty square, and a cell with no value draws none.
The example lists the name of each tag and draws its hex color as a swatch.

<Example name="tables/color-column/simple" record="Tag" />

The preview binds the table to the tags.

[Column features](columns.md) explains the names every column has, such as sorting, searching and a tooltip.
[Column features](columns.md#copying-the-value) explains `copyable()`, which lets the user click a swatch to copy its color.
[Column features](columns.md#wrapping-the-content) explains `wrap()`, which lets the swatches of a cell break onto several lines.
