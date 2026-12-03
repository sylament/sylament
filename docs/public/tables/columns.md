---
title: Table columns
description: Show records in a table, one column per value.
---

A table lists records, and its columns say which value of each record to show and how; the tables package (`sylament/tables`) provides both.

## Showing values in text columns

`TextColumn::make()` takes the name of the value the column shows.
The column's heading is that name in a readable form, unless you set one with `label()`, as the author column does.
The example shows three books with their title, author, status badge and price in euros.
You can sort it by title or price and search it by title.

<Example name="tables/columns/text-columns" />

## Supplying the records

`records()` gives the table its records through a closure, and the example's closure returns plain arrays.
The table tells rows apart by the keys of that list, or by a `__key` entry in a record when it has one.

## Sorting and searching

`sortable()` makes a column's header sort the table, and `searchable()` adds the column to the table's search box.
Sorting, searching and paging ask the server for the records again, so a table that offers them needs a data source that can answer.
The `records()` closure receives the search text and the sort column and direction as `$search`, `$sortColumn` and `$sortDirection`, and returns the rows to show.
In the preview, you can click the Title header or type in the search box.
The example's closure then filters and sorts its three fixed rows itself.
In an application, the closure or your query supplies the data.

## Showing a badge

`badge()` shows the value as a badge.
`color()` takes a color name such as `success`, `warning`, `danger` or `gray`, or a closure that picks one from the cell's `$state`.
The status column passes such a closure, which paints a published book green and a draft amber.
These names and their palettes are listed in [Colors](../styling/colors.md).

## Formatting values

`money()` formats a number as an amount in the currency you name, as the price column does with `EUR`.

## Adding a description

`description()` adds a second, smaller line under the value.
Its closure can take the row's `$record`, so the line can combine several of the record's values.

## More options

| Method | What it does |
| --- | --- |
| `date()` | Formats the value as a date. |
| `dateTime()` | Formats the value as a date and time. |
| `numeric()` | Formats the value as a plain number. |
