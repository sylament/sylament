---
title: Select filter
description: Filter a table's rows by the option the user chooses from a select.
---

`SelectFilter` is a table filter that shows a select, and the tables package (`sylament/tables`) provides it.
The filter keeps the rows whose property holds the option the user chooses.

Create one with `SelectFilter::make()` and the name of a property of the table's records, give it `options()`, and list it in the table's `filters()`.
[Filters](filters.md) explains `filters()` and the names every filter has, such as the label, the default choice and the indicator that shows the choice.

The filter builds a [Select](../forms/select.md) field, which shows the browser's `<select>` element.
It compares the property with the key of the chosen option, and keeps every row while the empty choice is selected.
The example lists the title and status of each post, and a filter for the status.
Open the filters, choose "Draft" under Status and click Apply filters, and the table lists the three draft posts.

<Example name="tables/select-filter/simple" record="Post" />

The preview binds the table to the blog's posts.

## Selecting multiple options

`multiple()` lets the user choose several options, and the filter keeps the rows whose property holds any of them.
It switches the select to the dropdown control of the `Select` field, which shows the chosen options as chips.
The example lets the status filter take several options.
Choose "Draft" and "In review", click Apply filters, and the table lists the six posts that are not published.

<Example name="tables/select-filter/multiple" record="Post" />

The preview binds the table to the blog's posts.

## Changing the placeholder

`placeholder()` sets the text of the select's empty choice, which reads "All" by default.
The example replaces "All" with "Any status".

<Example name="tables/select-filter/placeholder" record="Post" />

The preview binds the table to the blog's posts.

`selectablePlaceholder(false)` removes the empty choice, so the user cannot return to every row from the select.
The browser's list then shows its first option while the filter holds no value, so give the filter `default()`, which [Filters](filters.md#applying-a-filter-by-default) explains.
The filter then holds that option when the table first renders and after Reset.
The example selects "Published" with `default('published')` and offers no empty choice, so the table lists the six published posts when it first renders.

<Example name="tables/select-filter/selectable-placeholder" record="Post" />

The preview binds the table to the blog's posts.

## Grouping the options

`options()` groups options under a heading when you pass a nested array.
The key of each outer entry is the heading of the group its array holds.
The example groups the statuses under "Live" and "In progress".

<Example name="tables/select-filter/grouped" record="Post" />

The preview binds the table to the blog's posts.

## Filtering by another attribute

`attribute()` names the property the filter compares, which is the filter's own name until you set it.
The property can hold a to-one association, which the filter compares with the key of the record each option names.
The example lists the title and author of each post, and a filter named `writtenBy` that compares the `author` property.
Its options are keyed by author id, so choosing "Grace Hopper" and clicking Apply filters lists her three posts.

<Example name="tables/select-filter/attribute" record="Post" />

The preview binds the table to the blog's posts, and its four authors have the ids 1 to 4.

`attribute()` also takes a path through an alias of the table's query, such as `author.name` once the query joins `record.author` as `author`.
A filter joins nothing of its own.
A path whose first segment is no alias of the query throws a `LogicException` once the user applies a choice.
The example adds the join with `modifyQueryUsing()`, which [Records](records.md#modifying-the-query) explains, and filters the posts by the name of their author.
Choose "Katherine Johnson" and click Apply filters, and the table lists her three posts.

<Example name="tables/select-filter/attribute-joined" record="Post" />

The preview binds the table to the blog's posts, rooted at the alias `record`.

## Writing the query yourself

A select filter with a `query()` closure, which [Filters](filters.md#narrowing-the-query) explains, runs it in place of comparing the property.
The closure also runs while the user has chosen nothing, so it checks `$data['value']` before it adds a condition.
A filter with `multiple()` holds the chosen keys in `$data['values']` instead.
The example offers "1,000 views or more" and "Fewer than 1,000 views", and the closure turns the choice into a condition on `views`.
Choose "1,000 views or more" and click Apply filters, and the table lists the five posts with 1,000 views or more.

<Example name="tables/select-filter/query" record="Post" />

The preview binds the table to the blog's posts, rooted at the alias `record`.

<UtilityInjection set="filter" extras="BaseFilter::query" />

| Method | What it does |
| --- | --- |
| `static()` | Skips the comparison and the `query()` closure, while the select, its indicator and the count of active filters stay |
