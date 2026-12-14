---
title: Select column
description: Let the user change a value from a select in its cell.
---

`SelectColumn` is a table column of the tables package (`sylament/tables`) that shows its value in a select.
The table writes the option the user chooses to the record.

Create one with `SelectColumn::make()` and the name of a property of the table's records, and give it `options()`.
List it in the table's `columns()`, as [Table](table.md) explains.
[Column features](columns.md) explains the names every column has, such as `sortable()` and `tooltip()`.
It also explains those the editable columns share, such as `disabled()`, `constraint()` and `afterStateUpdated()`.

`options()` takes grouped options, `disableOptionWhen()` disables options, and `extraInputAttributes()` adds attributes to the `<select>`, each as on a select field.
[Select](../forms/select.md#grouping-the-options) explains the groups, [Select](../forms/select.md#disabling-options) the disabled options, and [Field features](../forms/fields.md#adding-attributes-to-the-input) the attributes.

The cell is the browser's `<select>` element.
The table writes the key of the chosen option to the record as soon as the choice changes.
Your server refuses a key that `options()` lacks.
The example lists the title of each post and a select for its status.

<Example name="tables/select-column/simple" record="Post" />

The preview binds the table to the posts, writes to its own database, and keeps a change until the page reloads.

## Taking the options from an enum

`options()` takes the class name of a backed enum, and each case becomes an option whose key is the case's backing value.
[Enums](../support/enums.md#labeling-the-cases) explains how each case gets its label.
With an enum, `options()` calls `enum()`, and a column given `enum()` and no `options()` lists the cases too.
The table writes the chosen case to a property typed as the enum, and its backing value to a string or int property.
The example lists the number of each order and a select over the cases of an `OrderStatus` enum, "Pending", "Shipped" and "Delivered".
Choosing "Shipped" writes `OrderStatus::Shipped` to the order's `status` property.

<Example name="tables/select-column/enum" no-preview />

The example has no preview, since no record of the blog has a property typed as an enum.

## Changing the placeholder

`placeholder()` sets the text of the select's empty option, which the cell shows while its record holds no value.
Without it, the empty option reads "Select an option".
A disabled cell shows the empty option without text.
Choosing the empty option sets the value to `null`, which a property that does not accept `null` refuses, as [Column features](columns.md#validating-an-editable-column) explains.
The example lists each author with a select for the editor, and every cell reads "Choose an editor" because no author has one.

<Example name="tables/select-column/placeholder" record="Author" />

The preview binds the table to the authors, writes to its own database, and keeps a change until the page reloads.

`selectablePlaceholder(false)` removes the empty option, as [Select](../forms/select.md#changing-the-placeholder) explains.

## Remembering the options

`rememberOptions()` runs the closure that `options()` takes for the first row only, and every other row of the table shows that row's options.
A closure whose options differ from one record to the next must not remember them.
The example is a Live Component, which [Rendering a table in a Live Component](../live-components/tables.md) explains.
It reads the staff directory once for the whole table, as the options of each editor select.
Without `rememberOptions()`, it reads the directory once for each row.

<Example name="tables/select-column/remember-options" no-preview />

The example has no preview, since it reads through the services the Live Component takes in its constructor.

<UtilityInjection set="column" />
