---
title: Delete action
description: Let the user delete a record after confirming in a modal.
---

`DeleteAction` is a prebuilt action of the actions package (`sylament/actions`) that deletes a record once the user confirms.
It reads "Delete" in the danger color, with a trash icon in a table and in a dropdown, and none as a page's header action.
Its modal is the confirmation that `requiresConfirmation()` opens, as [Modals](modals.md) explains.
The modal's heading reads "Delete" and the record's title, or the record's label when the table gives its records no title, as [Table](../tables/table.md#labeling-the-records) explains.
The modal asks "Are you sure you would like to do this?" and holds a Cancel and a Confirm button.
Confirming removes the record and sends a "Deleted" [Notification](../notifications/notification.md).

Create one with `DeleteAction::make()`, and list it in a table's `recordActions()`, which binds it to the record of each row, as [Table actions](../tables/actions.md#adding-actions-to-each-row) explains.
Its name is `delete`, unless you pass another to `make()`.
The example gives each post a Delete link.
Click Delete on a post, and the modal reads "Delete post"; click Confirm, and the row leaves the table while a "Deleted" notification appears.

<Example name="actions/delete-action/simple" record="Post" />

The preview binds the table to the blog's posts, and a deleted post stays gone until the page reloads.

Confirming removes the record with the Doctrine entity manager that maps its class, then flushes.
`using()` replaces the removal, as [Action features](actions.md#using-your-own-code-in-place-of-the-default) explains.
On a resource's edit page in a panel, a confirmed delete sends the user to the resource's list, as [Edit record](../panels/edit-record.md#adding-actions-to-the-header) explains.

The default delete needs a Doctrine entity, and confirming the delete of a record whose class no Doctrine manager maps throws a `LogicException`.
A delete the database refuses, such as an author that posts still reference, deletes nothing and sends a "Failed to delete" notification.

[Action features](actions.md) explains the names every action has, such as its label, its look and its notifications.
