---
title: Edit action
description: Let the user change a record in a modal that holds a form filled from the record.
---

`EditAction` is a prebuilt action of the actions package (`sylament/actions`) that lets the user change a record in a modal.
It reads "Edit" in the primary color, with a pencil icon in a table and in a dropdown, and none as a page's header action.
Its modal's heading reads "Edit" and the record's title, or the record's label when the table gives its records no title, as [Table](../tables/table.md#labeling-the-records) explains.
The modal holds a form filled from the record and a "Save changes" button, and saving updates the record and sends a "Saved" [Notification](../notifications/notification.md).

Create one with `EditAction::make()`, and list it in a table's `recordActions()`, which binds it to the record of each row, as [Table actions](../tables/actions.md#adding-actions-to-each-row) explains.
Give it the form's fields with `schema()`, as [Modals](modals.md#adding-a-form-to-the-modal) explains.
Its name is `edit`, unless you pass another to `make()`.
The example gives each post an Edit link whose modal holds a field for the title.
Click Edit on a post, change the title and click Save changes, and the row shows the new title while a "Saved" notification appears.

<Example name="actions/edit-action/simple" record="Post" />

The preview binds the table to the blog's posts, and a saved title stays until the page reloads.

`mutateRecordDataUsing()` changes the values the form is filled with, as [Action features](actions.md#mutating-the-record-data-before-the-form-is-filled) explains.

Saving writes the value of each field the form submits onto the property of the record that the field names.
The action then persists and flushes the record with Doctrine.
A property no field names keeps its value.
A field that holds the record's identifier refuses a changed value with "This value cannot be changed." and writes nothing.
The constraints of the record's class run too, as [Rendering a schema in a Live Component](../live-components/schemas.md#binding-the-schema-to-a-record) explains.
`mutateDataUsing()` changes the submitted values before they are written, as [Modals](modals.md#mutating-the-form-data) explains.
A value it adds for a property no field names throws a `LogicException`.
`using()` replaces the write, as [Action features](actions.md#using-your-own-code-in-place-of-the-default) explains.

The default write needs a Doctrine entity.
On a row of a `records()` table, as [Records](../tables/records.md#listing-records-from-outside-doctrine) explains, the action fills its form, and saving the form throws a `LogicException`.
Without `schema()`, saving throws a `LogicException` too, unless the page that shows the action gives it a form or `using()` replaces the write.
A resource's list page in a panel gives it the resource's form, as [Resources](../panels/resources.md#building-the-form) explains.
The resource's edit page gives it the page's own form, so what the user types in the modal fills the form on the page.
The modal's submit then writes nothing, though it shows the "Saved" notification, and the page's Save button saves the record.
On a resource with an edit page, the action on its other pages links there in place of the modal, as [Resources](../panels/resources.md#registering-the-resources-pages) explains.

[Action features](actions.md) explains the names every action has, such as its label, its look and its notifications.
