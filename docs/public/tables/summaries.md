---
title: Summaries
description: Show sums, averages, counts, ranges and lists of distinct values under a table's columns, for the page and for all records.
---

A summary is a figure, such as the sum of a column's values, that the tables package (`sylament/tables`) shows under a column of a table.
Every column has `summarize()`, which adds a summarizer, an object such as `Sum` that computes the figure.
[Column features](columns.md) explains the other names every column has.
Under its records the table shows a row for all records, and one for the page's records when there is more than one page.
The example sums the views of the posts, and twelve posts at ten a page give both rows.

<Example name="tables/summaries/sum" record="Post" />

The preview binds the table to the blog's posts.

## Summarizing a column

`summarize()` takes one summarizer or a list of them, and the table shows the figure of each under the column.
A summarizer reads the column's name, which is a property of the record or a dotted name through to-one associations such as `author.name`.
A column with several summarizers shows their figures one after another in its cell.
`Sum::make()` and every other summarizer's `make()` take an optional id; a later summarizer of the column with that id replaces the earlier one.
The example sums the views of the posts and counts them, and the cell holds both figures.

<Example name="tables/summaries/summarize-list" record="Post" />

The preview binds the table to the blog's posts.

> [!WARNING]
> A summarizer on the first column the table shows never appears, because that cell holds the heading of the row, such as "This page".
> Summarize a later column.

## Summing values

`Sum` adds up the values of a column and labels the figure "Sum".
Under the `views` column of the blog's posts, it shows 10,445 for the first page and 11,110 for all twelve posts.

## Averaging values

`Average` shows the mean of the values of a column, with at most three decimals, and labels the figure "Average".
The example shows 1,044.5 for the first page and 925.833 for all posts.

<Example name="tables/summaries/average" record="Post" />

The preview binds the table to the blog's posts.

## Counting values

`Count` shows how many records hold a value in the column, and labels the figure "Count".
A record whose value is `null` is not counted.
The example counts the status of the posts, which is 10 for the first page and 12 for all posts.

<Example name="tables/summaries/count" record="Post" />

The preview binds the table to the blog's posts.

## Showing the range of values

`Range` shows the lowest and the highest value of a column, joined by a dash, and has no label.
The example shows 45 - 2180 for the first page and 25 - 2180 for all posts.

<Example name="tables/summaries/range" record="Post" />

The preview binds the table to the blog's posts.

`minimalDateTimeDifference()` shows the two ends of a range of dates in the table's date format, such as "Jan 5, 2026".
It shows them in the table's date-time format when both ends fall on one day, and one value when they are the same instant.
The example shows "Jan 5, 2026 - Mar 9, 2026" for the first page and "Jan 5, 2026 - Mar 23, 2026" for all posts.

<Example name="tables/summaries/range-dates" record="Post" />

The preview binds the table to the blog's posts.

`minimalTextualDifference()` cuts the two ends of a range of texts to the first characters that tell them apart, whatever their case.
The example summarizes the titles and puts `status` first, because a summarizer on the first column never appears.
It shows "D - W" for the first page and for all posts.

<Example name="tables/summaries/range-titles" record="Post" />

The preview binds the table to the blog's posts.

## Listing the distinct values

