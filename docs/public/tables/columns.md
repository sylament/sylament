---
title: Table columns
description: Show records in a table, one column per value.
---

A table lists records, and its columns say which value of each record to show and how; the tables package (`sylament/tables`) provides both.

## Showing values in text columns

`TextColumn::make()` takes the name of the value the column shows, and a dotted path such as `author.name` reads it through an association.
The column's heading is that name in a readable form, unless you set one with `label()`, as the author column does.

The example lists twelve posts, ten to a page, with their title, author, status badge and publication date.
You can sort it by title or publication date and search it by title.

<Example name="tables/columns/text-columns" record="Post" />

The preview sets the table's query to the posts, as a resource does.

## Supplying the records

A table reads its records from the Doctrine query a resource sets, and `records()` gives it records from outside Doctrine through a closure.

The closure returns a list of records, each an object or an array keyed by the names the columns read.

The table tells rows apart by the keys of that list, or by a `__key` entry in a record when it has one.

The example shows a panel page that lists releases from a `ReleaseFeed` service its constructor receives.

<Example name="tables/columns/records" no-preview />

## Sorting and searching

`sortable()` makes a column's header sort the table, and `searchable()` adds the column to the table's search box.

Sorting, searching and paging ask the server for the records again, so a table that offers them needs a data source that can answer.

A table over a Doctrine query sorts and searches in that query, as the posts table does.

A `records()` closure receives the search text and the sort column and direction as `$search`, `$sortColumn` and `$sortDirection`, and returns the rows to show.

A `Releases` page that lists releases from a `ReleaseFeed` service hands all three to the feed, which searches and sorts on its side.

## Showing a badge

`badge()` shows the value as a badge.

`color()` takes a color name such as `success`, `warning`, `danger` or `gray`, or a closure that picks one from the cell's `$state`.
The status column passes such a closure, which paints a published post green, a post in review amber and a draft gray.

These names and their palettes are listed in [Colors](../styling/colors.md).

## Formatting values

`date()` formats the value as a date, as the publication date column does, and `dateTime()` formats it as a date and time.

`money()` formats a number as an amount in the currency you name, such as `money('EUR')`, and `numeric()` as a plain number.

## Adding a description

`description()` adds a second, smaller line under the value.
Its closure can take the row's `$record`, so the line can combine several of the record's values.
