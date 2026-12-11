---
title: Dissociate action
description: Let the user unlink a record from the owner of a one-to-many relationship after confirming in a modal.
---

`DissociateAction` is a prebuilt action of the actions package (`sylament/actions`) that unlinks a record from the owner of a one-to-many relationship once the user confirms.
It reads "Dissociate" with an x-mark icon in the danger color.
Its modal is the confirmation that `requiresConfirmation()` opens, as [Modals](modals.md) explains.
The modal's heading reads "Dissociate" and the record's title, or the record's label when the table gives its records no title, as [Table](../tables/table.md#labeling-the-records) explains.
The modal asks "Are you sure you would like to do this?" under an x-mark icon, and holds a Cancel and a Dissociate button.
Confirming unlinks the record and sends a "Dissociated" [Notification](../notifications/notification.md).

Create one with `DissociateAction::make()`, and list it in the `recordActions()` of a table that lists a relationship's records, as [Records](../tables/records.md#listing-a-relationships-records) explains.
`recordActions()` binds the action to the record of each row, as [Table actions](../tables/actions.md#adding-actions-to-each-row) explains.
Its name is `dissociate`, unless you pass another to `make()`.
The example gives each post of an author a Dissociate link.
Click Dissociate on a post, and the modal reads "Dissociate post".
Click Dissociate in the modal, and the row leaves the table while a "Dissociated" notification appears.

<Example name="actions/dissociate-action/simple" relationship="Author.posts" />

The preview lists the posts of the first author, Ada Lovelace, and a dissociated post stays unlinked from her until the page reloads.

Dissociating sets the record's owner property to `null`.
It then flushes with the Doctrine entity manager that maps the record's class.
The record stays in the database with no owner, and the table no longer lists it.
`using()` replaces the write, as [Action features](actions.md#using-your-own-code-in-place-of-the-default) explains.
`DissociateBulkAction` dissociates the records the user selects, as [Dissociate bulk action](dissociate-bulk-action.md) explains, and [Bulk actions](bulk-actions.md) explains bulk actions.
[Associate action](associate-action.md) links existing records to the owner.

The default write needs a table that declares `relationship()`, and on a table without one, confirming throws a `LogicException`.
The relationship must be a one-to-many association, such as the posts of an author.
[Detach action](detach-action.md) removes a record from a many-to-many association instead.
A resource's relation manager in a panel binds its table to the relationship.
The manager the maker writes for a one-to-many lists `DissociateAction` among its record actions, as [Relation managers](../panels/relation-managers.md#writing-the-association) explains.
The mapping must let a record lose its owner, or confirming throws a `LogicException` that names the fix and writes nothing.
The mapping forbids it when the association declares `orphanRemoval`, or when the owner property is part of the record's identifier.
It forbids it too when the join column is `nullable: false`, or when the setter or property does not accept `null`.

[Action features](actions.md) explains the names every action has, such as its label, its look and its notifications.
