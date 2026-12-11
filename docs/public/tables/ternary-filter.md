---
title: Ternary filter
description: Filter a table's rows by yes, no or either.
---

`TernaryFilter` is a table filter of the tables package (`sylament/tables`) that narrows the rows by a boolean property.
The user picks Yes, No or the empty choice in a select.
The filter then lists the rows where the property is true, those where it is false, or all of them.

Create one with `TernaryFilter::make()` and the name of the property, and list it in the table's `filters()`.
[Filters](filters.md) explains `filters()` and the names every filter has, such as narrowing the query, labeling the filter and indicating its state.
The example filters the posts by `featured`.
Open the filters, pick Yes or No under Featured and click Apply filters, which lists the four featured posts or the other eight.

<Example name="tables/ternary-filter/simple" record="Post" />

The preview binds the table to the blog's posts.

## Labeling the choices

`trueLabel()` and `falseLabel()` set the text of the Yes and No choices, which the select and the indicator of the active filter both show.
`placeholder()` sets the text of the empty choice, as [Select filter](select-filter.md#changing-the-placeholder) explains.
On a ternary filter, the empty choice reads `-` by default.
The example names the choices "Only featured posts" and "Only other posts".
Pick "Only other posts" and click Apply filters, which lists the eight other posts under the indicator "Featured: Only other posts".

<Example name="tables/ternary-filter/labels" record="Post" />

The preview binds the table to the blog's posts.

## Filtering a nullable attribute

`nullable()` makes the filter compare the property with `null` in place of `true` and `false`.
Yes lists the records whose property is not `null`, and No lists those whose property is `null`.
The example filters the authors by `avatarUrl`, which is `null` for Katherine Johnson only.
Pick Yes under Avatar URL and click Apply filters, which lists the other three authors, or pick No, which lists her.

<Example name="tables/ternary-filter/nullable" record="Author" />

The preview binds the table to the blog's authors.

| Method | What it does |
| --- | --- |
| `boolean()` | Compares the property with `true` for Yes and `false` for No, as a new filter does, and replaces an earlier `nullable()` |

## Writing the queries of the choices

`queries()` takes the query of each choice: `true` for Yes, `false` for No, and an optional `blank` for the empty choice.
Without a `blank` arm, the empty choice leaves the query alone.
Each arm receives the query builder and the filter's state, in that order, and changes the builder, so its parameters can have any names.
`boolean()`, `nullable()`, `queries()` and the filter's own [`query()`](filters.md#narrowing-the-query) each replace the query the others set, so the one you call last applies.
The arms name the query's root alias, which is `record` in a resource's query, as [Records](records.md#modifying-the-query) explains.
The example names the choices "Published" and "In review", and hides the drafts when the user makes no choice.
The table lists the nine posts that are not drafts at first.
Pick Published and click Apply filters to list the six published posts, or pick In review to list the three in review.

<Example name="tables/ternary-filter/queries" record="Post" />

The preview binds the table to the blog's posts, rooted at the alias `record`.
