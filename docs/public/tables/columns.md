---
title: Table columns
description: Show records in a table, one column per value.
---

A table lists records, and its columns say which value of each record to show and how.
This table reads its records from a closure given to `records()`, which returns plain arrays; each record carries an `id`, the key the table tells rows apart by.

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

Sorting, searching and paging ask your server for the records again, so they work in a running application but not in this static preview.

A row can also carry [actions](../actions/modals.md), such as a button that deletes its record after asking for confirmation.
