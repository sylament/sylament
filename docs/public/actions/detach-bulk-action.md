---
title: Detach bulk action
description: Let the user remove the records they select from a many-to-many relationship, behind a confirmation modal.
---

`DetachBulkAction` is a prebuilt action of the actions package (`sylament/actions`) that lets the user remove the records they select from a many-to-many relationship.
It reads "Detach selected" with an x-mark icon in the danger color.
The table shows it in its toolbar once the user ticks a record.
Its modal asks for a confirmation.
The heading reads "Detach selected" and the plural of the table's record label, as [Table](../tables/table.md#labeling-the-records) explains.
For a table of tags it reads "Detach selected Tags".
The modal's text reads "Are you sure you would like to do this?" under an x-mark icon, with a Cancel button and a Detach button.
Detaching removes the selected records from the relationship, sends a "Detached" [Notification](../notifications/notification.md) and clears the selection.

Create one with `DetachBulkAction::make()`, and list it in a table's `toolbarActions()`, as [Table actions](../tables/actions.md#adding-bulk-actions) explains.
It is a bulk action, which [Bulk actions](bulk-actions.md) explains.
The table must list a many-to-many relationship, such as the tags of a post, as [Records](../tables/records.md#listing-a-relationships-records) explains.
[Attach action](attach-action.md) is the action that adds records to it.
Its name is `detach`, unless you pass another to `make()`.
The example lists a Detach selected action in the toolbar of the tags of a post.
Tick php, click Detach selected and then Detach, and the php row leaves the table while a "Detached" notification appears.

<Example name="actions/detach-bulk-action/simple" relationship="Post.tags" />

The preview lists the tags of the first post, and a detached tag stays detached until the page reloads.

Detaching removes each selected record from the table's relationship and flushes once.
The removal goes through the entity's remover.
The entity needs an adder and a remover for the association, such as `addTag()` and `removeTag()`, as [Select](../forms/select.md#taking-the-options-from-a-relationship) explains.
The records stay in the database.
The whole selection is detached or none of it is.
The action sets `deselectRecordsAfterCompletion()`, so it clears the selection after it runs, also when the detach fails, as [Bulk actions](bulk-actions.md#deselecting-the-records-after-the-action) explains.
`using()` replaces the detach, as [Action features](actions.md#using-your-own-code-in-place-of-the-default) explains.
Your closure reports each record it could not detach with `reportBulkProcessingFailure()`, as [Bulk actions](bulk-actions.md#reporting-the-records-the-action-could-not-process) explains.

`fetchSelectedRecords(false)` makes the action detach the selected records through their keys, as [Bulk actions](bulk-actions.md#reading-the-selected-records) explains.

The default detach needs a table that lists a relationship.
On any other table, such as a `records()` table, as [Records](../tables/records.md#listing-records-from-outside-doctrine) explains, the action throws a `LogicException` when the user confirms.

The action ends as a failure when the database refuses the write, and nothing is detached then.
It sends a danger notification that reads "Failed to detach 2 records" when two records are selected, or "Failed to detach 1 record" for one.
The count is every selected record.
A record the user may not detach under `authorizeIndividualRecords()` counts once, as a denial, apart from the failed write, as [Bulk actions](bulk-actions.md#authorizing-each-record) explains.
The notification stays until the user closes it, as [Notification](../notifications/notification.md#making-a-notification-persistent) explains.
`failureNotificationTitle()` replaces its title, as [Action features](actions.md#sending-a-failure-notification) explains.

[Action features](actions.md) explains the names every action has, such as its label, its look and its notifications.
