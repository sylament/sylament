---
title: Replicate action
description: Let the user copy a record in a modal and save the copy as a new record.
---

`ReplicateAction` is a prebuilt action of the actions package (`sylament/actions`) that saves a copy of a record as a new record.
It reads "Replicate" in the primary color, with an icon of two stacked squares in a table and in a dropdown, and none as a page's header action.
Its modal's heading reads "Replicate" and the record's title, or the record's label when the table gives its records no title, as [Table](../tables/table.md#labeling-the-records) explains.
Besides its heading, the modal holds only a "Replicate" button and a "Cancel" button.
Replicating saves the copy and sends a "Replicated" [Notification](../notifications/notification.md).

Create one with `ReplicateAction::make()`, and list it in a table's `recordActions()`, which binds it to the record of each row, as [Table actions](../tables/actions.md#adding-actions-to-each-row) explains.
Its name is `replicate`, unless you pass another to `make()`.
The example gives each post a Replicate link.
Click Replicate on a post and then Replicate in the modal, and a "Replicated" notification appears.
The copy joins the table as the thirteenth post, on its second page.

<Example name="actions/replicate-action/simple" record="Post" />

The preview binds the table to the blog's posts, and a copy stays until the page reloads.

The copy holds each mapped field of the record, save its key, its version, a generated column and a column no insert writes.
A key the database generates is a new one for the copy.
A many-to-one association such as the author keeps its record, and a collection such as the tags starts empty.
A one-to-one association the record owns is not copied, since its join column is unique, and `beforeReplicaSaved()` gives the copy its own.

`mutateRecordDataUsing()` changes the values the form is filled with, as [Action features](actions.md#mutating-the-record-data-before-the-form-is-filled) explains.

Replicating builds the copy, writes the values the form submits onto it, calls `beforeReplicaSaved()`, and persists and flushes the copy with Doctrine.
`mutateDataUsing()` changes the submitted values before they are written, as [Modals](modals.md#mutating-the-form-data) explains.
A value it adds for a property no field names throws a `LogicException`.
`using()` replaces the copy and the write, as [Action features](actions.md#using-your-own-code-in-place-of-the-default) explains.

The default copy needs a Doctrine entity.
On a row of a `records()` table, as [Records](../tables/records.md#listing-records-from-outside-doctrine) explains, replicating throws a `LogicException`.
A record whose key the application assigns needs the key in `schema()` or in `beforeReplicaSaved()`, or the action throws a `LogicException` that says so.
A key field in `schema()` is filled with the original's key, and the modal answers "This value is already used." until the user changes it.
A copy that repeats a value a unique index covers fails the request and writes nothing.

[Action features](actions.md) explains the names every action has, such as its label, its look and its notifications.

## Editing the copy in the modal's form

`schema()` puts a form in the Replicate modal, as [Modals](modals.md#adding-a-form-to-the-modal) explains.
The form is filled with the values of the record being copied.
The values the user submits are written onto the copy, and the original keeps its own.
A property no field names is copied as it is.

The form's operation is the action's name, which is `replicate` unless you pass another to `make()`.
A component that `hiddenOn()` or `visibleOn()` ties to `Operation::Create` or `Operation::Edit` does not match it.
[Component features](../schemas/components.md#hiding-a-component) explains both.

The example gives the modal a Title field.
Click Replicate on a post, change the title in the modal and click Replicate, and the copy on the second page holds the new title.

<Example name="actions/replicate-action/schema" record="Post" />

The preview binds the table to the blog's posts.

## Excluding attributes from the copy

`excludeAttributes()` takes the names of the properties the copy leaves uncopied, as the entity names them and not as its table names the columns.
An excluded property keeps the value the entity declares for it, and a form made by `schema()` leaves its field empty.
A property with no declared value stays unset, and a required column it leaves empty fails the request.
The example excludes `status` and `views`, whose declared values are `draft` and 0.
Click Replicate on a post and then Replicate in the modal, and the copy on the second page reads draft with 0 views.
The original keeps its status and its views.

<Example name="actions/replicate-action/exclude-attributes" record="Post" />

The preview binds the table to the blog's posts.

## Changing the replica before it is saved

`beforeReplicaSaved()` takes a closure that changes the copy before Doctrine saves it.
It runs after the form's values are written onto the copy, and the closure's return value is ignored.
The closure receives the copy as `$replica`, which holds no key yet when the database generates it.
The example appends " (copy)" to the title of the copy.
Click Replicate on a post and then Replicate in the modal, and the title of the copy on the second page ends in "(copy)".

<Example name="actions/replicate-action/before-replica-saved" record="Post" />

<UtilityInjection set="action" extras="ReplicateAction::beforeReplicaSaved" />

The preview binds the table to the blog's posts.
