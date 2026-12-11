---
title: Toggle column
description: Let the user switch a boolean in its cell and write it to the record.
---

`ToggleColumn` is a table column of the tables package (`sylament/tables`) that shows a boolean as a switch.
The user flips the switch, and the table writes `true` or `false` to the record at once.

A switch is gray while off and primary while on.

Create one with `ToggleColumn::make()` and the name of a boolean property of the table's records, and list it in the table's `columns()`, as [Table](table.md) explains.
The example lists the title of each post and a `featured` switch, on for three of the ten posts on the first page.

<Example name="tables/toggle-column/simple" record="Post" />

The preview binds the table to the posts, writes to its own database, and keeps a change until the page reloads.

`onColor()` and `offColor()` set the color of the switch while it is on and while it is off, as [Toggle](../forms/toggle.md#coloring-the-toggle) explains for the field.
`onIcon()` and `offIcon()` draw an icon on the switch while it is on and while it is off, as [Toggle](../forms/toggle.md#adding-icons-to-the-toggle) explains for the field.
[Column features](columns.md) explains the names every column has, such as sorting, searching and a tooltip.
It also explains the names the editable columns share, such as validating the value, disabling the cell and running code after a write.
