---
title: Create record
description: "Change a resource's create page: its form data, hooks, redirect, notification, buttons, form, record and title."
---

A create page is a class that extends `Sylament\Panels\Resources\Pages\CreateRecord`, which the panels package (`sylament/panels`) provides.
It shows the form of a resource with a Create button and a Cancel button under it.
A submit validates the form, builds the record, writes it, sends a "Created" notification and redirects.

Create one with `make:sylament-resource`, which writes the create page beside the resource, in the resource's `Pages` namespace, and [Resources](resources.md) explains the command's options.
The page is named after the record's class, so `Post` gets `CreatePost`:

```console
php bin/console make:sylament-resource Post --generate --record-title-attribute=title
```

`make:sylament-page` with `--resource` and `--type=create` writes a further create page for an existing resource, which [Pages](pages.md) explains.
The example is the class the command writes for `CreatePost`, whose `$resource` property names the resource.

<Example name="panels/create-record/create-post" no-preview />

The smallest create page sets only `$resource`.

The page draws a `<form>`, so the browser stops a submit while the title or the publication date is empty.

The example registers the page with a list page, because the Cancel button opens the list.
The form asks for a title and a publication date.
The preview shows it under the heading "Create Post", with a Create button and a Cancel button.

<Example name="panels/create-record/bare" page="create" />

The preview frames the create page in a panel that holds this resource alone.
The frame is only as wide as the docs column, so the panel shows its mobile layout.
Its sidebar starts hidden and opens through its toggle.
A frame keeps a write only in the response that made it.
In every frame, the page that Create opens therefore does not show the new post.

