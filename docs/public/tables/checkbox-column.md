---
title: Checkbox column
description: Let the user tick or untick a boolean in its cell, and write it to the record.
---

`CheckboxColumn` is a table column of the tables package (`sylament/tables`) that shows a boolean as a checkbox the user ticks or unticks to change it.

Create one with `CheckboxColumn::make()` and the name of a boolean property of the table's records, and list it in the table's `columns()`, as [Table](table.md) explains.
[Column features](columns.md) explains the names every column has, such as sorting, searching and a tooltip.
It also explains what the editable columns share, such as validating the value and disabling the cell.

The column sets `disabledClick()`, which [Column features](columns.md#running-an-action-from-a-cell) explains.

Ticking the box writes `true` to the property, unticking it writes `false`, and the table saves the record.
The box is disabled while the write runs.
The example lists the title of each post and a checkbox that shows whether the post is featured.
The box is ticked on three of the ten posts on the first page.
A click on a box ticks or unticks it and saves the post.

<Example name="tables/checkbox-column/simple" record="Post" />

The preview binds the table to the posts, writes to its own database, and keeps a change until the page reloads.

`extraInputAttributes()` adds HTML attributes to the checkbox, as [Field features](../forms/fields.md#adding-attributes-to-the-input) explains.
