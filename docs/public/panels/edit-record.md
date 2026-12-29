---
title: Edit record
description: "Change a resource's edit page: its header actions, form data, hooks, redirect, notification, buttons, form, record update, content and title."
---

An edit page is a class that extends `Sylament\Panels\Resources\Pages\EditRecord`, which the panels package (`sylament/panels`) provides.
It shows the form of a resource, filled from one record, saves the form in place and draws the resource's relation managers below it.
The page finds the record that the `{record}` parameter of its route names through the record query of the resource, as [Resources](resources.md#scoping-the-record-query) explains.
A key the query lacks answers 404.
A save writes the record in place, sends a "Saved" notification and keeps the user on the page.
The resource's relation managers draw below the form, as [Relation managers](relation-managers.md#registering-relation-managers-on-a-resource) explains.
A record band can list the page, as [Sub-navigation](sub-navigation.md#adding-sub-navigation-to-a-resources-record-pages) explains.
In its resource's sub-navigation, the edit page's item reads Edit, or its `$navigationLabel`.
Its icon is `$navigationIcon`, else the `resources.pages.edit-record.navigation-item` alias, as [Icons](../styling/icons.md#aliases-of-the-panels-package) explains.
The page takes part in the alert that warns about unsaved changes, as [Pages](pages.md#warning-about-unsaved-changes) explains.

`make:sylament-resource` writes the edit page beside the resource and its list and create pages, and [Resources](resources.md) explains the command's options:

```console
php bin/console make:sylament-resource Post --generate --record-title-attribute=title
```

The command writes `EditPost` to the `Pages` folder of the resource, `src/Sylament/Resources/Posts/Pages/` for the installed panel, in the `App\Sylament\Resources\Posts\Pages` namespace.
`make:sylament-page` with `--resource` and `--type=edit` writes a further edit page for an existing resource, as [Pages](pages.md) explains.
The example is the class the command writes for `EditPost`.
It names its resource in `$resource`.
The resource lists the page in `getPages()` under the key `edit`, at a path with the `{record}` parameter, as [Resources](resources.md#registering-the-resources-pages) explains.
Its `getHeaderActions()` lists the Delete action, and a bare `#[AsLiveComponent]` marks the page as a Live Component.

<Example name="panels/edit-record/edit-post" no-preview />

## Adding actions to the header

`getHeaderActions()` returns the actions in the header of the page, as [Pages](pages.md#adding-actions-to-the-header) explains, and the maker lists a `DeleteAction` in it.
The `DeleteAction` acts on the page's record: its modal asks the user to confirm, and a confirmed delete sends the user to the resource's list.
The modal's heading names the record by its title when the resource sets `$recordTitleAttribute`, which [Resources](resources.md#titling-a-record) explains.
[Delete action](../actions/delete-action.md) explains the action.
The example gives the edit page of a resource with a title attribute the Delete action.
A click on Delete opens a modal headed "Delete Getting started with Symfony", and Confirm sends the user to the list of posts.

<Example name="panels/edit-record/header" page="edit" />

The preview frames the edit page of the first post, in a panel of its own.
The list that Confirm opens reads the fixtures, so the deleted post is still in it.

## Mutating the form data

`mutateFormDataBeforeFill()` and `mutateFormDataBeforeSave()` change the state of the form on its way from the record and back to it.

`mutateFormDataBeforeFill()` receives the state the form reads from the record, an array keyed by field name, and returns the state that fills the form.
It runs once, when the page loads.
The example opens a published post with its status field set to `in_review`.

<Example name="panels/edit-record/fill" page="edit" />

The preview binds the form to the first post, which is published.

`mutateFormDataBeforeSave()` receives the validated state, after `beforeSave()`, and returns the array the page maps onto the record.
A key it adds that no field of the form maps is refused with an exception that names the key.
Add a field that maps the key for a value the user may choose, or set the value on the record in [Handling the record update](#handling-the-record-update).
The example resets `featured` to `false` on every save, and the resource's form has a `featured` field, which maps the key.

<Example name="panels/edit-record/mutate-save" no-preview />

## Running code before and after saving

A hook is a method of the page that the page calls at one step of its load or its save.
The page skips a hook it does not declare.
Declare a hook `protected` or `public`, because a `private` hook fails when the page calls it, and give it no parameters.
`beforeSave()` runs before the page writes the record and `afterSave()` after it.

`getRecord()` returns the entity the page edits, and `$record` holds its route key as a string.

[Create record](create-record.md#running-code-before-and-after-creating) explains `halt()`, which on this page stops the save at the hook that calls it, with no "Saved" notification and no redirect.
The example refuses to save a published post, because its `beforeSave()` sends a warning notification and halts.
A click on Save shows the warning and no "Saved".

<Example name="panels/edit-record/hooks" page="edit" />

The preview binds the form to the first post, which is published.

> [!WARNING]
> `halt()` in `afterSave()` comes after the flush and rolls nothing back.
> Halt in `beforeSave()` to stop a save before it writes.

The page's constructor takes the services a hook needs.
The example logs each saved post in `afterSave()`, with a logger.

<Example name="panels/edit-record/after-save" no-preview />

| Hook | When it runs |
| --- | --- |
| `beforeFill()` | When the page loads, before the form is filled |
| `afterFill()` | When the page loads, after the form is filled |
| `beforeValidate()` | When the user saves, before the form is validated |
| `afterValidate()` | When the user saves, after the form passes validation |
| `beforeSave()` | After `afterValidate()` and before `mutateFormDataBeforeSave()` |
| `afterSave()` | After the record is written, before the notification and the redirect |

## Redirecting after saving

`getRedirectUrl()` returns the URL the page sends the user to after a save.
It returns `null` by default, which keeps the user on the page.
A save that took away the user's own access to the record sends the user to the record's `view` page when they may view it, else to the list.

A page that stays shows the notification on the response that saved.
A redirect shows it on the page the redirect opens, as [Notification](../notifications/notification.md#sending-a-notification-before-a-redirect) explains.

`getResourceUrl()` returns the URL of a page of the page's resource, as [Resources](resources.md#adding-a-page-of-your-own-to-the-resource) explains.
The example sends the user to the list of posts after each save.

<Example name="panels/edit-record/redirect" page="edit" />

The preview keeps a save only in the response that made it, and its session lasts one request.
The list the redirect opens therefore shows the fixtures and no "Saved" notification.

## Authorizing the edit

`authorizeAccess()` refuses a user the resource's `update` ability denies on the record, and `canAccess()` answers the same question, as [Authorization](authorization.md#gating-the-pages-of-a-record) explains.
The page asks `authorizeAccess()` when it loads, before it fills the form and runs `beforeFill()`, on every live request, and again when the user saves.
The sub-navigation and the page's relation managers ask `canAccess()` alone, on an instance that nothing mounts.
A refusal they must honor therefore goes in a `canAccess()` override that calls `parent::canAccess($parameters)` and reads the record from `$parameters`, never from `getRecord()`.
An `authorizeAccess()` override reads only what `mount()` set: the record, the keys of its parents and the services the constructor took.
It never reads the form's state or anything a hook sets.
`authorizeAccess()` throws `AccessDeniedException`, or an `AccessDeniedHttpException`.
The example refuses an archived post in `canAccess()`, and `authorizeAccess()` asks it, so the page, the sub-navigation and the managers agree.

<Example name="panels/edit-record/authorize" no-preview />

## Changing the notification

`getSavedNotification()` returns the `Notification` the page sends after a save, as [Notification](../notifications/notification.md) explains.
By default it is a success notification titled by `getSavedNotificationTitle()`, which reads "Saved".
`getSavedNotification()` returns `null` for a blank title, so return `null` from either method to send none.
The title can be a message made with `t()`, which the page translates, as [Text](../support/text.md#translating-a-text) explains.
The example titles the notification "Post updated".

<Example name="panels/edit-record/notification-title" page="edit" />

The preview keeps the saved post title only until the frame reloads.

`getSavedNotification()` builds the whole notification, with the names that [Notification](../notifications/notification.md#writing-the-title-and-the-body) explains for the title and the body.
The example adds a body under the title.
A click on Save shows "Post updated" with "Readers see the new title at once." beneath it.

<Example name="panels/edit-record/notification" page="edit" />

The preview keeps the saved post title only until the frame reloads.

## Changing the form's buttons

`getFormActions()` returns the actions of the row under the form's fields, and the edit page returns `getSaveFormAction()` and `getCancelFormAction()`.
The save action reads "Save" and submits the form to `save()`.
The cancel action reads "Cancel" and is a gray button that opens the resource's list.

[Create record](create-record.md#changing-the-forms-buttons) explains the names the create and edit pages share, such as the alignment of the row and its full width.

Override `getSaveFormAction()` or `getCancelFormAction()` to change one button.
[Action features](../actions/actions.md#labeling-an-action) explains `label()`.
The example relabels the buttons, so the row reads Save post and Back to the posts.

<Example name="panels/edit-record/labeled-buttons" page="edit" />

The preview keeps a save until the frame reloads.

Override `getFormActions()` to change the row.
The example returns the save action alone, so the row holds a Save button and no Cancel button.

<Example name="panels/edit-record/save-only" page="edit" />

| Method | What it does |
| --- | --- |
| `save()` | Validates the form, runs the hooks and writes the record, as [Running code before and after saving](#running-code-before-and-after-saving) explains |

## Changing the form

`form()` receives the schema of the page and returns it configured, as the `form()` of a resource does, which [Resources](resources.md#building-the-form) explains.
The page binds the schema to the state path `data`, the page's record and the `edit` operation.
It then hands the schema to the resource's `form()`.
Call `parent::form()` in an override, so that the binding stays, and change what you need on the result.
The example replaces the components with the title and the status, on the edit page of a resource whose form also holds the views.

<Example name="panels/edit-record/form" page="edit" />

The preview binds the form to the first post.

## Handling the record update

`handleRecordUpdate()` writes the record: it receives the record the page has mapped the form's state onto, and its default persists and flushes the record.
Set a value on the record, such as one the form does not map, then call `parent::handleRecordUpdate()`, because only the parent writes.
A save that a constraint on the record refuses leaves the entity changed in memory, so flush nothing else in that request.
The example sends a published post back to review: it overrides the status the form mapped onto the record and lets the parent write it.

<Example name="panels/edit-record/update" no-preview />

## Adding content below the form

`content()` returns the schema the page draws below the form, outside its `<form>` element.
By default the schema holds one component, which draws the resource's relation managers.
An override of `content()` keeps the managers only while it lists `getRelationManagersContentComponent()`.
The example adds a Publication section with the post's publication date above the managers.

<Example name="panels/edit-record/content" page="edit" />

The preview binds the page to the first post, and the resource registers no relation manager.

## Titling the page

`getTitle()` returns the title of the page, which its heading shows.
By default it reads "Edit" and the title of the record, such as "Edit Getting started with Symfony".
`$title` replaces it with a constant, as [Pages](pages.md#titling-the-page) explains.
`getRecordTitle()` returns the title of the record the page edits, and the resource's record label in title case when the resource sets no title attribute.
`getTitle()` also titles the browser tab before the page loads its record, so read the record there through `getRecordTitle()`.
The example overrides `getTitle()` and names the record with `getRecordTitle()`, so the heading reads "Revising" and the record's title.

<Example name="panels/edit-record/title" page="edit" />

The preview binds the page to the first post, so its heading reads "Revising Getting started with Symfony".
