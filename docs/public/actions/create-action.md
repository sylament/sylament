---
title: Create action
description: Let the user create a record in a modal that holds a form.
---

`CreateAction` is a prebuilt action of the actions package (`sylament/actions`) that lets the user create a record in a modal.
It reads "New" and the record's label, such as "New post", as [Table](../tables/table.md#labeling-the-records) explains, in the primary color with no icon.
Its modal's heading reads "Create" and the record's label in title case, such as "Create Post".
The modal holds a form, a "Create" button, a "Create & create another" button and a "Cancel" button.
Creating adds the record and sends a "Created" [Notification](../notifications/notification.md).

Create one with `CreateAction::make()`, and list it in a table's `headerActions()`, as [Table actions](../tables/actions.md#adding-actions-to-the-header) explains.
Give it the form's fields with `schema()`, as [Modals](modals.md#adding-a-form-to-the-modal) explains.
The action creates a record of the table's class, and [Action features](actions.md#binding-an-action-to-a-record) explains how another host names the class.
Its name is `create`, unless you pass another to `make()`.
The example adds a New post button whose modal asks for the title and the publication date, and the user must fill both.
Click New post, fill both fields and click Create, and the modal closes while a "Created" notification appears.

<Example name="actions/create-action/simple" record="Post" />

The preview binds the table to the blog's posts.
The new post is the thirteenth, so it lists on page 2, and it stays until the page reloads.

Creating builds a new record by calling the class's constructor with no argument.
It writes the value of each field the form submits onto the property that the field names.
The action then persists and flushes the record with Doctrine.
The constraints of the record's class run too, as [Rendering a schema in a Live Component](../live-components/schemas.md#binding-the-schema-to-a-record) explains.
`mutateDataUsing()` changes the submitted values before they are written, as [Modals](modals.md#mutating-the-form-data) explains.
A value it adds for a property no field names throws a `LogicException`.
`using()` replaces the write, as [Action features](actions.md#using-your-own-code-in-place-of-the-default) explains.

The default write needs a Doctrine entity class.
A class whose constructor requires an argument throws a `LogicException` that names `using()`.
Without `schema()`, the action cannot create the record, unless the page that shows the action gives it a form.
A resource's list and edit pages in a panel give it the resource's form, as [Resources](../panels/resources.md#building-the-form) explains.
On a resource that has a create page, the action links to the create page in place of the modal, as [Resources](../panels/resources.md#registering-the-resources-pages) explains.

[Action features](actions.md) explains the names every action has, such as its label, its look and its notifications.

## Creating another record from the modal

The "Create & create another" button of `CreateAction` creates the record and sends the "Created" notification.
It keeps the modal open and resets the form to its fields' defaults, so the user can add the next record.
`createAnother(false)` removes the button.
The example removes it, so the modal holds only Create and Cancel.

<Example name="actions/create-action/without-create-another" record="Post" />

The preview binds the table to the blog's posts, and a created post stays until the page reloads.

`preserveFormDataWhenCreatingAnother()` takes the top-level names of the fields whose values stay in the form after the button resets it; a dotted name throws.
The example keeps the publication date.
Fill both fields, click Create & create another, and the title is empty while the date stays.

<Example name="actions/create-action/preserve-form-data" record="Post" />

The preview binds the table to the blog's posts, and a created post stays until the page reloads.

`createAnotherAction()` takes a closure that receives the button's own action as `$action` and returns the action to use.
The example gives the button the label "Save and add another".

<Example name="actions/create-action/create-another-action" record="Post" />

<UtilityInjection set="action" extras="CreateAction::createAnotherAction" />

The preview binds the table to the blog's posts, and a created post stays until the page reloads.

## Creating the record in a relationship

`relationship()` takes a closure that returns the `Relationship` the new record joins.
The action adds the record to the owner's association, and one flush writes both.
A field of the form that maps the same association loses to the relationship.
A table that lists a relationship's records gives the action its relationship, as [Records](../tables/records.md#listing-a-relationships-records) explains, so a `CreateAction` in that table's header needs no `relationship()`.
The example is a Live Component, as [Rendering actions in a Live Component](../live-components/actions.md#declaring-the-components-actions) explains.
It creates each new post under the author whose id the component holds, through the author's `posts` association.
The example has no preview, since its closure reads the owner through the entity manager that the component takes in its constructor.

<Example name="actions/create-action/relationship" no-preview />

<UtilityInjection set="action" />
