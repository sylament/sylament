---
title: Testing
description: Assert the records a table shows, and search, sort, filter and select them, in a PHPUnit test of your Live Component.
---

The tables package (`sylament/tables`) adds helpers to the tester a PHPUnit test drives a Live Component through.
They assert the records a table shows, and search, sort, filter and select them, as the user does.
The test case uses `Sylament\Tables\Testing\InteractsWithLiveComponents` in place of the actions package's trait of that name.
`createLiveComponent()` then returns the tables package's `Testable`, which extends the actions package's, so the helpers of the actions, forms and schemas packages stay available.
The actions package's [Testing](../actions/testing.md#creating-a-live-component-in-a-test) page explains how a test creates the tester with `createLiveComponent()`.

A test case that uses the actions package's trait alone gets the actions package's `Testable`.
The first table helper the test calls fails, for example with `Call to undefined method Sylament\Actions\Testing\Testable::assertCountTableRecords()`.
The component under test must implement `InteractsWithTable`.

The example tests the `PostTable` component of [Rendering a table in a Live Component](../live-components/tables.md).
It creates the component and asserts that the table lists the posts with the IDs 1, 2 and 3.

<Example name="tables/testing/post-table" no-preview />

The examples expect your test database to hold the twelve posts of the blog, as its fixtures seed them.

## Asserting the records of a table

`assertCanSeeTableRecords()` asserts that the table shows a row for each record you give it, and `assertCanNotSeeTableRecords()` that it shows none.
Name each record by its entity, by its key or, for a table of arrays, by the array.
`assertCountTableRecords()` asserts the number of records in all, which counts every page, after the filters and the search.
A count that differs fails with a message that names your count.
For example, `Failed asserting that the [App\Twig\Components\PostTable] table has [10] records in total.`

A table lists ten rows a page, and the two assertions of rows read the page the table shows.
A record on another page counts as not shown: `assertCanSeeTableRecords()` fails for it and `assertCanNotSeeTableRecords()` passes.
Pass `inOrder: true` to assert that the rows follow the order you give, with other rows allowed between them.

The example asserts that the `PostTable` shows posts 3, 1 and 2, and posts 1, 2 and 10 in that order.
It asserts that posts 11 and 12, on the second page, are not shown, and that the table counts twelve records.

<Example name="tables/testing/records" no-preview />

## Calling a table's actions

`TestAction`, which the actions package's [Testing](../actions/testing.md#calling-an-action-of-a-schema-component) page explains, names an action of a table with `table()`.
It takes the record the action acts on, as an entity, its key or an array record.
With no argument it names an action of the table itself, such as a header action.
A Live Component's own `table(Table $table)` method shares the name.
Without `table()`, a name reaches the component's own `<name>Action()` method, and the call fails when the component has none.

The actions package's [Testing](../actions/testing.md#calling-an-action) page explains `callAction()`, which takes the `TestAction`.

