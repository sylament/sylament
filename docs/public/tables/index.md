---
title: Tables
description: Tables of records with columns, sorting, searching, filters, pagination, summaries and groups.
---

The tables package (`sylament/tables`) lets you list records in a table, with columns, sorting, searching, filters and pagination.
Its columns show a value as text, an icon, an image or a color, or let the user change it in its cell.
You can also build columns of your own.

A table lives in a Live Component, which keeps its page, its search, its sort and its filters between requests.
A resource lists its entity in one, as [Resources](../panels/resources.md#building-the-table) explains.
[Rendering a table in a Live Component](../live-components/tables.md) shows a Live Component of your own that holds one.
A resource's or a Live Component's `table()` method receives the [Table](table.md) to configure.
The table's records come from a Doctrine query or from rows you give it, as [Records](records.md) explains.

The example lists the blog's posts as an application builds it.
The user searches the titles and sorts by title or publication date.
The status filter applies once the user clicks Apply filters.
The newest posts come first, and the views column sums to 8,610 for the page and 11,110 for all twelve posts.

<Example name="tables/index/posts" record="Post" />

The preview binds the table to the blog's posts, as a resource does.

## Pages of the tables package

- [Table](table.md): the table's heading, row links, empty state, record labels, reordering and default formats.
- [Records](records.md): the query or the rows a table lists, and how it paginates, searches, sorts and loads them.
- [Table actions](actions.md): actions on each row, in the header and the toolbar, and bulk actions over selected rows.
- [Grouping](grouping.md): rows listed under a heading per group.
- [Summaries](summaries.md): sums, averages, counts and ranges under a column.
- [Column manager](column-manager.md): the panel where the user hides, shows and reorders columns.
- [Column features](columns.md): what every column has, and what some columns share.
- [Text column](text-column.md): a value as text, a date, a number, an amount or a badge.
- [Icon column](icon-column.md): a value as an icon.
- [Image column](image-column.md): a value as one or more images.
- [Color column](color-column.md): a color value as a swatch.
- [Select column](select-column.md): a select in each cell that writes the chosen option.
- [Toggle column](toggle-column.md): a switch in each cell that writes a boolean.
- [Checkbox column](checkbox-column.md): a checkbox in each cell that writes a boolean.
- [Text input column](text-input-column.md): an input in each cell that writes what the user types.
- [Custom columns](custom-columns.md): a column of your own, its class and its template.
- [Filters](filters.md): what every filter has, the filters' layout and form, and the checkbox filter.
- [Select filter](select-filter.md): a filter by one or several options.
- [Ternary filter](ternary-filter.md): a filter by yes, no or either.
- [Testing](testing.md): PHPUnit tests that assert the records a table shows, and search, sort, filter and select them.
