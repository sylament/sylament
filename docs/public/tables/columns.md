---
title: Column features
description: Sort, search, label, hide, align and link any table column, and use the features some columns share.
---

A table column of the tables package (`sylament/tables`) shows one value of each record, and the columns share sorting, searching, labels, tooltips, links and more.
[Text column](text-column.md), [Icon column](icon-column.md), [Image column](image-column.md), [Color column](color-column.md), [Select column](select-column.md), [Toggle column](toggle-column.md), [Checkbox column](checkbox-column.md) and [Text input column](text-input-column.md) add what only they do.
[Custom columns](custom-columns.md) explains how to write a column of your own.
A table lists its columns with `columns()`, as [Table](table.md) explains, and `summarize()` adds a figure under a column, as [Summaries](summaries.md#summarizing-a-column) explains.

## Common features

Every Sylament column has the features of this group.

### Naming the value a column shows

A column's `make()`, such as `TextColumn::make('title')`, takes the name of the value it shows.
The name reads the property of the table's record with that name.
A dotted name such as `author.name` follows the properties from one object to the next.
A dotted name that passes through a collection, such as `tags.name`, reads the value of every item and gives the column a list.
A table that lists `records()` reads each row the same way, an object by its properties and an array by its keys.
A dotted name reads a nested array.
[Records](records.md#listing-records-from-outside-doctrine) explains `records()`.
The example lists the title of each post, the name of its author through `author.name`, and the names of its tags through `tags.name`.
A text column joins the tag names with commas.

<Example name="tables/columns/value" record="Post" />

The preview sets the table's query to the posts, as a resource does.

### Labeling a column

`label()` sets the heading of a column.
Without it, the heading is the name in words, so `publishedAt` heads "Published at".
A dotted name heads with the segment before its last dot, so `author.name` heads "Author".
The example heads the author column "Written by" where the default heading would be "Author".

<Example name="tables/columns/label" record="Post" />

The preview binds the table to the posts.

| Method | What it does |
| --- | --- |
| `translateLabel()` | Translates the label, or the heading made from the name, as a key of the translator's `messages` domain, as [Text](../support/text.md#translating-a-text) explains for texts |
| `wrapHeader()` | Lets a long heading break onto several lines instead of keeping one |

### Sorting by a column

`sortable()` turns the heading of a column into a button that sorts the table by it.
The first click sorts ascending, the second descending, and the third takes the sort away.
A dotted name that passes through to-one associations, such as `author.name`, sorts through them.
A list of names, as in `sortable(['author.name', 'title'])`, orders by each in turn, so the second name breaks the ties of the first.
A column that counts related records sorts by the count, as [Counting related records](#counting-related-records) explains.
[Records](records.md#sorting-by-default) explains how to sort a table before the user chooses.
The example sorts the posts by title or by author, and the posts of one author are then ordered by title.

<Example name="tables/columns/sortable" record="Post" />

The preview binds the table to the posts.

A name that passes through a collection, such as `tags.name`, has no single value to sort by, so a sort by it throws a `LogicException`.
A column whose value [`state()`](#computing-the-state-of-a-cell) computes has no property to sort by either, so it needs `query:` too.
`query:` takes a closure that orders the table's query itself, and what it returns is ignored.
The closure hands `$direction` to Doctrine's `addOrderBy()` through `SortDirections::from()`.
The example sorts the tags column by how many tags a post has, through the `SIZE()` function of Doctrine's [Doctrine Query Language](https://www.doctrine-project.org/projects/doctrine-orm/en/current/reference/dql-doctrine-query-language.html).
The query's root is aliased `record`, as a resource aliases it.

<Example name="tables/columns/sortable-query" record="Post" />

<UtilityInjection set="column" extras="Column::sortable" />

The preview binds the table to the posts.

### Searching a column

`searchable()` adds a column to the table's search box: a record matches when the column's value contains the search term.
The table draws the search box once a column is searchable.
[Records](records.md#searching-more-properties) explains the table's own `searchable()`, which searches more properties.
A list of names, as in `searchable(['title', 'tags.name'])`, searches each of them.
A name that passes through a collection matches when any item contains the term.
`isIndividual: true` also gives the column an input of its own in a row above the records.
`isGlobal: false` keeps the column out of the table's search box.
The example searches the titles and the tag names from one column, and gives the author column an input of its own.

<Example name="tables/columns/searchable" record="Post" />

The preview binds the table to the posts.

`query:` takes a closure that returns the DQL condition a matching record meets.
The table joins the conditions of its columns with `OR`.
The example matches the status exactly, so the search `draft` finds the draft posts and `dra` finds none.

<Example name="tables/columns/searchable-query" record="Post" />

<UtilityInjection set="column" extras="Column::searchable" />

The preview binds the table to the posts.

| Method | What it does |
| --- | --- |
| `splitIndividualSearchTerms()` | Splits what the user types into the column's own input into words, or with `false` keeps it whole. Without a call, the table's `splitSearchTerms()` decides, as [Records](records.md#splitting-the-search-into-words) explains |
| `forceSearchCaseInsensitive()` | Compares the value and the term in lowercase, which PostgreSQL does without a call, or with `false` leaves the comparison to the database |

### Letting the user toggle a column

`toggleable()` lets the user hide and show a column through the table's column manager, which [Column manager](column-manager.md) explains.
The manager appears once a column is toggleable, and a column you hide with `hidden()` is not in it.
`toggledHiddenByDefault()` starts the column hidden, and it must come after `toggleable()`, which resets it.
`toggleable()` takes the same choice as its `isToggledHiddenByDefault` argument.
The example lets the user hide the status column, and starts with the views column hidden.

<Example name="tables/columns/toggleable" record="Post" />

The preview binds the table to the posts.

### Hiding a column

`hidden()` removes a column from the table while its condition holds, and `visible()` keeps it only while its condition holds.
The example hides the status column, so the table lists the title and the author.

<Example name="tables/columns/hidden" record="Post" />

The preview binds the table to the posts.

| Method | What it does |
| --- | --- |
| `hiddenOn()` | Hides the column while the table's Live Component is an instance of a class you pass, or of one in a list |
| `visibleOn()` | Shows the column only while the table's Live Component is an instance of a class you pass, or of one in a list |

### Aligning a column

`alignment()` aligns the heading and the cells of a column and takes a case of `Alignment`.
`Alignment::Start` and `Alignment::End` follow the writing direction, and `Alignment::Left` and `Alignment::Right` align to the left and the right on a left-to-right page.
`Alignment::Center` centers the content, and `Alignment::Justify` and `Alignment::Between` justify the text.
`alignStart()`, `alignCenter()`, `alignEnd()`, `alignJustify()`, `alignBetween()`, `alignLeft()` and `alignRight()` set the case of the same name.
The example centers the status column and aligns the views to the end.

<Example name="tables/columns/alignment" record="Post" />

The preview binds the table to the posts.

`verticalAlignment()` aligns the cells of a column to the top, the middle or the bottom of their row.
The alignment shows when another cell of the row is taller.
`VerticalAlignment::Start` aligns them to the top, `VerticalAlignment::Center` to the middle, which is the default, and `VerticalAlignment::End` to the bottom.
`verticallyAlignStart()`, `verticallyAlignCenter()` and `verticallyAlignEnd()` set the same cases.
The example narrows the title column so that long titles wrap onto two lines, and the views stay level with the top of each row.

<Example name="tables/columns/vertical-alignment" record="Post" />

The preview binds the table to the posts.

### Setting the width of a column

`width()` sets the width of a column as a CSS length such as `'8rem'`, or as an integer of pixels.
`grow()` lets a column take the width the other columns leave, and a column with a `width()` does not grow.
The example gives the status column a width of 8 rem and lets the title take the rest.

<Example name="tables/columns/width" record="Post" />

The preview binds the table to the posts.

| Method | What it does |
| --- | --- |
| `inline()` | Draws the content of a cell without the padding around it |

### Linking a cell to a URL

`url()` turns the cell into a link to the URL you give, and `openUrlInNewTab()` opens the link in a new tab.
`url()` takes the same choice as its `shouldOpenInNewTab` argument.
A closure that takes `$state` or `$relatedRecord` links each value on its own on `TextColumn`, `IconColumn`, `ImageColumn` and `ColorColumn`.
`$relatedRecord` is the object the value was read off, as [Reading the record behind a value](#reading-the-record-behind-a-value) explains.
A text cell links each value in every layout: as a badge, on a line of its own, or inline between commas.
A URL that starts with `http:`, `https:`, `mailto:` or `tel:` links.
A URL with any other scheme, such as `javascript:`, leaves the cell or the value without a link.
The example links each author's name to a page about the author, and the link opens in a new tab.

<Example name="tables/columns/url" record="Post" />

<UtilityInjection set="column" extras="Column::url" />

The preview binds the table to the posts and links to `example.com`, where an application links its own page.

### Running an action from a cell

`action()` turns the cell into a button, and a click runs what you give it.
A closure runs with the row's record.
An `Action` of the actions package, which [Action features](../actions/actions.md) explains, opens as a row action does.
[Table actions](actions.md#adding-actions-to-each-row) explains the row actions.
A string names a method of the table's Live Component, which receives the record.
A cell with both a plain `url()` and an `action()` opens the URL.
The example sends a [Notification](../notifications/notification.md) when the user clicks a title.

<Example name="tables/columns/action" record="Post" />

<UtilityInjection set="column" />

The preview binds the table to the posts.
The closure only sends the notification, where an application acts on the record.

| Method | What it does |
| --- | --- |
| `disabledClick()` | Draws the cell as plain content, without its link or button, while the condition holds, and refuses a request to run its closure or method for that row |

### Adding a tooltip

`tooltip()` sets the text the browser shows when the user rests the pointer on a cell, and `headerTooltip()` does the same for the heading.
Every Sylament column except `ViewColumn` draws `tooltip()`, and every column draws `headerTooltip()`.
A column that lists values draws a tooltip for each, save a text cell that joins them inline, which draws one.
A tooltip shows as plain text.
The example explains what each status means when the user rests the pointer on it.

<Example name="tables/columns/tooltip" record="Post" />

<UtilityInjection set="column" extras="Column::tooltip" />

The preview binds the table to the posts.

`emptyTooltip()` sets the tooltip of a cell with no value, which `TextColumn`, `IconColumn`, `ImageColumn` and `ColorColumn` draw.
The example gives the editor column a tooltip on its heading, and one on the cell of the author who has no editor.

<Example name="tables/columns/tooltip-header" />

### Setting a default value

`default()` sets what a cell shows when its value is empty: `null`, an empty list, or a text that is empty or holds only spaces.
`0` and `false` count as values.
A closure here cannot take `$state`, which is the value it computes.
The example shows "Unassigned" for the author who has no editor.

<Example name="tables/columns/default" />

### Computing the state of a cell

`state()` replaces the value a column reads from the record with the value you give, which can be a closure.
`getStateUsing()` is the same setter under another name.
The column's name then no longer reads the record, and only names the column.
A closure here cannot take `$state`, which is the value it computes.
The example numbers the rows from the loop the closure receives as `$rowLoop`, a value no record holds.

<Example name="tables/columns/state" record="Post" />

The preview binds the table to the posts.

### Counting related records

`counts()` shows how many related records each record has, and its argument names the relationship, as `counts('posts')` does for an author.
`sum()`, `avg()`, `min()` and `max()` take the relationship and a field of the related records, as `sum('posts', 'views')` adds the views of an author's posts.
`exists()` takes the relationship as `counts()` does, and its value is a boolean, which an [Icon column](icon-column.md#showing-a-boolean-as-an-icon) draws as an icon.
The table reads each figure for all the rows of the page at once.
The record has no property for it, so the column can have any name.
The example lists each author with the number of their posts and the total of their views.

<Example name="tables/columns/counts" record="Author" />

The preview binds the table to the authors.

The array form takes the relationship as a key and a closure that narrows the related records.
The name after `as` in a key such as `'posts as published_posts'` is the entry's alias.
Without `as`, the alias is the relationship and the function, such as `posts_count` or `posts_sum_views`.
The column with that name shows the entry's figure.
The example counts only the published posts of each author.

<Example name="tables/columns/counts-scope" record="Author" />

<UtilityInjection set="column" extras="Column::counts" />

The preview binds the table to the authors.

### Reading the record behind a value

`$relatedRecord` gives a closure the object that a value of the cell was read off, such as the `Tag` behind each name of `tags.name`.
`$record` stays the record of the row.
A closure that formats, decorates or links the values of a cell runs once for each value.
It receives the value as `$state` and the object as `$relatedRecord`.
`color()`, `icon()`, `tooltip()`, `url()`, `prefix()`, `formatStateUsing()`, `copyable()` and `alt()` take such a closure, and so do the arguments of `money()` and `date()`.
The example draws the tags of each post as badges, each in the color its tag stores.

<Example name="tables/columns/related-record" record="Post" />

<UtilityInjection set="column" extras="TextColumn::color" />

The preview binds the table to the posts.

A column named after the collection itself, such as `tags`, hands the closure each item as both `$state` and `$relatedRecord`.
`$relatedRecord` is `null` for any other value read from the row's own record, such as `title`, and for a value that `state()` or `default()` gives.
A text cell that lists its values inline formats and links each value with its object.
Its color, its icon, its tooltip and its other decorations are set once for the joined text, with `$relatedRecord` as `null`.
A `color()` closure whose parameter does not accept `null`, such as `Tag $relatedRecord`, throws a `TypeError` there.
`badge()` and `listWithLineBreaks()` draw each value on its own, as [Text column](text-column.md#listing-several-values) explains.

### Making a column visible from a screen width

`visibleFrom()` shows a column only from a breakpoint up, and `hiddenFrom()` hides it from the breakpoint up.
The breakpoints are `sm`, `md`, `lg`, `xl` and `2xl`, and any other value throws an `InvalidArgumentException` naming the column.
A column hides its heading and its cells together.
The example shows the views column from the `md` breakpoint up, and narrowing the browser window below it hides the column.

<Example name="tables/columns/visible-from" record="Post" />

The preview binds the table to the posts.

### Adding attributes to a column

`extraAttributes()` adds HTML attributes to the element that wraps the content of a cell, and `extraCellAttributes()` adds them to the cell's `<td>`.
A later call replaces the attributes of an earlier one unless it passes `merge: true`.
The example makes the titles bold through `extraAttributes()` and the views italic through `extraCellAttributes()`.

<Example name="tables/columns/attributes" record="Post" />

The preview binds the table to the posts.

| Method | What it does |
| --- | --- |
| `extraHeaderAttributes()` | Adds HTML attributes to the heading's `<th>`, as `extraCellAttributes()` does to the cell's `<td>` |

## Coloring the value

`TextColumn` and `IconColumn` take `color()` and `colors()`, which color the value.
They color the text of a text cell, its badge once `badge()` is on, as [Text column](text-column.md#showing-a-badge) explains, and the icon of an icon cell.
A color is the name of a palette, such as `success`, or a shade map, as [Colors](../styling/colors.md#what-a-color-can-be) explains.
A closure receives the value as `$state` and returns the color.
The example colors the status as green for a published post, amber for one in review, and gray for the rest.

<Example name="tables/columns/color" record="Post" />

<UtilityInjection set="column" extras="TextColumn::color" />

The preview binds the table to the posts.

A value that is an enum case implementing `HasColor` gives its own color when `color()` gives none, as [Enums](../support/enums.md#coloring-the-cases) explains.

`colors()` takes the same decision as a map from a color name to the value that gets it.
A closure in place of the value takes `$state` and returns whether it gets the color.
The last entry that matches wins, and an entry without a key sets its color for every value, so list it first.
The example colors published posts green, posts in review amber, and drafts gray.

<Example name="tables/columns/colors" record="Post" />

The preview binds the table to the posts.

## Copying the value

`TextColumn` and `ColorColumn` take `copyable()`, which lets the user click a cell to copy its value to the clipboard.
`copyMessage()` sets the message the cell shows after the copy.
The clipboard works on a secure page, over HTTPS or on `localhost`, and elsewhere the cell shows a failure message.
The example lets the user copy an author's email, and the cell then shows "Email copied".

<Example name="tables/columns/copyable" record="Author" />

The preview binds the table to the authors.

| Method | What it does |
| --- | --- |
| `copyableState()` | Copies another text than the one the cell shows |
| `copyMessageDuration()` | Sets how many milliseconds the message stays, 2000 when you set none |

## Wrapping the content

`TextColumn`, `IconColumn`, `ImageColumn` and `ColorColumn` take `wrap()`, which lets the content of a cell break onto several lines when it is wider than the column.
The example gives the title column a width of 12 rem, so the longer titles wrap onto a second line.

<Example name="tables/columns/wrap" record="Post" />

The preview binds the table to the posts.

## Showing a placeholder in an empty cell

`TextColumn`, `IconColumn`, `ImageColumn` and `ColorColumn` draw `placeholder()`, the text a cell shows when it has no value.
`SelectColumn` and `TextInputColumn` draw it as the placeholder of their input, as [Select column](select-column.md#changing-the-placeholder) and [Text input column](text-input-column.md#adding-a-placeholder) explain.
The example shows "No editor" for the author who has none.

<Example name="tables/columns/placeholder" />

## Separating a value into a list

`TextColumn`, `IconColumn`, `ImageColumn` and `ColorColumn` show a list of values as several values.
`separator()` splits a text value into such a list at the separator you pass, or at a comma when you pass none.
A closure here cannot take `$state`, which is the value it computes.
The example splits `php,symfony` into two tags, which the text column joins as "php, symfony".

<Example name="tables/columns/separator" />

`distinctList()` drops the repeated values of a list that a name reads through collections.
The example reads the tags of each author's posts, and without `distinctList()` a tag shows once for each post that has it.

<Example name="tables/columns/distinct-list" record="Author" />

The preview binds the table to the authors.

## Validating an editable column

`SelectColumn`, `ToggleColumn`, `CheckboxColumn` and `TextInputColumn` are editable: the user changes a value in the cell, and the table writes it to the record.
`constraint()` adds a constraint of Symfony's validator that the value must meet before the write, as [Validation](../forms/validation.md#adding-symfony-constraints) explains for fields.
`constraints()` adds a list of them.
A constraint class of your own that implements `ImplicitConstraint` runs on an empty value too, as on a field.
`validationMessages()` replaces the message of a constraint, keyed by the constraint's class, as [Validation](../forms/validation.md#changing-the-messages) explains.
A value that fails shows its message beneath the input and is not written.
On a table over a Doctrine query, a cell whose property does not accept `null` also refuses an empty value.

The example requires a title of at least three characters, and changing a title to `ab` shows "Use at least 3 characters."

<Example name="tables/columns/constraints" record="Post" />

The preview binds the table to the posts, writes to its own database, and keeps a change until the page reloads.

> [!WARNING]
> An editable column with no `disabled()` or `authorize()` writes to any record the table lists.
> Those two are the gates, as [Disabling an editable column](#disabling-an-editable-column) and [Authorizing an editable column](#authorizing-an-editable-column) explain.

## Disabling an editable column

`SelectColumn`, `ToggleColumn`, `CheckboxColumn` and `TextInputColumn` act on `disabled()`.
It draws the control disabled and makes the table refuse a write to the cell while the condition holds.
A closure decides for each row, since it receives the row's `$state`.
The example locks the status of the published posts.

<Example name="tables/columns/disabled" record="Post" />

<UtilityInjection set="column" />

The preview binds the table to the posts.

## Authorizing an editable column

`authorize()` on `SelectColumn`, `ToggleColumn`, `CheckboxColumn` and `TextInputColumn` asks the voters of Symfony's [Security](https://symfony.com/doc/current/security.html) whether the user may change the cell's record.
The ability defaults to `update`, and the voters decide on the row's record.
A cell the user may not change is drawn disabled, and the table refuses a write to it that a browser forges.
`authorize()` also takes `true`, `false`, a string or backed enum ability, or a closure that answers a bool, an `AccessDecision` or `null`, which denies.
It takes no `AccessDecision` directly.
`authorize(null)` removes the check.
A string or backed enum ability needs `symfony/security-bundle`.
A column with no `authorize()` call writes for every user.
The example allows a change to the status of the draft posts only.

<Example name="tables/columns/authorize" record="Post" />

<UtilityInjection set="column" />

The preview binds the table to the posts, and its kernel has no SecurityBundle, so it answers through a closure.

`hidden()` and `visible()` decide for the whole table whether a column shows, so their closure receives `$record` as `null` when the table draws.
A closure that reads `$record` therefore cannot hide one record's cell.
The table still silently refuses a write or a click to a cell that the closure hides for its record.
To gate a cell for one record, use `authorize()`, which draws it disabled.

## Running code when a cell is updated

`SelectColumn`, `ToggleColumn`, `CheckboxColumn` and `TextInputColumn` take `afterStateUpdated()`, which runs a closure after the table writes a cell, and `beforeStateUpdated()`, which runs one before.
Both receive the value the user entered as `$state`, and a value that fails validation reaches neither.
The example sends a notification after the user changes a title.

<Example name="tables/columns/after-state-updated" record="Post" />

<UtilityInjection set="column" extras="TextInputColumn::afterStateUpdated" />

The preview binds the table to the posts, writes to its own database, and keeps a change until the page reloads.

## Updating the record yourself

`SelectColumn`, `ToggleColumn`, `CheckboxColumn` and `TextInputColumn` take `updateStateUsing()`, which replaces the table's own write with a closure that receives the value as `$state`.
The closure must save the value itself.
A closure that throws `RecordWriteException` refuses the write: the cell shows its `invalidMessage`, or a generic message when you pass none.
The example is a Live Component, which [Rendering a table in a Live Component](../live-components/tables.md) explains.
It refuses a title another post has and otherwise saves the new title.
The example has no preview, since it saves through the entity manager the Live Component takes in its constructor.

<Example name="tables/columns/update-state-using" no-preview />

<UtilityInjection set="column" extras="TextInputColumn::updateStateUsing" />
