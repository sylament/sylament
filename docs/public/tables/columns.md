---
title: Table columns
description: Show records in a table, one column per value.
---

A table lists records, and its columns say which value of each record to show and how.
This table reads its records from a closure given to `records()`, which returns plain arrays.
The table tells rows apart by the keys of that list, or by a `__key` entry in a record when it has one.

<Example name="tables/columns/text-columns" />

## Text columns

`TextColumn::make()` takes the name of the value it shows, and its heading is that name in a readable form unless you give it a `label()`, as the author column does.

`description()` adds a second, smaller line under the value.
Its closure can take the row's `$record`, so the line can combine several of the record's values.

## Badges and colours

`badge()` shows the value as a badge.
`color()` takes a colour name such as `success`, `warning`, `danger` or `gray`, or a closure that picks one from the cell's `$state`, as the status column above does.

## Formatting

`money()` formats a number as an amount in the currency you name.
`TextColumn` also formats dates with `date()` and `dateTime()`, and plain numbers with `numeric()`.

Sorting, searching and paging ask the server for the records again, so a table that offers them needs a data source that can answer.
`sortable()` makes a column's header sort the table, and `searchable()` adds the column to the table's search box.
The `records()` closure receives the search text and the sort column and direction as `$search`, `$sortColumn` and `$sortDirection`, and returns the rows to show.
The preview on this page is served by a live backend, so click the Title header or type in the search box; the closure filters and sorts its three fixed rows itself.
In an application the closure, or your query, supplies the data.
