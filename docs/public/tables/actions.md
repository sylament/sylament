---
title: Table actions
description: Add actions to each row, the header and the toolbar of a table, and let the user select rows for bulk actions.
---

Table actions are the actions a table shows on each row, in its header and in its toolbar, and the tables package (`sylament/tables`) provides them.
A bulk action among them runs on the rows the user selects.
Each one is an action of the actions package (`sylament/actions`), such as `EditAction`, which [Edit action](../actions/edit-action.md) explains, and [Actions](../actions/index.md) lists them all.
`recordActions()` takes the actions of the rows.
The example gives every post an Edit action, whose modal holds a field for the title.

<Example name="tables/actions/simple" record="Post" />

The preview binds the table to the posts, and a saved title stays until the page reloads.

## Adding actions to each row

`recordActions()` sets the actions that the table draws in a cell of every row, and each one acts on the record of its row.
The table draws an action as a small link, unless the action sets another look, such as `button()`, or its own `size()`.
[Action features](../actions/actions.md#drawing-the-action-as-a-button-or-a-link) explains the looks, and [Action features](../actions/actions.md#sizing-an-action) explains `size()`.
An action that is hidden for a record does not show on that row.
The actions cell appears once an action is visible for some record of the page.
The example draws an Edit link on each post and a Delete link on each post that is not published.
Delete asks the user to confirm in a modal, as [Delete action](../actions/delete-action.md) explains.

<Example name="tables/actions/row-actions" record="Post" />

The preview binds the table to the posts, and a deleted post stays gone until the page reloads.

The position decides where the actions cell sits in a row.
`recordActions()` takes it as `position:`, and `recordActionsPosition()` sets it on its own.
A `RecordActionsPosition` case names the place:

- `AfterColumns`, the default, puts the cell after the last column.
- `BeforeColumns` puts it before the first column.
- `AfterCells` and `BeforeCells` put it in the last and the first cell of the row.

The cases differ only around a checkbox cell on the same side, which [Positioning the checkboxes](#positioning-the-checkboxes) explains.
A row reads in this order: `BeforeCells`, the checkbox before the columns, `BeforeColumns`, the columns, `AfterColumns`, the checkbox after the columns, `AfterCells`.
Without a checkbox, `BeforeCells` and `BeforeColumns` land in one place, and so do `AfterColumns` and `AfterCells`.
The example puts the Delete link in the first cell of each row.

<Example name="tables/actions/row-actions-position" record="Post" />

The preview binds the table to the posts.

| Method | What it does |
| --- | --- |
| `pushRecordActions()` | Adds actions after those already set, with the same small-link look as `recordActions()` |

## Adding bulk actions

A bulk action is an action that the user runs on the rows they select.
`toolbarActions()` takes the toolbar's actions, and a `BulkActionGroup` holds bulk actions such as `DeleteBulkAction` in one Bulk actions button.
[Action group](../actions/action-group.md#grouping-bulk-actions) explains `BulkActionGroup`, and [Delete bulk action](../actions/delete-bulk-action.md) explains `DeleteBulkAction`.
An action that is not a bulk action shows in the toolbar at all times.
`toolbarActions()` replaces the actions the toolbar had.

`groupedBulkActions()` is the shorthand for the `BulkActionGroup` form: it wraps the actions it takes in one group and passes it to `toolbarActions()`.

A visible `BulkAction`, such as `DeleteBulkAction`, in the toolbar, the header or a row turns the selection on by itself.
The table then draws a checkbox on each row and one in the header that ticks the page's rows.
A click on a row's checkbox with Shift held gives every row since the previous click the same state.
A banner over the rows reads "1 record selected" with a Select all and a Deselect all link.
Ticking a row sends nothing to the server until an action runs.
[Bulk actions](../actions/bulk-actions.md) explains how to write a `BulkAction`.

A change of page or of the sort keeps the selection.
A change of the filters or the search clears it, as [Keeping selected records when filtering](#keeping-selected-records-when-filtering) explains.
The example lists a Delete selected action in a Bulk actions button, which shows once the user ticks a post.

<Example name="tables/actions/bulk-actions" record="Post" />

The preview binds the table to the posts, and deleted posts stay gone until the page reloads.

| Method | What it does |
| --- | --- |
| `pushToolbarActions()` | Adds actions after those already in the toolbar |

## Adding actions to the header

`headerActions()` sets the actions in the table's header, which draws when the table has a heading, a description or a visible header action.
[Table](table.md#giving-the-table-a-heading) explains `heading()` and `description()`.
The actions sit at the end of the header, and `headerActions()` replaces the actions the header had.
The example adds a New post button, the `CreateAction` that [Create action](../actions/create-action.md) explains.
Its modal asks for the title and the publication date, and the user must fill both.

<Example name="tables/actions/header-actions" record="Post" />

The preview binds the table to the posts, and a created post stays until the page reloads.

`HeaderActionsPosition::Adaptive`, the default, sets the heading and the actions in one row from the width of Tailwind's `sm` breakpoint, with the actions at the end.
On a narrower viewport it stacks them.
`HeaderActionsPosition::Bottom` stacks the actions under the heading at every width.
`headerActions()` takes it as `position:`, and `headerActionsPosition()` sets it on its own.
The example puts the actions under the heading Posts.

<Example name="tables/actions/header-actions-position" record="Post" />

The preview binds the table to the posts.

| Method | What it does |
| --- | --- |
| `pushHeaderActions()` | Adds actions after those already in the header |

## Selecting records without bulk actions

`selectable()` draws the checkboxes and the selection banner whether or not the table has a bulk action.
An action that calls `accessSelectedRecords()` then reads the records the user ticked, as [Bulk actions](../actions/bulk-actions.md#accessing-the-selected-records-from-any-action) explains.
`selectable(false)` draws no checkbox even beside a bulk action, so its bulk actions never show.
The example draws a checkbox on each post, and ticking one shows "1 record selected" in the banner.

<Example name="tables/actions/selectable" record="Post" />

The preview binds the table to the posts, and no action reads the selection.

## Preventing records from being selected

`checkIfRecordIsSelectableUsing()` takes a closure that says whether the user can select a record.
A record it rejects draws no checkbox, and the header and group checkboxes skip it.
The bulk actions receive only the records it accepts.
The closure receives the record as `$record`, and a parameter typed with the record's class receives it under any name.
To count the selectable records, the table asks the closure about every record the filters admit, so the cost grows with the table.
The example accepts the posts that are not published.
The first page then shows a checkbox on four rows, and ticking one shows Select all 6 in the banner.

<Example name="tables/actions/selectable-using" record="Post" />

<UtilityInjection set="table" extras="Table::checkIfRecordIsSelectableUsing" />

The preview binds the table to the posts.

## Selecting all records

The banner's Select all link carries the number of records the table can select.
By default a click selects every record the filters admit, on every page, and sends nothing to the server.
The user can then untick records, and a bulk action receives every record the filters admit when it runs, except the unticked ones.
`selectCurrentPageOnly()` limits Select all to the records of the current page, and a record ticked on another page stays selected.
A table whose rows come from `records()`, which [Records](records.md#listing-records-from-outside-doctrine) explains, always selects the current page only.
The example limits Select all to the page, so ticking a post shows Select all 10, which ticks the ten posts of the first page.

<Example name="tables/actions/select-current-page-only" record="Post" />

The preview binds the table to the posts.

| Method | What it does |
| --- | --- |
| `trackDeselectedRecords(false)` | Makes Select all ask the server for every record's key at once, so a bulk action receives only the records selected then |

## Keeping selected records when filtering

`deselectAllRecordsWhenFiltered()` decides whether a change of the filters, of the search or of a column's search clears the selection, which it does by default.
`deselectAllRecordsWhenFiltered(false)` keeps the selection.
It also turns off `trackDeselectedRecords()`, so Select all then asks the server for every key.
[Filters](filters.md) explains the filters, which wait for the user to click Apply filters.

> [!WARNING]
> With `deselectAllRecordsWhenFiltered(false)`, a bulk action receives selected records that the filters and the search now hide.
> Keep the default for an action that deletes or changes records.

The example keeps the selection across a filter.
The user ticks a post that is not featured, opens the filters, chooses Yes for Featured and clicks Apply filters.
The banner still counts the post that the filter hides.

<Example name="tables/actions/deselect-when-filtered" record="Post" />

The preview binds the table to the posts.

## Selecting records by group

A grouped table draws a checkbox in each group's heading row, which ticks every record of the group on every page, unless `selectCurrentPageOnly()` limits it.
[Grouping](grouping.md#grouping-the-records-by-default) explains `defaultGroup()`, and [Grouping](grouping.md#showing-only-the-groups-summaries) explains `groupsOnly()`, which draws no checkbox at all.
`selectGroupsOnly()` removes the checkbox in the header and the banner's Select all link, so the user ticks a group or a single record.
The example groups the posts by status, and ticking the heading Status: published selects the six published posts, four of them on the first page.

<Example name="tables/actions/select-groups-only" record="Post" />

The preview binds the table to the posts.

## Positioning the checkboxes

`recordCheckboxPosition()` takes a `RecordCheckboxPosition` case that places the checkbox of each row.
`RecordCheckboxPosition::BeforeCells`, the default, puts it before the columns, with the header checkbox in the same column.
`RecordCheckboxPosition::AfterCells` puts both after the columns.
The example moves the checkboxes to the last cell of each row.

<Example name="tables/actions/checkbox-position" record="Post" />

The preview binds the table to the posts.
