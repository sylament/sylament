---
title: Delete bulk action
description: Let the user delete the records they select in a table, behind a confirmation modal.
---

`DeleteBulkAction` is a prebuilt action of the actions package (`sylament/actions`) that lets the user delete the records they select.
It reads "Delete selected" with a trash icon in the danger color.
The table shows it in its toolbar once the user ticks a record.
Its modal asks for a confirmation.
The heading reads "Delete selected" and the plural of the table's record label, as [Table](../tables/table.md#labeling-the-records) explains.
For a table of posts it reads "Delete selected Posts".
The modal's text reads "Are you sure you would like to do this?" under a warning icon, with a Cancel button and a Delete button.
Deleting removes the selected records, sends a "Deleted" [Notification](../notifications/notification.md) and clears the selection.

Create one with `DeleteBulkAction::make()`, and list it in a table's `toolbarActions()`, as [Table actions](../tables/actions.md#adding-bulk-actions) explains.
It is a bulk action, which [Bulk actions](bulk-actions.md) explains.
Its name is `delete`, unless you pass another to `make()`.
The example lists a Delete selected action in the toolbar of the posts.
Tick two posts, click Delete selected and then Delete, and the two posts leave the table while a "Deleted" notification appears.

<Example name="actions/delete-bulk-action/simple" record="Post" />

The preview binds the table to the blog's posts, and the deleted posts stay gone until the page reloads.

Deleting loads the selected records, removes each one through the entity manager that maps their class, and flushes once.
The whole selection is deleted or none of it is.
The action sets `deselectRecordsAfterCompletion()`, so it clears the selection after it runs, also when the delete fails, as [Bulk actions](bulk-actions.md#deselecting-the-records-after-the-action) explains.
`using()` replaces the delete, as [Action features](actions.md#using-your-own-code-in-place-of-the-default) explains.
An exception your closure throws fails the request, and no notification is sent.
Your closure reports each record it could not delete with `reportBulkProcessingFailure()`, as [Bulk actions](bulk-actions.md#reporting-the-records-the-action-could-not-process) explains.

The default delete needs Doctrine entities.
On a `records()` table, as [Records](../tables/records.md#listing-records-from-outside-doctrine) explains, a row that is no Doctrine entity fails the delete, and the action sends the failure notification.

`authorizeIndividualRecords()` leaves each record the user may not delete out of the delete and counts it in the failure notification, as [Bulk actions](bulk-actions.md#authorizing-each-record) explains.

[Action features](actions.md) explains the names every action has, such as its label, its look and its notifications.

## Reporting a failed delete

`DeleteBulkAction` ends as a failure when the delete throws, for example when the database refuses to delete a row that other records still reference.
Nothing is deleted then.
The action sends a danger notification that reads "Failed to delete 2 records", or "Failed to delete 1 record" for a single one.
The count is every selected record the action was handed.
Under `authorizeIndividualRecords()`, a record the user may not delete counts once, as a denial, as [Bulk actions](bulk-actions.md#authorizing-each-record) explains.
The notification stays until the user closes it, as [Notification](../notifications/notification.md#making-a-notification-persistent) explains.
`failureNotificationTitle()` replaces its title, as [Action features](actions.md#sending-a-failure-notification) explains.
The example lists the authors, and every author has posts that reference it.
Tick two authors, click Delete selected and then Delete, and a failure notification reads "Failed to delete 2 records".
Both authors stay in the table.

<Example name="actions/delete-bulk-action/failure" record="Author" />

The preview binds the table to the blog's authors, and its database enforces the foreign key from a post to its author.

## Deleting without fetching the records

`fetchSelectedRecords(false)` makes `DeleteBulkAction` delete the selected records by their keys in place of loading them, as [Bulk actions](bulk-actions.md#reading-the-selected-records) explains.
The action then sends one DQL `DELETE` statement for each 2,000 selected keys, or for fewer keys when the record's identifier spans several fields.
Several statements run in one transaction.
No entity is loaded, so Doctrine's lifecycle callbacks, its listeners and the ORM's cascade removal do not run.
The database's own `ON DELETE CASCADE` still removes the rows it covers, such as the join rows of a many-to-many association.
A row that another record references, and the database does not cascade, stops the statement.
Nothing is deleted then, and the action sends the failure notification.
The table must take its records from a Doctrine query.
On a `records()` table, the action throws a `LogicException`.
The example deletes the selected posts by their keys.
Tick two posts, click Delete selected and then Delete, and the posts leave the table while a "Deleted" notification appears, as without it.

<Example name="actions/delete-bulk-action/without-fetching" record="Post" />

The preview binds the table to the blog's posts, and the deleted posts stay gone until the page reloads.

A subclass of `DeleteBulkAction` overrides `deleteSelectedRecordsByKey()` to run code around the delete by keys, as [Overriding a component](../customization/components.md#deleting-the-selected-records-by-key) explains.
