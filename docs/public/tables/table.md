---
title: Table
description: "Configure a table: its heading, row links, empty state, record labels, reordering, striping, default formats and content template."
---

A `Table` lists records in rows, with a column for each value, and the tables package (`sylament/tables`) provides it.
The `table()` method of a resource or of a Live Component receives a new `Table` and returns it configured.
[Resources](../panels/resources.md#building-the-table) explains how a resource declares it, and [Rendering a table in a Live Component](../live-components/tables.md#declaring-the-table) how a Live Component does.

`columns()` lists the columns of the table, and each call replaces the columns of the call before.
[Column features](columns.md) explains what every column can do, and [Records](records.md) explains where the rows come from.
The example lists the title and the status of each post in two columns.

<Example name="tables/table/simple" record="Post" />

The preview binds the table to the blog's posts.

## Giving the table a heading

`heading()` draws a heading at the top of the table, and `description()` draws a line of gray text under it.
A message made by `t()` is translated, as [Text](../support/text.md#translating-a-text) explains.
The header actions, which [Table actions](actions.md#adding-actions-to-the-header) explains, sit at the end of the same band.
Without a heading, the table's plural record label names the table for assistive technology, as [Labeling the records](#labeling-the-records) explains.
The example puts the heading Posts at the top of the table, with the line "Every post of the blog, published or not." under it.

<Example name="tables/table/heading" record="Post" />

The preview binds the table to the blog's posts.

| Method | What it does |
| --- | --- |
| `header()` | Replaces the heading, the description and the header actions with a template of your own, made by `template()` |
| `rootHeadingLevel()` | Sets the level of the heading, 2 unless you set another. The empty state's heading takes the next level when the table has a heading |

## Linking rows to a record URL

`recordUrl()` makes each cell of a row a link to the URL its closure returns for the record, and no link when it returns `null`.
A column with its own `url()` or `action()` keeps it, as [Column features](columns.md#linking-a-cell-to-a-url) and [Column features](columns.md#running-an-action-from-a-cell) explain.
A `javascript:` URL draws no link.
A row that links or runs an action is highlighted when the pointer is over it.
The example links the cells of each post to `/posts/` followed by the id of the post.

<Example name="tables/table/record-url" no-preview />

<UtilityInjection set="table" extras="Table::recordUrl" />

`recordAction()` makes a click on a cell of a row run an action.
It takes the name of a table action, or the class of a prebuilt one such as `EditAction`, which [Edit action](../actions/edit-action.md) explains.
Its closure returns one of them for a record, or `null` for none.
`recordAction()` takes an action class of your own too, once the class has a default name, as [Overriding a component](../customization/components.md#giving-a-class-of-your-own-a-default-name) explains.
[Table actions](actions.md#adding-actions-to-each-row) explains `recordActions()`, which registers the actions of the rows.
A name that no table action has calls the live action of that name on the Live Component.
The action receives the key of the row as `recordKey`.
A table with both a record URL and a record action follows the URL.
The example draws an Edit action on each row.
A click on a cell of a draft post, such as "Writing reusable Twig components", opens its Edit modal.
A click on a cell of any other post does nothing.

<Example name="tables/table/record-action" record="Post" />

<UtilityInjection set="table" extras="Table::recordAction" />

The preview binds the table to the blog's posts, and a saved edit stays until the page reloads.

| Method | What it does |
| --- | --- |
| `openRecordUrlInNewTab()` | Opens the links of the rows in a new tab, as the second argument of `recordUrl()` does. A column's own URL follows the column's setting |
| `extraRecordLinkAttributes()` | Adds attributes to the links of the rows, such as `rel` |

## Describing an empty table

A table shows its empty state when it has no record to list, a search or a filter that matches nothing included.
`emptyStateHeading()` replaces the heading, which reads "No" and the plural record label, such as "No posts", or "No records" on a table of `records()`.
`emptyStateDescription()` sets the line under it.
The line stays empty unless the table has an action named `create`, and then reads "Create a post to get started.".
`emptyStateDescription(null)` removes that default line.
`emptyStateIcon()` replaces the cross in a gray circle with an icon, as [Icons](../styling/icons.md#naming-an-icon) explains.
The example lists no rows, with `records()` as [Records](records.md#listing-records-from-outside-doctrine) explains.
It shows a document icon over the heading "No posts yet" and the line "Write a post and it appears here.".

<Example name="tables/table/empty-state" />

`emptyStateActions()` draws actions under the description, and replaces those of an earlier call.
A click on an action whose name another table action already has runs that other action, unless you pass `shouldOverwriteExistingActions: true`.
[Action features](../actions/actions.md) explains the methods of each action.
The example draws a New post button, and its name `create` also brings the default description.
The empty table then reads "No records" and "Create a record to get started.".
A click on the button shows a [Notification](../notifications/notification.md).

<Example name="tables/table/empty-state-actions" />

The closure only sends the notification, where an application creates the post.

| Method | What it does |
| --- | --- |
| `pushEmptyStateActions()` | Adds actions to those already set, instead of replacing them |
| `emptyState()` | Replaces the icon, the heading, the description and the actions with a template of your own, made by `template()` |

## Labeling the records

`recordLabel()` names one record and `pluralRecordLabel()` names several.
The table and its actions use them in their texts.
Those are the empty state, the heading "All posts" of the summary row of all records, and the labels and headings of the actions.
Without `recordLabel()`, a table over a query names its record after the class in words, so `BlogPost` reads "blog post".
A table of `records()` reads "record".
The plural is the English plural of the label, so give `pluralRecordLabel()` for a label in another language.
The example gives the table no rows, and its empty state reads "No articles".

<Example name="tables/table/record-label" />

`recordTitleAttribute()` names the property that holds the title of a record, and a dotted path such as `author.name` works.
A row action's modal heading names the record by its title, such as "Delete Getting started with Symfony".
Without a title, the record label names the record, and so it does when the property is missing or blank.
The example makes the Delete action's heading name each post by its `title`.

<Example name="tables/table/record-title-attribute" record="Post" />

The preview binds the table to the blog's posts, and a confirmed delete removes the post until the page reloads.

`recordTitle()` computes the title in a closure and wins over `recordTitleAttribute()`.
The example makes the heading of the Delete action read "Delete Post #1" for the first post.

<Example name="tables/table/record-title" record="Post" />

<UtilityInjection set="table" extras="Table::recordTitle" />

The preview binds the table to the blog's posts, and a confirmed delete removes the post until the page reloads.

## Reordering the records

`reorderable()` lets the user drag the rows into a new order.
The first drag numbers the records from 1; a later drag reorders the positions the moved records already hold, so the records you do not see keep their place.
The property that holds the position is the argument, and a table without one does not reorder.
The write goes through the table's query, so reordering needs `query()` or `relationship()`, as [Records](records.md#listing-a-relationships-records) explains.
A table of `records()` throws a `LogicException` when the user drops a row.
A button in the toolbar switches reordering on and off.
While it is on, the table lists every record on one page in the order of the property.
Each row has a handle and move buttons for screen readers.
It also hides the sort buttons, the row, header and toolbar actions, the checkboxes, the grouping settings and the summaries.
The cells neither link nor run an action while it is on.
`direction: 'desc'` lists the records from the highest position down, and a `condition` turns reordering off while it is `false`.
`defaultSort()`, as [Records](records.md#sorting-by-default) explains, lists the records in that order when the user is not reordering.
The example lists the posts by `position` through `defaultSort()`, and reordering rewrites that property.
The new order stays when reordering ends.
The user switches reordering on with the toolbar button, drags a post by its handle and switches it off again.

<Example name="tables/table/reorderable" record="Post" />

The preview binds the table to the blog's posts, and a new order stays until the page reloads.

`reorderRecordsTriggerAction()` configures the toolbar button.
Its closure receives the button as `$action`, which it returns configured, and `$isReordering`, which is `true` while the user reorders.
The example turns the button into one labeled Reorder posts, which reads Done while the user reorders.

<Example name="tables/table/reorder-trigger" record="Post" />

<UtilityInjection set="table" extras="Table::reorderRecordsTriggerAction" />

The preview binds the table to the blog's posts.

`afterReordering()` runs its closure once the table has written the new positions, with the keys of the records in their new order as `$order`.
`beforeReordering()` takes the same closure and runs it before any position is written, and an exception it throws stops the write.
The example shows a notification with the number of posts when a drag ends.

<Example name="tables/table/after-reordering" record="Post" />

<UtilityInjection set="table" extras="Table::afterReordering" />

The preview binds the table to the blog's posts.

| Method | What it does |
| --- | --- |
| `authorizeReorder()` | Takes a condition, and while it is `false` the table draws no reorder button and writes no order |
| `paginatedWhileReordering()` | Keeps the pagination while the user reorders, so a drag moves a row only within its page |
| `reorderAnimationDuration()` | Sets in milliseconds how long the rows move, as [Field features](../forms/fields.md#timing-the-reorder-animation) explains |

## Striping the rows

`striped()` tints every second row of the table, starting with the second, and a grouped table starts the pattern again in each group.
The example tints the second, fourth, sixth, eighth and tenth post of the page.

<Example name="tables/table/striped" record="Post" />

The preview binds the table to the blog's posts.

| Method | What it does |
| --- | --- |
| `recordClasses()` | Adds CSS classes to each row after its own, and a map adds each class whose value is `true` |

## Setting the default formats

`defaultDateDisplayFormat()`, `defaultDateTimeDisplayFormat()` and `defaultTimeDisplayFormat()` set how the table writes dates and times, in the format of PHP's [DateTimeInterface::format](https://www.php.net/manual/en/datetime.format.php).
The formats are `M j, Y`, `M j, Y H:i:s` and `H:i:s` unless you set them.
The `date()`, `dateTime()` and `time()` of a [Text column](text-column.md#formatting-dates) use them, and so do `dateTooltip()`, `dateTimeTooltip()` and `timeTooltip()`.
So does a group's title under `date()`, as [Grouping](grouping.md#grouping-by-date) explains.
So does a range of dates under `minimalDateTimeDifference()`, as [Summaries](summaries.md#showing-the-range-of-values) explains.
A format that a column passes wins over the table's.
`defaultDateTimeDisplayFormat()` and `defaultTimeDisplayFormat()` set the formats of `dateTime()` and `time()` the same way.
Set them once for every table with `Table::configureUsing()`, as [Global settings](../support/global-settings.md) explains.
The example writes each post's publication date as year, month and day, so the first post shows 2026-01-05.

<Example name="tables/table/default-date-format" record="Post" />

The preview binds the table to the blog's posts.

`defaultNumberLocale()` sets the locale the table formats numbers in, which is the locale of the request unless you set one.
`numeric()` and `money()` read it, as [Text column](text-column.md#formatting-numbers) explains, and so do the summarizers.
The example formats the views of each post for German, so the first post shows 1.520.

<Example name="tables/table/default-number-locale" record="Post" />

The preview binds the table to the blog's posts.

| Method | What it does |
| --- | --- |
| `defaultCurrency()` | Sets the currency that `money()` uses when it gets none, `'usd'` unless you set another, as [Text column](text-column.md#formatting-money) explains |

## Adding attributes to the table

`extraAttributes()` adds HTML attributes to the element that wraps the whole table, and a `class` joins the table's own classes.
A later call replaces the attributes of an earlier one unless it passes `merge: true`.
[Column features](columns.md#adding-attributes-to-a-column) explains the same method on a column.
The example limits the width of the table to 32 rem.

<Example name="tables/table/extra-attributes" record="Post" />

The preview binds the table to the blog's posts.

## Replacing the content with a template

`content()` replaces the table of records with a Twig template of your own, for a layout that columns cannot draw.
`template()` names the template, as [Text](../support/text.md#rendering-a-template-as-a-text) explains.
The template renders when the table has records, and the empty state shows when it has none.
The toolbar and the pagination stay around it.
The template receives `records`, the records of the current page keyed by their record keys.
The example renders each post as a card from `templates/post/cards.html.twig`.

<Example name="tables/table/content" no-preview />

The template is an ordinary Twig template of your application:

```twig
{# templates/post/cards.html.twig #}
{% for post in records %}
    <article>
        <h3>{{ post.title }}</h3>
        <p>{{ post.status }}</p>
    </article>
{% endfor %}
```

| Method | What it does |
| --- | --- |
| `contentFooter()` | Renders a template under the `content()` template, which it needs, with `records` and the visible `columns` |