A create page is a Live Component, so mark its class with `#[AsLiveComponent]` and no arguments.
The resource registers the page under its `create` key, as [Resources](resources.md#registering-the-resources-pages) explains.
The page takes part in the alert that warns about unsaved changes, as [Pages](pages.md#warning-about-unsaved-changes) explains.

## Mutating the form data before creating

`fillForm()` fills the form when the page mounts.
It runs `beforeFill()`, fills each field with its `default()` as [Field features](../forms/fields.md#setting-a-default-value) explains, and runs `afterFill()`.

An override that fills the form itself replaces all three steps, so the two hooks of [Running code before and after creating](#running-code-before-and-after-creating) never run.

`fill()` with an array applies no `default()` and leaves a field the array lacks empty, as [Rendering a schema in a Live Component](../live-components/schemas.md#filling-the-schema) explains.

The example fills the title only, so the preview shows "Untitled post" in the title field and an empty date.

<Example name="panels/create-record/fill-form" page="create" />

`mutateFormDataBeforeCreate()` receives the validated state of the form, an array keyed by field name, and returns the array that the page maps onto the record.
It runs after `afterValidate()` and before `beforeCreate()`.

A key it adds that no field of the form maps is refused with a `LogicException` that names the key.
Add a field that maps the key for a value the user may choose, or set the value on the record in [Making the new record](#making-the-new-record) or [Handling the record creation](#handling-the-record-creation).

A key that a field maps can be overwritten.
The example publishes a featured post at once: it sets `status` to `published` when `featured` is on, whatever the status field holds.

<Example name="panels/create-record/mutate" no-preview />

## Running code before and after creating

A hook is a method of the page that the page calls at one step of its mount or its create.
The page calls a hook by name and skips a name the page does not declare, so a misspelled hook never runs.
Declare a hook `protected` or `public` and give it no parameters.
The page calls it from its base class, so a `private` hook throws an `Error`.

`getRecord()` returns the new record, with its generated id, once the page has written it, and `null` before.
It is `null` in `beforeCreate()` and the record in `afterCreate()`.
The example logs the title of the new post from `afterCreate()`.

<Example name="panels/create-record/after-create" no-preview />

`halt()` stops the page at the hook that calls it, so no later step runs.
The page then writes nothing after that hook, sends no notification and does not redirect.
The example refuses a featured post that is not published: `afterValidate()` sends a danger notification, as [Notification](../notifications/notification.md) explains, and halts.

<Example name="panels/create-record/halt" no-preview />

> [!WARNING]
> `halt()` in `afterCreate()` comes after the flush and rolls nothing back.
> The post stays stored, the page sends no notification and does not redirect, and a second submit of the form stores a duplicate.
> Halt in `beforeCreate()` or an earlier hook to stop a create before it writes.

| Hook | When it runs |
| --- | --- |
| `beforeFill()` | When the page mounts, before the form is filled |
| `afterFill()` | When the page mounts, after the form is filled |
| `beforeValidate()` | On a submit, before the page validates the form |
| `afterValidate()` | After the form passes validation and before `mutateFormDataBeforeCreate()`; a failing form runs no later hook |
| `beforeCreate()` | After `mutateFormDataBeforeCreate()`, before the page builds and writes the record |
| `afterCreate()` | After the page has written and flushed the record, before the notification and the redirect |

## Redirecting after creating

`getRedirectUrl()` returns the URL that the page redirects to after the create.
It is the `view` page of the new record when the resource registers one and the user may view the record.
Otherwise it is its `edit` page when the user may edit it, and the list of the resource when not.
`getIndexUrl()` returns the URL of the list, as [Resources](resources.md#getting-the-url-of-a-resources-page) explains.
The example sends the user to the list in every case.

<Example name="panels/create-record/redirect" no-preview />

## Authorizing the create

`authorizeAccess()` refuses a user the resource's `create` ability denies.
The page asks it when it loads, before it fills the form, and on every live request.
It asks again when the user creates the record.
An override of it reads only what `mount()` set: the keys of the page's parents and the services the constructor took.
The example also admits a user only while the site settings hold `drafting_open`.
It reads them through a service the page's constructor takes.

<Example name="panels/create-record/authorize" no-preview />

## Changing the notification

`getCreatedNotification()` returns the notification that the page sends after it has written the record.
By default it is a success notification of the notifications package (`sylament/notifications`) titled "Created".
The page sends it before the redirect, so the page that the browser opens shows it, as [Notification](../notifications/notification.md#sending-a-notification-before-a-redirect) explains.
Return `null` from the method to send no notification.

`getCreatedNotificationTitle()` returns the title, and the page sends no notification for an empty title.
The title can be a message made with `t()`, which the page translates, as [Text](../support/text.md#translating-a-text) explains.
The example titles the notification "Post created".

<Example name="panels/create-record/notification-title" no-preview />

A body takes an override of `getCreatedNotification()`.
The example sends a notification with a title and a body, both translated, as [Notification](../notifications/notification.md#writing-the-title-and-the-body) explains.

<Example name="panels/create-record/notification" no-preview />

## Changing the form's buttons

The form row under the form draws the actions that `getFormActions()` returns, which are the Create button and the Cancel button.
`getCreateFormAction()` returns the Create button, which submits the form.
`getCancelFormAction()` returns the gray Cancel button, which opens the list of the resource.
An edit page draws the same row, with Save in place of Create, as [Edit record](edit-record.md#changing-the-forms-buttons) explains.

`getFormActions()` returns the list of actions in the row, and a list of none draws no row.
The example returns only the Create button, so the preview shows no Cancel button.

<Example name="panels/create-record/single-button" page="create" />

An override of `getCreateFormAction()` or `getCancelFormAction()` calls the parent method and returns the action it gives, changed.
The example labels the Cancel button Discard with `label()`, which [Action features](../actions/actions.md#labeling-an-action) explains.
`getCreateFormAction()` is changed the same way.
The preview shows Discard beside Create.

<Example name="panels/create-record/discard-button" page="create" />

`$formActionsAlignment` places the row in the form and takes a case of `Alignment`, `Alignment::Start` by default.
[Actions](../schemas/actions.md#aligning-the-actions) explains the cases.

A page that redeclares the property changes its own row alone.

The example aligns the row to the end, and the preview shows Cancel first and Create at the end.

<Example name="panels/create-record/end-aligned" page="create" />

`hasFullWidthFormActions()` returns `false`, and `true` stretches the row, one equal column for each button, as [Actions](../schemas/actions.md#stretching-the-actions-to-the-full-width) explains.
The row then ignores the alignment.
The example stretches the row, so the preview shows each button taking half of the width.

<Example name="panels/create-record/full-width" page="create" />

The form submits to the live action that `getSubmitFormLiveComponentMethodName()` names, and the Create button is the form's submit button.
On a create page the name is `create`, and `create()` is the live action that runs the create and returns the redirect.

An override that returns another name moves the submit, and the page must declare a `#[LiveAction]` method of that name.
The example submits the form through a `createAndLog()` action of its own, which logs and then calls `create()`.

<Example name="panels/create-record/submit-name" no-preview />

| Method | What it does |
| --- | --- |
| `getFormActionsAlignment()` | Returns the alignment of the row, and an override computes it in code |
| `formActionsAlignment()` | Sets the default alignment of the row; call it once from a `ConfiguresDefaults` service of [Global settings](../support/global-settings.md), on `Page` for every page or on a page that declares the static, because a call on a page that does not declare it throws a `LogicException` |
| `alignFormActionsStart()`, `alignFormActionsCenter()` and `alignFormActionsEnd()` | Set the default alignment to the case of that name, from the same service; call each on `Page` for every page, or declare the static on your page to set its own, because a call on a page that does not declare it throws a `LogicException` |

## Changing the form

`form()` of a create page receives the schema of the page and binds it to the resource's record class under the `create` operation.
It then hands the schema to the `form()` of the resource, as [Resources](resources.md#building-the-form) explains.
An override calls `parent::form($schema)` and returns the schema it gives, changed.
Without that call the form has no state path, no record class and no operation.
`hiddenOn()` on a field of the resource hides it on the create page alone, as [Field features](../forms/fields.md#hiding-a-field) explains.
The example replaces the components of the resource's form with the title and the date, so the preview shows no status field.

<Example name="panels/create-record/compact-form" page="create" />

## Making the new record

`makeRecord()` builds the new record before the page maps the form onto it.
By default it constructs the resource's record class with no arguments.
A class whose constructor requires arguments throws a `LogicException` until an override builds the record.
It receives the state of the form as `$data`, after `mutateFormDataBeforeCreate()`: the validated values of the form's fields, and no key that the browser sent for a field the form does not have.
A record that is no instance of the resource's record class is refused with a `LogicException`.
A post has no default for `publishedAt`, so a create page over `Post` needs a field for it or a `makeRecord()` that sets it.
The example asks only for the title and sets the publication date to the moment of the create.

<Example name="panels/create-record/make-record" no-preview />

## Handling the record creation

`handleRecordCreation()` receives the record that `makeRecord()` built, with the form mapped onto it.
It persists and flushes the record through the entity manager of the resource, and returns it.

A record whose assigned key is still blank after `persist()` is refused with a `LogicException`.

A create nested under a parent record attaches the record to the parent first, as [Nested resources](nested-resources.md#reading-the-parent-record) explains.

A value set before the call to the parent wins over the form, because the form is already mapped.
The example sets the status of every new post to `in_review`, whatever the status field holds.

<Example name="panels/create-record/handle-creation" no-preview />

## Titling the page

`$title` sets the title of the create page, which the heading and the browser's tab show, as [Pages](pages.md#titling-the-page) explains.
Without it, the title is "Create" and the resource's record label in title case, such as "Create Post".
`getTitle()` returns the title, and a page that computes it overrides the method.
The example titles the page "Write a post", and the preview shows that heading.

<Example name="panels/create-record/title" page="create" />
