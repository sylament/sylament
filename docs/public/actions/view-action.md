---
title: View action
description: Show a record in a modal whose form the user can read but not change.
---

`ViewAction` is a prebuilt action of the actions package (`sylament/actions`) that shows a record in a modal the user can read but not change.
It reads "View" in gray, with an eye icon in a table and in a dropdown, and none as a page's header action.
Its modal's heading reads "View" and the record's title, or the record's label when the table gives its records no title, as [Table](../tables/table.md#labeling-the-records) explains.
The modal holds a form filled from the record, with every field disabled, and a "Close" button.
It has no submit button and sends no notification.

Create one with `ViewAction::make()`, and list it in a table's `recordActions()`, which binds it to the record of each row, as [Table actions](../tables/actions.md#adding-actions-to-each-row) explains.
Give it the form's fields with `schema()`, as [Modals](modals.md#adding-a-form-to-the-modal) explains.
Its name is `view`, unless you pass another to `make()`.
The example gives each post a View link whose modal shows a field for the title and one for the status.
Click View on a post, and the modal "View post" shows the post's values in fields you cannot change, while Close closes it.

<Example name="actions/view-action/simple" record="Post" />

The preview binds the table to the blog's posts.

Opening the modal fills each field with the value of the property it names on the record.
The action calls `disabledSchema()`, which disables every field, as [Modals](modals.md#disabling-the-forms-fields) explains.
`mutateRecordDataUsing()` changes the values the form is filled with, as [Action features](actions.md#mutating-the-record-data-before-the-form-is-filled) explains.

Filling the form needs the record the action is bound to.
With a form and no bound record, the action throws a `LogicException` when its modal opens.
Without `schema()`, the modal holds only its heading and the Close button, unless the page that shows the action gives it a form.
A resource's list and edit pages in a panel give it a form built from the resource's form, as [Resources](../panels/resources.md#building-the-view-modals-infolist) explains.
On a resource that registers a view page, the action on its other pages links there in place of the modal, as [Resources](../panels/resources.md#registering-the-resources-pages) explains.

[Action features](actions.md) explains the names every action has, such as its label, its look and its notifications.