The example tests the `PostReviewTable` component of [Rendering a table in a Live Component](../live-components/tables.md#hosting-filters-and-actions).
It calls the `delete` action of post 6 and asserts that the post is gone.

<Example name="tables/testing/row-action" no-preview />

## Filtering the table

`filterTable()` sets a filter as the user does, and the table narrows its records at once.
[Filters](filters.md) explains how a table gets its filters.
It takes the filter's name as `make()` gives it, or the class of a filter with a default name, as [Overriding a component](../customization/components.md#giving-a-class-of-your-own-a-default-name) explains.
It first asserts that the filter exists, as `assertTableFilterExists()` does, so it fails for a filter the table lacks.
The call keeps every other filter applied.

The second argument is the filter's value, and its shape follows the filter.
A `TernaryFilter`, which [Ternary filter](ternary-filter.md) explains, takes `true` for Yes, which the name alone also gives, and `false` for No.
A `SelectFilter` takes the key of an option, a backed enum case or, with `multiple()`, a list of them, as [Select filter](select-filter.md#selecting-multiple-options) explains.
Any other filter takes an array of its form's fields, or `true` to turn it on and `false` to turn it off.

The `PostBrowserTable` component lists the posts with a searchable title and a status column that also has a search field of its own.
The status cell publishes the post when the user clicks it.
A views column is sortable.
It has a Status select filter, a Featured ternary filter and a bulk delete action.

<Example name="tables/testing/post-browser-table" no-preview />

The example filters the `PostBrowserTable` by the draft status, which leaves posts 6, 10 and 12.
It then filters by Featured, which no draft post is.

<Example name="tables/testing/filter" no-preview />

## Calling a bulk action

`selectTableRecords()` selects the records a bulk action then receives, each given as an entity or a key.
[Table actions](actions.md#adding-bulk-actions) explains how a table gets its bulk actions.
It replaces the selection, so call it after the search and the filters.
A change of either clears the selection, unless the table calls `deselectAllRecordsWhenFiltered(false)`.
[Table actions](actions.md#keeping-selected-records-when-filtering) explains the setting.

`bulk()` of `TestAction` names a bulk action, and it acts only together with `table()`.
A prebuilt bulk action has the default name of its single action: `DeleteAction` and `DeleteBulkAction` are both `delete`, as [Delete bulk action](../actions/delete-bulk-action.md) explains.
`callAction(DeleteBulkAction::class)` therefore names the component's own `delete` action, as a name without `table()` does.
`->table()` alone names the table's header action of that name, and a row action of that name needs its record, `->table($record)`.
Only `->table()->bulk()` names the bulk action.
`callAction(DeleteBulkAction::class)` on the `PostBrowserTable`, which has no `deleteAction()` method, fails with `Failed asserting that an action with name [delete] is visible on the [App\Twig\Components\PostBrowserTable] component.`

The example selects posts 6 and 10 of the `PostBrowserTable` and calls the bulk `delete` action.
It asserts that ten posts remain and that one of them is a draft.

<Example name="tables/testing/bulk" no-preview />

## Searching the table

`searchTable()` types a term into the table's search field.
The table searches the columns that set `searchable()`, as [Column features](columns.md#searching-a-column) explains, and a call with no argument clears the term.

`searchTableColumns()` types a term into the search field of each column you name, as an array keyed by the column's name.
Only a column that sets `searchable(isIndividual: true)` has a field of its own, and the table ignores a term for any other column.
The call replaces every column term the test set before.

The example searches the titles of the `PostBrowserTable` for Twig, which leaves posts 2 and 6.
It searches the status column for draft, which leaves posts 6, 10 and 12.

<Example name="tables/testing/search" no-preview />

## Sorting the table

`sortTable()` sorts the table by a column in the direction `'asc'` or `'desc'`, as [Column features](columns.md#sorting-by-a-column) explains.
Without a direction, the call acts as a click on the column header: the column sorts ascending, then descending, then not at all.
The table ignores a column that does not set `sortable()`, and the call passes, so the assertion of the order is what fails.

The example sorts the `PostBrowserTable` by views in descending order, and asserts that posts 5, 9 and 7 come first, in that order.

<Example name="tables/testing/sort" no-preview />

## Removing the filters

`removeTableFilter()` clears one filter, as the user does by removing its indicator.
It takes the filter's name or class, and it passes for a name the table lacks.
A second argument names one field of the filter's form, and the call then clears that field and keeps the others.

`removeTableFilters()` clears the search, the column searches and every filter whose chip the user can remove, as the Remove all filters button does.
`resetTableFilters()` restores the defaults of the filters, as the Reset action does.
A filter with `default()` then applies again, as [Filters](filters.md#applying-a-filter-by-default) explains.

The example sets the Status and Featured filters of the `PostBrowserTable` and removes the Status filter, which leaves the eight posts that are not featured.
It then removes every filter, sets Status again, which leaves the three drafts, and resets the filters, and the table counts all twelve posts.

<Example name="tables/testing/remove-filters" no-preview />

## Calling a column's action

`callTableColumnAction()` clicks the cell of a column and runs its `action()` closure, as [Column features](columns.md#running-an-action-from-a-cell) explains.
It takes the column's name and the record of the row, as an entity or a key, and it asserts that the column exists first.
The call passes without running anything for a record the table's filters leave out or a hidden column.
It also passes for a column with no `action()` or one whose `action()` is an `Action`.
A column whose `action()` is an `Action` opens as a row action does, and `callAction()` with `TestAction`'s `table()` calls it.

The example clicks the status cell of post 6 in the `PostBrowserTable` and asserts that the post is published.

<Example name="tables/testing/column-action" no-preview />

## Loading a lazy-loaded table

`loadTable()` loads the records of a table that sets `lazyLoaded()`, as [Records](records.md#loading-the-records-lazily) explains.
Before the call, such a table shows no rows: `assertCanSeeTableRecords()` fails, `assertCanNotSeeTableRecords()` passes for every record, and `assertCountTableRecords()` already counts them.
On a table without `lazyLoaded()` the call changes nothing.

The `LazyPostTable` component lists the posts and sets `lazyLoaded()`.

<Example name="tables/testing/lazy-post-table" no-preview />

Without `loadTable()`, `assertCanSeeTableRecords()` fails with `Failed asserting that a table row with key [1] is visible on the [App\Twig\Components\LazyPostTable] component.`

The example loads the table and asserts that it shows posts 1, 2 and 3.

<Example name="tables/testing/lazy" no-preview />

## Asserting that a column exists

`assertTableColumnExists()` asserts that the table has a column of the name you give, as `make()` gives it.
It fails with `Failed asserting that a table column with name [headline] exists on the [App\Twig\Components\PostBrowserTable] component.`

A closure as the second argument checks the column.
It receives only the column, typed `Column`, and must return `true`.
`record:` binds the column to a record first, given as an entity, a key or an array record, so the closure reads that row's cell.
A closure that returns `false` fails with `Failed asserting that a column with the name [views] and provided configuration exists on the [App\Twig\Components\PostBrowserTable] component.`

The example asserts that the `PostBrowserTable` has a `title` column, and that the `views` column of post 5 shows 2180.

<Example name="tables/testing/column-exists" no-preview />

## Asserting that a filter exists

`assertTableFilterExists()` asserts that the table has a filter of the name or class you give, as `filterTable()` takes it.
It fails with `Failed asserting that a table filter with name [headline] exists on the [App\Twig\Components\PostBrowserTable] component.`

A closure as the second argument checks the filter.
It receives only the filter, typed `BaseFilter`, and must return `true`.
It fails with `Failed asserting that a table filter with name [status] and provided configuration exists on the [App\Twig\Components\PostBrowserTable] component.`

The example asserts that the `featured` filter of the `PostBrowserTable` is a `TernaryFilter`.

<Example name="tables/testing/filter-exists" no-preview />

## All testing methods

| Method | What it does |
| --- | --- |
| `assertCanSeeTableRecords()` | Asserts that the table shows a row for each record, in the given order with `inOrder: true` |
| `assertCanNotSeeTableRecords()` | Asserts that the table shows no row for any of the records |
| `assertCountTableRecords()` | Asserts the number of records across every page, after the filters and the search |
| `TestAction`'s `table()` | Names a table action of the record you give, or with no argument an action of the table itself |
| `TestAction`'s `bulk()` | Names a bulk action of the table, together with `table()` |
| `selectTableRecords()` | Replaces the selection with the records, given as entities or keys |
| `filterTable()` | Sets a filter, given by its name or class, to the value you give |
| `removeTableFilter()` | Clears one filter, or one field of its form, and passes for an unknown filter |
| `removeTableFilters()` | Clears the search, the column searches and every filter whose chip can be removed |
| `resetTableFilters()` | Restores the filters' defaults, as the Reset action does |
| `searchTable()` | Types a term into the search field, or clears it with no argument |
| `searchTableColumns()` | Types a term into the search field of each column named, replacing earlier terms |
| `sortTable()` | Sorts by a column, or cycles its sort with no direction, as a click on its header does |
| `callTableColumnAction()` | Runs the `action()` closure of a column's cell for a record |
| `toggleAllTableColumns()` | Shows every toggleable column through the [Column manager](column-manager.md), or hides each with `false` |
| `loadTable()` | Loads the records of a table that sets `lazyLoaded()` |
| `assertTableColumnExists()` | Asserts that a column exists, and that a closure accepts it, for a record with `record:` |
| `assertTableFilterExists()` | Asserts that a filter exists, and that a closure accepts it |
