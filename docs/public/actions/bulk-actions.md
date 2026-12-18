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
A write through it reaches only the records the table lets the user select, which [Authorizing each record](#authorizing-each-record) qualifies.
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

Both `reportBulkProcessingFailure()` and `reportCompleteBulkProcessingFailure()` take a key and a message.
The failure notification lists the message of each key once.
A message is a string, a translatable message or a closure that receives the counts of its key.
A report with no key counts without a message, and `missingBulkProcessingFailureNotificationMessage()` adds one line for those, as [Writing the failure notification's body](#writing-the-failure-notifications-body) explains.
A keyed report with no message counts as a failure and adds no line.
Reports of `reportBulkProcessingFailure()` under one key add up to its count, while `reportCompleteBulkProcessingFailure()` counts the whole selection under its key.

An action that reported a failure ends as a failure.
The action then sends its failure notification in place of the success one, as [Action features](actions.md#sending-a-failure-notification) explains.
That notification is a warning when some records succeeded and danger when none did, and it stays until the user closes it.
The closures of `failureNotificationTitle()` and `failureNotification()` also receive the counts and the reported messages.
The example reports each draft post as a record the export could not process.
Tick "Getting started with Symfony" and "Writing reusable Twig components" and click Export, and a warning reads "Exported 1 of 2 posts".
Ticking only published posts shows "Posts exported".

<Example name="actions/bulk-actions/report-failure" record="Post" />

<UtilityInjection set="action" extras="Action::failureNotificationTitle" />

The preview binds the table to the posts.

<UtilityInjection set="action" extras="Action::reportBulkProcessingFailure" />

| Method | What it does |
| --- | --- |
| `reportBulkProcessingSuccessfulRecordsCount()` | Sets how many of the selected records succeeded, for a closure that learns the count from one call |
| `reportCompleteBulkProcessingFailure()` | Counts every selected record as failed, for a closure whose one write failed as a whole; takes the same key and message as `reportBulkProcessingFailure()` |

<UtilityInjection set="action" extras="Action::reportCompleteBulkProcessingFailure" />

## Authorizing each record

`authorizeIndividualRecords()` asks whether the user may act on each selected record, and `$records` then holds only the records it grants.
Pass an ability as a string or an enum, which the voters of Symfony's [Security](https://symfony.com/doc/current/security.html) answer for each record.
A backed enum asks its value, and any other enum its case name.
Or pass a closure that receives the record as `$record`, or by its own class, and answers a bool or an `AccessDecision`.
The call with no argument asks the Live Component's answer.
It throws a `LogicException` when the component gives none, as [Rendering actions in a Live Component](../live-components/actions.md#authorizing-the-components-actions) explains.
`false` and `null` leave the selection as it is.
A record the user may not act on counts as a failed record, so the action ends as a failure.
[Reporting the records the action could not process](#reporting-the-records-the-action-could-not-process) explains the failure.
It does not combine with `fetchSelectedRecords(false)` or with a table of `records()` rows.
The action throws a `LogicException` there, because a voter decides on a record.

A denial that is a `DenyResponse` carries a key and a message.
The failure notification lists the message of each key once, and a message closure receives that key's count.
A closure given to `DenyResponse::getMessageUsing()` receives the counts of its key.
A denial with no message, such as a voter's, and a key whose message is empty are counted and not listed.
`missingBulkAuthorizationFailureNotificationMessage()` adds one message for them, as [Writing the failure notification's body](#writing-the-failure-notifications-body) explains.
The example deletes the posts the user ticks unless they are published.
Tick a draft post and a published post and click Delete selected and then Delete.
A warning reads "Deleted 1 of 2" and lists "Published posts cannot be deleted.".

<Example name="actions/bulk-actions/authorize-individual-records" record="Post" />

<UtilityInjection set="action" extras="DenyResponse::getMessageUsing" />

The preview binds the table to the posts.

> [!CAUTION]
> `$recordsQuery`, or a parameter typed `QueryBuilder`, stays unfiltered under `authorizeIndividualRecords()`, so a write through it reaches records the user may not act on.
> Write through `$records` when you authorize each record.

## Writing the failure notification's body

`failureNotificationBody()` sets the body of the failure notification in place of the list of reported messages.
It takes a string, a message or a closure that receives the counts and the reported messages.
The body is HTML, and the notification sanitizes it as it does every body.
The message injections hold the text as it was reported, and only the default list escapes it.
A closure that joins them must escape each string, for example with `htmlspecialchars()`, or join `Markup` it builds itself.
The example replaces the body with a count in bold.
Tick two posts and click Export, and the notification reads "Export failed" with "2 posts were not exported."

<Example name="actions/bulk-actions/failure-body" record="Post" />

<UtilityInjection set="action" extras="Action::failureNotificationBody" />

The preview binds the table to the posts.

| Method | What it does |
| --- | --- |
| `missingBulkAuthorizationFailureNotificationMessage()` | Sets the line that counts the denied records no message explains; `DeleteBulkAction` sets one |
| `missingBulkProcessingFailureNotificationMessage()` | Sets the line that counts the failures reported with no key |

<UtilityInjection set="action" extras="Action::missingBulkAuthorizationFailureNotificationMessage" />

<UtilityInjection set="action" extras="Action::missingBulkProcessingFailureNotificationMessage" />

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
