---
title: Actions
description: Buttons that run your code on your server, with a confirmation or a form in a modal.
---

The actions package (`sylament/actions`) lets you add buttons that run your code on your server, with a confirmation or a form in a modal first.
Its prebuilt actions create, edit, view, delete and copy a Doctrine entity, and add records to a relationship or remove them from it.
A bulk action runs on the rows the user selects in a table, and an action group gathers actions behind one button.

An action lives in a Live Component, which hosts its modal and runs its code when the user clicks.
A table holds actions on its rows, in its header and in its toolbar, as [Table actions](../tables/actions.md) explains.
A schema, a field and a notification hold actions too.
A resource's pages hold its create, edit and delete actions, as [Resources](../panels/resources.md) explains.
[Rendering actions in a Live Component](../live-components/actions.md) shows a Live Component of your own that holds one.

The example lists the blog's posts as an application builds it.
New post creates a post, Preview opens the post in a new tab, and Edit changes its title.
Delete removes a post once the user confirms.
Ticking posts shows a Bulk actions button, whose Delete selected removes them once the user confirms.

<Example name="actions/index/posts" record="Post" />

The preview binds the table to the blog's posts, as a resource does, and keeps every change until the page reloads.
Preview leads to a page of `example.com`.

## Pages of the actions package

- [Modals](modals.md): the confirmation, the heading, the form, the steps and the footer of an action's modal.
- [Bulk actions](bulk-actions.md): actions that run on the records the user selects.
- [Action features](actions.md): what every action has, and the hooks the prebuilt actions share.
- [Edit action](edit-action.md): a record changed in a modal that holds a form.
- [Delete action](delete-action.md): a record deleted once the user confirms.
- [Delete bulk action](delete-bulk-action.md): the selected records deleted once the user confirms.
- [Create action](create-action.md): a record created in a modal that holds a form.
- [View action](view-action.md): a record shown in a modal the user cannot change.
- [Replicate action](replicate-action.md): a copy of a record saved as a new one.
- [Attach action](attach-action.md): existing records added to a many-to-many relationship.
- [Detach action](detach-action.md): a record removed from a many-to-many relationship.
- [Detach bulk action](detach-bulk-action.md): the selected records removed from a many-to-many relationship.
- [Associate action](associate-action.md): existing records linked to the owner of a one-to-many relationship.
- [Dissociate action](dissociate-action.md): a record unlinked from the owner of a one-to-many relationship.
- [Dissociate bulk action](dissociate-bulk-action.md): the selected records unlinked from the owner of a one-to-many relationship.
- [Action group](action-group.md): actions gathered behind one button that opens a dropdown.
- [Testing](testing.md): PHPUnit tests that create a Live Component, call its actions and assert their notifications and redirects.
