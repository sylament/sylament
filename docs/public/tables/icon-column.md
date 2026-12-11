---
title: Icon column
description: Show a value as an icon, a check or a cross for a boolean, or a list of icons.
---

`IconColumn` is a table column of the tables package (`sylament/tables`) that shows the value of each row as an icon.

Create one with `IconColumn::make()` and the name of a property of the table's records, and list it in the table's `columns()`, as [Table](table.md) explains.
An icon column draws nothing for a value that has no icon, so give it one with `icon()`.
`icon()` takes an icon's name, as [Icons](../styling/icons.md#naming-an-icon) explains, or a closure that returns the name for each value.
The example draws a check for a published post, an exclamation mark for one in review and a pencil for a draft.

<Example name="tables/icon-column/simple" record="Post" />

<UtilityInjection set="column" extras="IconColumn::icon" />

The preview binds the table to the posts of the blog.

`icons()` picks the icon from the value: each key is an icon, and its value is the state that shows it.
An entry without a key is the icon for every other state, so list it first, because the last entry that matches wins.
The example draws a check for a published post and a pencil for every other post, the keyless entry listed first.

<Example name="tables/icon-column/icons" record="Post" />

An icon is gray unless it has a color, and [Column features](columns.md#coloring-the-value) explains `color()` and `colors()`, which color each icon.
A value that is a case of an enum implementing `HasIcon`, `HasColor` or `HasLabel` gets its icon, color and screen-reader text from the case.
[Enums](../support/enums.md) explains each of the three interfaces.
[Column features](columns.md) explains the names every column has, such as `sortable()` and `searchable()`.
It also explains the names several columns share, such as `placeholder()` and `wrap()`.

The column hides each icon from assistive technology and writes a visually hidden text beside it.
The text is the icon's tooltip when it has one, which [Column features](columns.md#adding-a-tooltip) explains.
Otherwise it is Yes or No on a boolean column, the label of a case implementing `HasLabel`, or the value itself.

## Showing a boolean as an icon

`boolean()` draws a check icon in the `success` color for a true value and a cross icon in the `danger` color for a false one.
A null value draws nothing.
An `icon()` that gives a value its own icon wins over the check and the cross.
A `color()` that gives it a color wins over `success` and `danger`.
A column named after a property that Doctrine maps as a boolean, such as `featured` on `Post`, is a boolean column without the call.
`boolean()` is needed for a dotted name that passes through an association and for the rows of `records()`, and `boolean(false)` turns the detection off.
The example lists three rows with `records()`, and draws a check beside the two featured posts and a cross beside the other.

<Example name="tables/icon-column/boolean" />

## Changing the true and false icons

`true()` and `false()` set the icon and the color a boolean column draws for a true and for a false value.
`trueIcon()`, `trueColor()`, `falseIcon()` and `falseColor()` set one half each, and each of the six turns the column into a boolean column.
Without them, the column draws `heroicons:check-circle` and `heroicons:x-circle`, which the icon aliases `columns.icon-column.true` and `columns.icon-column.false` replace, as [Icons](../styling/icons.md#aliases-of-the-tables-package) explains.
`trueColor()` and `falseColor()` take a color, as [Colors](../styling/colors.md#what-a-color-can-be) explains.
The example draws a primary check beside each featured post and a gray cross beside the others.

<Example name="tables/icon-column/true-false" record="Post" />

`trueIcon(false)` or `falseIcon(false)` draws no icon for that value.
The example draws a check beside the featured posts and leaves the cell of the others empty.

<Example name="tables/icon-column/false-icon" record="Post" />

## Sizing the icons

`size()` sets the size of each icon to a case of `IconSize`, which [Icons](../styling/icons.md#sizing-an-icon) lists.
The icons are large unless you set another size.
The example draws the check and the cross small.

<Example name="tables/icon-column/size" record="Post" />

`size()` also takes a closure that returns the size of each icon from its value.
The example draws the check of a featured post extra large and the cross of the others small.

<Example name="tables/icon-column/size-closure" record="Post" />

<UtilityInjection set="column" extras="IconColumn::size" />

## Listing the icons one per line

`listWithLineBreaks()` stacks the icons of a list one under another instead of in a row.
A dotted name that passes through a collection, such as `tags.name`, gives the column a list, as [Column features](columns.md#naming-the-value-a-column-shows) explains.
The example draws one icon for each tag of a post, one under another.

<Example name="tables/icon-column/list-line-breaks" record="Post" />
