---
title: Dissociate bulk action
description: Let the user unlink the records they select from the owner of a one-to-many relationship.
---

`DissociateBulkAction` is a prebuilt action of the actions package (`sylament/actions`) that lets the user unlink the records they select from their owner.
It reads "Dissociate selected" with an x-mark icon in the danger color.
The table shows it in its toolbar once the user ticks a record.
Its modal asks for a confirmation.
The heading reads "Dissociate selected" and the plural of the table's record label in title case, as [Table](../tables/table.md#labeling-the-records) explains.
For a table of posts it reads "Dissociate selected Posts".
The modal's text reads "Are you sure you would like to do this?" under an x-mark icon, with a Cancel button and a Dissociate button.
Dissociating clears the owner of each selected record, sends a "Dissociated" [Notification](../notifications/notification.md) and clears the selection.

Create one with `DissociateBulkAction::make()`, and list it in `toolbarActions()` of a table that lists a relationship's records, as [Records](../tables/records.md#listing-a-relationships-records) and [Table actions](../tables/actions.md#adding-bulk-actions) explain.
It is a bulk action, which [Bulk actions](bulk-actions.md) explains.
[Associate action](associate-action.md) is the action that links records to the owner.
Its name is `dissociate`, unless you pass another to `make()`.
The example lists a Dissociate selected action in the toolbar of an author's posts.
Tick two posts, click Dissociate selected and then Dissociate, and the two posts leave the table while a "Dissociated" notification appears.

<Example name="actions/dissociate-bulk-action/simple" relationship="Author.posts" />

The preview lists the posts of the first author, Ada Lovelace, and a dissociated post stays out of the table until the page reloads.

Dissociating loads the selected records, sets the owner property of each to `null` and flushes once.
The whole selection is dissociated or none of it is, and the records stay in the database with no owner.
The action sets `deselectRecordsAfterCompletion()`, which [Bulk actions](bulk-actions.md#deselecting-the-records-after-the-action) explains.
`using()` replaces the write, as [Action features](actions.md#using-your-own-code-in-place-of-the-default) explains.

`fetchSelectedRecords(false)` makes the action clear the foreign key of the selected records by their keys, as [Bulk actions](bulk-actions.md#reading-the-selected-records) explains.
It sends `UPDATE` statements in place of loading the records, so no entity is loaded and Doctrine's lifecycle callbacks and listeners do not run.
A record the entity manager already holds keeps its old owner until the entity manager refreshes it or is cleared.

The default write needs a table that declares a relationship, and on any other table, confirming throws a `LogicException`.
The relationship must be a one-to-many, and a many-to-many throws a `LogicException` that names `DetachBulkAction`, which [Detach bulk action](detach-bulk-action.md) explains.
The mapping must let a record lose its owner, or confirming throws a `LogicException` before the default write runs.
The mapping forbids it when the one-to-many removes orphans or the owner property is part of the record's identifier.
It forbids it too when the join column is not nullable or the owner property does not accept `null`.

The action ends as a failure when the write or the flush throws, and nothing is dissociated then.
The action sends a danger notification that reads "Failed to dissociate 2 records", or "Failed to dissociate 1 record" for a single one.
The count is every selected record.
A record the user may not dissociate under `authorizeIndividualRecords()` counts once, as a denial, apart from the failed write, as [Bulk actions](bulk-actions.md#authorizing-each-record) explains.
The notification stays until the user closes it, as [Notification](../notifications/notification.md#making-a-notification-persistent) explains.
`failureNotificationTitle()` replaces its title, as [Action features](actions.md#sending-a-failure-notification) explains.

[Action features](actions.md) explains the names every action has, such as its label, its look and its notifications.
