---
title: Detach action
description: Let the user remove a record from a many-to-many relationship after confirming in a modal.
---

`DetachAction` is a prebuilt action of the actions package (`sylament/actions`) that removes a record from a many-to-many relationship once the user confirms.
It reads "Detach" with an x-mark icon in the danger color.
Its modal is the confirmation that `requiresConfirmation()` opens, as [Modals](modals.md) explains.
The modal's heading reads "Detach" and the record's title, or the record's label when the table gives its records no title, as [Table](../tables/table.md#labeling-the-records) explains.
The modal asks "Are you sure you would like to do this?" and holds a Cancel and a Detach button.
Its icon is an x-mark in the danger color, in place of the confirmation's warning icon.
Confirming removes the record from the relationship and sends a "Detached" [Notification](../notifications/notification.md).
The record itself stays.

Create one with `DetachAction::make()`, and list it in the `recordActions()` of a table that lists a relationship's records, as [Records](../tables/records.md#listing-a-relationships-records) explains.
`recordActions()` binds the action to the record of each row, as [Table actions](../tables/actions.md#adding-actions-to-each-row) explains.
Its name is `detach`, unless you pass another to `make()`.
The example gives each tag of a post a Detach link.
Click Detach on a tag, and the modal reads "Detach tag".
Click Detach in the modal, and the row leaves the table while a "Detached" notification appears.

<Example name="actions/detach-action/simple" relationship="Post.tags" />

The preview lists the tags of the first post, php and symfony, and a detached tag stays off the list until the page reloads.

Confirming removes the record from the association that the table lists, then flushes with Doctrine's entity manager.
The removal goes through the remover of the entity that owns the association, such as `Post::removeTag()`.
The entity needs an adder and a remover for the association, such as `addTag()` and `removeTag()`, as [Select](../forms/select.md#taking-the-options-from-a-relationship) explains.
`using()` replaces the removal, as [Action features](actions.md#using-your-own-code-in-place-of-the-default) explains.

The default removal needs a table that declares a relationship, and on any other table the action throws a `LogicException` when the user confirms.
The relationship must be a many-to-many association, such as the tags of a post.
[Dissociate action](dissociate-action.md) removes a record from a one-to-many association instead.
[Attach action](attach-action.md) adds records to the relationship.
[Detach bulk action](detach-bulk-action.md) detaches the rows the user selects at once, and is a bulk action, which [Bulk actions](bulk-actions.md) explains.

[Action features](actions.md) explains the names every action has, such as its label, its look and its notifications.
