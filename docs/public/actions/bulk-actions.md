---
title: Bulk actions
description: Run an action on the records the user selects in a table, and read, clear and report on the selection.
---

A bulk action is an action that runs on the records the user selects in a table, and the actions package (`sylament/actions`) provides it.
`DeleteBulkAction`, `DetachBulkAction` and `DissociateBulkAction` are prebuilt bulk actions, which [Delete bulk action](delete-bulk-action.md), [Detach bulk action](detach-bulk-action.md) and [Dissociate bulk action](dissociate-bulk-action.md) explain.
A `BulkActionGroup` holds several bulk actions in one button, as [Action group](action-group.md#grouping-bulk-actions) explains.

`BulkAction::make()` takes the action's name, which is required and gives the label, as [Action features](actions.md#labeling-an-action) explains.
A table lists it in `toolbarActions()`, which makes the table draw a checkbox on each row, as [Table actions](../tables/actions.md#adding-bulk-actions) explains.
The toolbar shows the action only while the user has ticked a record.
A click runs the action for the ticked records, and the action's closures receive them as `$records`.
A bulk action sends no notification until you set a title, as [Action features](actions.md#sending-a-success-notification) explains.
The example adds an Export action whose notification counts the selected posts.
Tick two posts and click Export, and the notification reads "Posts exported: 2".

<Example name="actions/bulk-actions/simple" record="Post" />

The preview binds the table to the posts.

## Reading the selected records

`$records` holds the records the user ticked that the table lets them select, as `checkIfRecordIsSelectableUsing()` decides, which [Table actions](../tables/actions.md#preventing-records-from-being-selected) explains.
`$recordsQuery`, or a parameter typed with `QueryBuilder`, receives a query for the same records as `$records`, whatever `fetchSelectedRecords()` says.
A write through it reaches only the records the table lets the user select.
The names an action's closures receive are in [Utility injection](../support/utility-injection.md#what-each-context-passes).
A table that lists `records()` rows, which [Records](../tables/records.md#listing-records-from-outside-doctrine) explains, gives `$records` as the rows' arrays.

`fetchSelectedRecords(false)` makes `$records` hold the keys of the selected records as strings, in place of the records.
A table of `records()` rows ignores it.
The example reads the keys: tick the first two posts and click Export, and the notification reads "Post keys: 1, 2".

<Example name="actions/bulk-actions/fetch-keys" record="Post" />

<UtilityInjection set="action" />

The preview binds the table to the posts.

## Deselecting the records after the action

`deselectRecordsAfterCompletion()` clears the selection once the action has run, also when the action ends as a failure.
Without it the selection stays after the action runs.

`DeleteBulkAction`, `DetachBulkAction` and `DissociateBulkAction` set it.
The example clears the selection after Export.
Tick two posts and click Export, and the notification reads "Posts exported" while the ticks and the selection banner disappear.

<Example name="actions/bulk-actions/deselect" record="Post" />

The preview binds the table to the posts.

## Reporting the records the action could not process

`reportBulkProcessingFailure()` counts one selected record as failed, and you call it on the action once per record your code could not process.
The action counts the selected records when it hands out `$recordsQuery`, or when your code first reports or calls `getTotalSelectedRecordsCount()`.
A closure that reports need not read `$records`.
A closure that deletes through `$recordsQuery` reports against the selection as it was before the delete.
Handing out `$recordsQuery` costs one query for the selected keys, and a table with `checkIfRecordIsSelectableUsing()` also loads the selected records to ask it.
Counting never changes the `$records` the action hands your closure.

An action that reported a failure ends as a failure.
The action then sends its failure notification in place of the success one, as [Action features](actions.md#sending-a-failure-notification) explains.
That notification is a warning when some records succeeded and danger when none did, and it stays until the user closes it.
The closures of `failureNotificationTitle()` and `failureNotification()` receive the counts as `$successCount`, `$failureCount`, `$totalCount` and `$isAll`.
The example reports each draft post as a record the export could not process.
Tick "Getting started with Symfony" and "Writing reusable Twig components" and click Export, and a warning reads "Exported 1 of 2 posts".
Ticking only published posts shows "Posts exported".

<Example name="actions/bulk-actions/report-failure" record="Post" />

<UtilityInjection set="action" extras="Action::failureNotificationTitle" />

The preview binds the table to the posts.

| Method | What it does |
| --- | --- |
| `reportBulkProcessingSuccessfulRecordsCount()` | Sets how many of the selected records succeeded, for a closure that learns the count from one call |
| `reportCompleteBulkProcessingFailure()` | Counts every selected record as failed, for a closure whose one write failed as a whole |

## Accessing the selected records from any action

`accessSelectedRecords()` gives an action the selected records as `$records` and `$recordsQuery`, and `BulkAction` calls it for you.
A plain `Action` that calls it shows in the toolbar at all times, and its `$records` is empty while nothing is ticked.
The table draws the checkboxes for such an action only with `selectable()`, as [Table actions](../tables/actions.md#selecting-records-without-bulk-actions) explains.
The example lists a plain Export action beside `selectable()`: tick two posts and click Export, and the notification reads "Posts exported: 2".

<Example name="actions/bulk-actions/access-selected" record="Post" />

<UtilityInjection set="action" />

The preview binds the table to the posts.

| Method | What it does |
| --- | --- |
| `bulk()` | Hides the action until the user ticks a record, as `BulkAction` does; the table needs `selectable()` to draw the checkboxes |