`Values` lists each distinct value of a column once, as a bulleted list, and has no label.
The list shows the stored values, such as `in_review` for a status, in the order the database returns them, which is not fixed.
[Formatting a summary](#formatting-a-summary) explains the names that format each value.
The example lists the statuses of the posts.

<Example name="tables/summaries/values" record="Post" />

The preview binds the table to the blog's posts.

`bulleted(false)` lists the values without bullets.
The example lists the statuses one under another.

<Example name="tables/summaries/values-plain" record="Post" />

The preview binds the table to the blog's posts.

## Labeling a summary

`label()` sets the text that names a figure, shown above it.
A blank label removes the default label of a `Sum`, an `Average` or a `Count`.
The example labels the sum "Total views".

<Example name="tables/summaries/label" record="Post" />

The preview binds the table to the blog's posts.

`hiddenLabel()` hides the label from the user and keeps it for screen readers.
The example shows the figure alone, and a screen reader still reads "Total views".

<Example name="tables/summaries/label-hidden" record="Post" />

The preview binds the table to the blog's posts.

| Method | What it does |
| --- | --- |
| `translateLabel()` | Translates a string label as a key of the translator's `messages` domain, where a message is translated as [Text](../support/text.md#translating-a-text) explains |

## Formatting a summary

Formatting names change how a `Sum`, an `Average`, a `Count` or a `Summarizer` shows its figure, and how a `Values` list shows each value.
`Sum`, `Average` and `Count` already show a number with its digits grouped as the locale does.
`numeric()`, `money()` and `formatStateUsing()` each replace the others, because the last call wins.
Without a `locale`, the table's `defaultNumberLocale()` decides the locale, and without a currency its `defaultCurrency()` decides it, as [Table](table.md#setting-the-default-formats) explains.

### Formatting numbers

`numeric()` shows the figure as a number.
`maxDecimalPlaces` caps the digits after the decimal point in place of `decimalPlaces`, and `locale` names the locale.
`decimalSeparator` and `thousandsSeparator` set the characters of the number, and cancel `locale`; `maxDecimalPlaces` still caps the digits unless `decimalPlaces` is given.
The example shows the average views with one decimal place, 1,044.5 for the first page and 925.8 for all posts.

<Example name="tables/summaries/numeric" record="Post" />

The preview binds the table to the blog's posts.

`money()` shows the figure as an amount in a currency.
The currency is an ISO 4217 code, such as `EUR`.
`decimalPlaces` and `locale` work as they do for `numeric()`.
The example sums the `total` of orders stored in cents and shows it in euros.

<Example name="tables/summaries/money" no-preview />

### Adding a prefix or a suffix

`prefix()` and `suffix()` put a text before and after the figure, once `numeric()` or `money()` has formatted it.
A string is escaped, and a `Markup` prints as HTML.
The example shows the sum as "10,445 views" for the first page and "11,110 views" for all posts.

<Example name="tables/summaries/affixes" record="Post" />

The preview binds the table to the blog's posts.

### Formatting with a closure

`formatStateUsing()` shows what its closure returns for the figure, which it receives as `$state`.
A `Sum`, an `Average` and a `Count` pass their number, and a `Values` passes one value at a time.
A `Range` passes the list of its lowest and highest value.
The example shows the sum in thousands, "10.4k views" for the first page and "11.1k views" for all posts.

<Example name="tables/summaries/format-state-using" record="Post" />

The preview binds the table to the blog's posts.

<UtilityInjection set="summarizer" extras="Summarizer::formatStateUsing" />

### Limiting and rendering the figure

`limit()`, `placeholder()`, `html()` and `markdown()` shape the text of a figure, and no preview shows `markdown()`, which needs a package the preview lacks.

| Method | What it does |
| --- | --- |
| `limit()` | Cuts a text figure after a number of characters, 100 unless you pass another, and ends it with `...` |
| `placeholder()` | Shows a text when the formatted figure is blank |
| `html()` | Prints the figure as HTML, after the application's HTML sanitizer cleans it |
| `markdown()` | Converts the figure from Markdown to HTML, which the HTML sanitizer then cleans as for `html()`, and needs the `league/commonmark` package |
| `commonMarkOptions()` | Sets the options of the Markdown converter, as an array |
| `commonMarkExtensions()` | Adds extensions to the Markdown converter |

## Choosing the summary rows

`summaries()` chooses the rows under the records, and both rows show unless you pass `false`.
`pageCondition` is the row of the records on the page, and `allTableCondition` the row of all records.
The page row shows only when the records take more than one page, and the header row that names each summarized column comes with it.
The row of all records covers the records the user's filters and search leave, so its figures change when the user searches.
It reads "All posts" beside the page row and "Summary" alone.
A grouped table closes each group with a summary row of its own, which [Grouping](grouping.md#showing-only-the-groups-summaries) shows without the records.
The table shows no summary row while the user reorders the records.
The example drops the page row, so the table shows one row headed "Summary" with the sum of all posts, 11,110.

<Example name="tables/summaries/rows" record="Post" />

The preview binds the table to the blog's posts.

## Summarizing part of the records

`query()` narrows the records a summarizer reads.
Its closure receives a copy of the query of the row as `$query` and the column's name as `$attribute`.
The closure returns the narrowed query, or narrows `$query` in place.
A summarizer with a `query()` closure reads the records in a query of its own for each row.
The example counts the draft posts, 2 on the first page and 3 in all.

<Example name="tables/summaries/query" record="Post" />

The preview binds the table to the blog's posts, rooted at the alias `record`.

<UtilityInjection set="summarizer" extras="Summarizer::query" />

## Computing a summary using your own query

`Summarizer::make()` has no label and no formatting, and the closure of its `using()` returns the figure.
The closure receives a copy of the query of the row as `$query`, after `query()` has narrowed it, and the column's name as `$attribute`.
`Sum`, `Average`, `Count`, `Range` and `Values` refuse a column that reads an aggregate of related records, such as `counts()`, as [Column features](columns.md#counting-related-records) explains.
They refuse a name that passes through a collection, such as `tags.name`, too.
They throw an exception that names `using()`, which summarizes such a column.
The example counts the featured posts in a figure of its own, 3 on the first page and 4 in all.

<Example name="tables/summaries/using" record="Post" />

The preview binds the table to the blog's posts, rooted at the alias `record`.

<UtilityInjection set="summarizer" extras="Summarizer::using" />

## Hiding a summary

`hidden()` hides a summarizer, so its figure no longer shows under the column.
A table whose summarizers are all hidden shows no summary rows.
The example hides the average, so the cell holds the sum alone.

<Example name="tables/summaries/hidden" record="Post" />

The preview binds the table to the blog's posts.

| Method | What it does |
| --- | --- |
| `visible()` | Shows the summarizer only while its condition is true, and a summarizer that `hidden()` hides stays hidden |
| `hiddenOn()` | Hides the summarizer when the page or Live Component that hosts the table is an instance of one of the classes you pass |
| `visibleOn()` | Shows the summarizer only when the host is an instance of a class, or of one of a list of classes |

## Adding attributes to a summary

`extraAttributes()` adds HTML attributes to the element that holds a summarizer's label and figure, and a `class` joins its own classes.
A later call replaces the attributes of an earlier one unless it passes `merge: true`.
The example gives the sum a `title`, which the browser shows when the user rests the pointer on the figure.

<Example name="tables/summaries/attributes" record="Post" />

The preview binds the table to the blog's posts.
