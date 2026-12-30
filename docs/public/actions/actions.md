---
title: Action features
description: Run your code from a button, and set the label, look, notifications and redirects every action has.
---

An action of the actions package (`sylament/actions`) is a button, a link, an icon button or a badge.
When the user clicks it, it runs your code on your server.
Every action extends `Action`, which gives all of them the names under Common features.
The prebuilt actions add the names of their own on their pages.

An action goes in a Live Component of your own, as [Rendering actions in a Live Component](../live-components/actions.md) explains.
It also goes in a table, as [Table actions](../tables/actions.md) explains, and in a schema, as [Actions](../schemas/actions.md) explains.
A field's hint and affixes, a [Notification](../notifications/notification.md) and a modal's footer hold actions too.
[Modals](modals.md) explains the modal an action opens.
[Bulk actions](bulk-actions.md) explains the action that runs on the records the user selects.
[Action group](action-group.md) explains the dropdown that holds several actions.

## Common features

Every Sylament action has the features of this group.

### Running code when the action is clicked

`Action::make()` takes the action's name, which a plain `Action` requires and which must be unique among the actions of its host.
`action()` takes the closure that runs on your server when the user clicks the action.
The closure can take the names [Utility injection](../support/utility-injection.md#what-each-context-passes) lists for an action.
The closure runs after the modal's form validates and after `before()`.
It runs before `after()` and the success notification, as [Running code before and after the action](#running-code-before-and-after-the-action) explains.
A string in place of the closure names a `#[LiveAction]` method of the Live Component that holds the action.
The click then calls that method in place of mounting the action.
The button reads "Publish", the action's name in words, as [Labeling an action](#labeling-an-action) explains.
The example sends a notification with a title and a body when the user clicks Publish.

<Example name="actions/actions/action" />

<UtilityInjection set="action" extras="Action::action" />

The preview shows the notification in a host at the end of the page.
The closure only sends it, where an application starts the publishing.

### Labeling an action

`label()` sets the text of the action's trigger.
Without it, the label is the action's name in words, so `publishPost` reads "Publish post" and `send_invoice` reads "Send invoice".
The example names the action `publishPost` and labels it "Publish now".

<Example name="actions/actions/label" />

`hiddenLabel()` hides the label of a button, a link and a badge, and leaves it to screen readers as the trigger's accessible name.
The example draws a trash icon with no visible text, and its label "Delete post" names the button for screen readers.

<Example name="actions/actions/hidden-label" />

| Method | What it does |
| --- | --- |
| `translateLabel()` | Translates the label, or the label made from the name, as a key of the translator's `messages` domain, as [Text](../support/text.md#translating-a-text) explains for texts |

### Drawing the action as a button or a link

`button()`, `link()`, `iconButton()` and `badge()` set how the action's trigger looks.
A bare action draws a medium button.
A host changes that default.
A table draws the actions of a row as small links, and a field's hint and a notification do the same.
A field's prefix and suffix draw small icon buttons, and an action group draws its actions as rows of its dropdown.
A look you set wins over the host's.
An action with no color draws in `primary`, and in gray as a row of a group's dropdown.
`color()` colors the action, as [Colors](../styling/colors.md#coloring-a-component) explains.
`icon()` gives it an icon, as [Icons](../styling/icons.md#naming-an-icon) explains, and `iconPosition()` puts the icon before or after the label, as [Icons](../styling/icons.md#positioning-an-icon) explains.
The example draws the Publish action of each row as a small button, where a table draws a small link.

<Example name="actions/actions/button" record="Post" />

The preview binds the table to the blog's posts.

An icon button draws only its icon, so it needs one.
The example draws a Preview link, an icon button with a trash icon and an In review badge in a row of an `Actions` component.

<Example name="actions/actions/looks" />

| Method | What it does |
| --- | --- |
| `extraAttributes()` | Adds HTML attributes to the trigger's element, and replaces those set before unless you pass `merge: true` |

### Drawing an icon only in a table

`tableIcon()` gives the action an icon that it draws only when it belongs to a table.
That covers a row's action and the table's header, toolbar and empty state.
A row of a group's dropdown draws the action's `groupedIcon()` instead, as [Action group](action-group.md#changing-an-actions-icon-in-the-dropdown) explains.
A page's header and a schema draw no icon for it, which is how the prebuilt View, Edit, Delete and Replicate actions are drawn.
`icon()` wins over it, wherever the action goes.
The example gives the Publish action of each row a paper airplane.

<Example name="actions/actions/table-icon" record="Post" />

The preview binds the table to the blog's posts.

### Outlining the button

`outlined()` draws the button with a ring and its label in the action's color, and no fill, as [Button](../support/button.md#outlining-the-button) explains.
Only the button look draws it.
The example draws an outlined Preview button.

<Example name="actions/actions/outlined" />

### Sizing an action

`size()` takes a case of `Sylament\Support\Enums\Size`: `ExtraSmall`, `Small`, `Medium`, `Large` or `ExtraLarge`, or the values `'xs'` to `'xl'`.
Without it, an action draws medium, and a host that sets a smaller default, such as a table row, gives way to `size()`.
`iconSize()` sizes the action's icon, as [Icons](../styling/icons.md#sizing-an-icon) explains.
The example draws a large Publish button.

<Example name="actions/actions/size" />

### Adding a tooltip

`tooltip()` sets the text the browser shows when the user rests the pointer on the action.
An icon button shows its label there, and `tooltip()` replaces the label.
The example explains what Publish does when the user rests the pointer on it.

<Example name="actions/actions/tooltip" />

### Hiding an action

`hidden()` hides the action while its condition holds, and `visible()` shows it only while its condition holds.
A true `hidden()` wins over `visible()`.
A hidden action also counts as disabled, so the host refuses to mount or call it.
An action the user is not authorized to use is hidden too, as [Authorizing an action](#authorizing-an-action) explains.
A table leaves a hidden action out of the row whose record hides it.
The example shows Publish on draft posts only, which are two posts of the first page.

<Example name="actions/actions/visible" record="Post" />

<UtilityInjection set="action" />

The preview binds the table to the blog's posts.

### Disabling an action

`disabled()` draws the trigger disabled while its condition holds.
The host refuses to mount or call a disabled action, so a crafted request cannot run it.
A disabled action with a `url()` renders its link without the URL, so neither a click nor the keyboard follows it.
The example draws a disabled Publish button.

<Example name="actions/actions/disabled" />

### Authorizing an action

`authorize()` asks the voters of Symfony's [Security](https://symfony.com/doc/current/security.html) whether the signed-in user may use the action, through `isGranted()`.
Pass an ability as a string, as an enum or as a list of them.
A backed enum asks its value, any other enum its case name, and a list needs every ability granted.
The voters decide on the action's record, or on its record class as a string when it has none.
A voter's `supports()` then tests the subject with `is_a($subject, Post::class, true)`, and `voteOnAttribute()` receives a post or the class name.
A voter that narrows `supportsType()` to `Post` abstains on the class name, and when every voter abstains, Symfony's default strategy denies.
A denied action is hidden, as `hidden()` hides it.
The host refuses it on every live request, including a mounted action a user replays after you revoke their access.
The example grants Publish to users with `ROLE_EDITOR` and denies it to everyone else, so the voter of the example decides whether the action shows.

<Example name="actions/actions/authorize" no-preview />

`authorize()` also takes `true`, `false`, an `AccessDecision`, or a closure that answers a bool, an `AccessDecision` or `null`, which denies.
`authorize(null)` removes the action's own check.
The action then follows the answer its Live Component gives for its actions, and is allowed when the component gives none.
Any other answer, such as the int a voter returns, throws a `LogicException` when the action first evaluates it.
A string, an enum or an object ability needs `symfony/security-bundle`, and the action throws a `LogicException` that names it without the bundle.
The example shows Publish on the draft posts only, which are two posts of the first page.

<Example name="actions/actions/authorize-closure" record="Post" />

<UtilityInjection set="action" />

The preview binds the table to the posts, and its kernel has no SecurityBundle, so it can answer only through a closure.

> [!WARNING]
> An action with no `authorize()`, `hidden()` or `visible()` call runs for every user who reaches its page.
> A Live Component can answer for its actions in one place, as [Rendering actions in a Live Component](../live-components/actions.md#authorizing-the-components-actions) explains.

| Method | What it does |
| --- | --- |
| `authorizeAny()` | Takes an ability or a list of them and grants when any one of them is granted, where `authorize()` with a list needs all |
| `authorize()` with a second argument | Replaces the subject the voters decide on, the record or its class, with the object, class name or array you pass; an array reaches a voter as one array |
| `authorize()` with an object | Hands an object that is no closure or decision, such as an `Expression`, to the voters as the attribute, once `symfony/expression-language` is installed |

### Showing the authorization message

`authorizationMessage()` sets the text a user reads when the action is denied.
A voter's denial carries no message for a user, because its reasons are text for developers, so a denied action with no message is hidden.
`authorizationTooltip()` keeps the denied action on the page, draws it disabled, and shows the message as its tooltip in place of the action's own.
It takes `true`, `false` or a closure that answers whether to draw it.
The example draws a denied Publish button that explains itself.

<Example name="actions/actions/authorization-tooltip" />

`authorizationNotification()` keeps the denied action enabled, and a click sends a persistent notification with the message as its title in place of running the action.
It takes `true`, `false` or a closure that answers whether to send it.
The notification needs the notifications package (`sylament/notifications`), as [Sending a success notification](#sending-a-success-notification) explains.
`unauthorizedNotificationTitle()` replaces the title.
The example sends "You cannot publish this post" on a click.

<Example name="actions/actions/authorization-notification" />

<UtilityInjection set="action" extras="Action::unauthorizedNotificationTitle" />

A closure can return a `DenyResponse`, which carries a message of its own, so the closure alone explains the denial.
`DenyResponse::make()` takes a key and the message, and the action's `authorizationMessage()` replaces it.
The key groups the denials of a bulk action's records, as [Bulk actions](bulk-actions.md#authorizing-each-record) explains.
The example shows a message that asks for an editor.

<Example name="actions/actions/authorization-deny-response" />

| Method | What it does |
| --- | --- |
| `unauthorizedNotification()` | Takes a closure that returns the notification to send; `unauthorizedNotification(null)` sends none |

<UtilityInjection set="action" extras="Action::unauthorizedNotification" />

### Rate limiting an action

`rateLimit()` takes the number of calls the action accepts in a minute.
Past it, the action does not run and the call changes nothing.
It sends a danger notification that names the wait, and a modal stays open for a later try.
A call counts when the action runs, after its availability check and before its form is validated.
Opening the modal and filling its form are not counted.
`null` and `0` mean no limit.
The example accepts five publishes a minute.

<Example name="actions/actions/rate-limit" no-preview />

An action is limited per row only in a table's record action or column action, by the row it is opened on.
In every other place it is limited by its name.
An action that a record or column action's modal declares is limited per row, by the row it is opened on.
So is a footer action or a registered modal action.
A field's action in that modal, and an action in any other action's modal, is limited by its name.
Two actions of one Live Component with the same name share one count, even in different modals.
The actions that a record or column action's modal declares keep one count per row.
It is limited per signed-in user, and per client address when nobody is signed in.
Behind a proxy, your `framework.trusted_proxies` setting decides which address that is.
Arguments and context a browser adds to a request never open a new count.

`rateLimit()` needs `symfony/rate-limiter`:

```console
composer require symfony/rate-limiter symfony/lock
```

Without the package, or with `framework.rate_limiter: false`, the first call of an action with a limit throws a `LogicException` that names both.
The count lives in the `cache.rate_limiter` pool, which is a filesystem pool by default, so each server counts on its own.
On several servers, point `framework.rate_limiter.builder.cache_pool` at a store they all share.
With `symfony/lock` and a lock factory whose store every server reaches, calls that arrive together cannot pass the limit.
Without a lock factory, they can.
The wait, in the notification and in a closure's `$seconds` and `$minutes`, can read 61 seconds or 2 minutes, because Symfony rounds it up.

| Method | What it does |
| --- | --- |
| `rateLimitedNotificationTitle()` | Replaces the title "Too many attempts" of the notification |
| `rateLimitedNotification()` | Takes a closure that returns the notification to send; `rateLimitedNotification(null)` sends none |

<UtilityInjection set="action" extras="Action::rateLimitedNotificationTitle" />

<UtilityInjection set="action" extras="Action::rateLimitedNotification" />

### Sending a success notification

`successNotificationTitle()` sets the title of the notification the action sends after a successful run.
The run succeeds unless the closure calls `failure()` or a bulk action reports records it could not process.
So the notification follows a click on any action, with an `action()` closure or without one.
It is not sent when the closure halts or cancels the run, as [Halting or canceling the action](#halting-or-canceling-the-action) explains, or throws.
An action that never mounts, such as one with a `url()`, sends none.
Every prebuilt action but `ViewAction` sets a title of its own, such as "Saved" on `EditAction`.
An action sends the notification through the notifications package (`sylament/notifications`) and sends none without it.
The example has no `action()`, and a click shows the title "Post published".

<Example name="actions/actions/success-notification" />

`successNotification()` takes a closure that receives the notification the action built, with the success status and the title, as `$notification`.
Name the parameter `$notification`, because the action passes it by name only.
The closure returns the notification to send, and a notification left without a title is not sent.
The example adds a body to the notification.

<Example name="actions/actions/success-notification-closure" />

<UtilityInjection set="action" extras="Action::successNotification" />

| Method | What it does |
| --- | --- |
| `successNotification(null)` | Sends no success notification, the title of a prebuilt action included |

### Sending a failure notification

`failure()` marks the run as failed, and the action then sends its failure notification and follows `failureRedirectUrl()` in place of the success pair.
The run goes on after `failure()`: `after()` still runs and the modal closes.
`failureNotificationTitle()` sets the title of the failure notification, and an action with no title sends none.
The notification has the [danger status](../notifications/notification.md#setting-the-status), or the warning status when a bulk action processed some of its records.
It stays until the user closes it, as [Notification](../notifications/notification.md#making-a-notification-persistent) explains.
The example reports a failure on every click, and a red "Publishing failed" notification stays until the user closes it.

<Example name="actions/actions/failure-notification" />

`failureNotification()` takes a closure that receives the notification the action built as `$notification`, and works as `successNotification()` does.
The closures of `failureNotificationTitle()` and `failureNotification()` also receive the counts of the records a bulk action processed.
[Reporting the records the action could not process](bulk-actions.md#reporting-the-records-the-action-could-not-process) explains them.
The example adds a body to the failure notification.

<Example name="actions/actions/failure-notification-closure" />

<UtilityInjection set="action" extras="Action::failureNotification" />

| Method | What it does |
| --- | --- |
| `success()` | Marks the run as successful again after a `failure()` call |

### Opening a URL

`url()` makes the action's trigger an `<a>` element that leads to the URL, in the look it has, and a click follows the link.
A URL with a scheme other than `http`, `https`, `mailto` or `tel`, such as `javascript:`, leaves the action as one without a `url()`.
The action's own `action()` closure, notification and redirect never run, because a link mounts nothing.
`modal()` makes the action open its modal in place of the link, as [Modals](modals.md#choosing-whether-the-modal-opens) explains.
An action with `url()` and `requiresConfirmation()` throws a `LogicException` when it renders or a notification sends it.
A link never opens the modal that would ask.
`openUrlInNewTab()` opens the link in a new tab, and the second argument of `url()` does the same.
The example links to Symfony's documentation and opens it in a new tab.

<Example name="actions/actions/url" />

A closure in place of the URL runs when the action renders, and an action in a table row reads its row as `$record`.
The example links each post to its page.

<Example name="actions/actions/url-closure" record="Post" />

<UtilityInjection set="action" />

The preview binds the table to the blog's posts, and the links lead to a page of `example.com`.

### Redirecting after the action

`successRedirectUrl()` takes the URL the browser goes to after a successful run, and `failureRedirectUrl()` the URL after a `failure()`.
The action sends its notification first, so the next page shows it when it draws the notifications, as [Notification](../notifications/notification.md#sending-a-notification-before-a-redirect) explains.
The example redirects to the post list after a run and to a failure page after a failed one.

<Example name="actions/actions/redirect" no-preview />

`redirect()` sets the URL from code inside the closure, where the URL depends on the run.
It returns nothing, so call it on `$action` and never chain it, and a `successRedirectUrl()` replaces the URL it set.
The example redirects to the post list from the closure.

<Example name="actions/actions/redirect-closure" no-preview />

### Halting or canceling the action

`halt()` stops the run at once from a form hook, `before()` or `action()`.
The action then runs no `after()`, sends no notification and follows no redirect, and its modal stays open with the user's input.
`cancel()` also skips `after()` and the notification, and closes the modal.
A halt or a cancel in a hook that runs while the action mounts unmounts it and opens no modal.
[Modals](modals.md#running-code-around-the-form) explains those hooks.
`halt()` throws `Halt` and `cancel()` throws `Cancel`, both of `Sylament\Support\Exceptions`.
A hook that has no `$action`, such as a wizard step's `beforeValidation()`, throws `Halt` itself, as [Wizard](../schemas/wizard.md#running-code-around-a-steps-validation) explains.
The example halts an Edit when the title is unchanged, and the user reads a warning while the modal stays open.

<Example name="actions/actions/halt" record="Post" />

<UtilityInjection set="action" />

The preview binds the table to the blog's posts.

The example cancels a Delete of a published post, and the modal closes with the post still listed.

<Example name="actions/actions/cancel" record="Post" />

The preview binds the table to the blog's posts, and a deleted draft or in-review post stays gone until the page reloads.

### Running code before and after the action

`before()` runs a closure right before `action()`, after the modal's form validates and its values are mutated, and `$data` holds the form's values.
`after()` runs one after `action()` returns, before the notification and the redirect.
A halt, a cancel or an exception skips `after()`.
On a prebuilt action the write is its `action()`, so `before()` still sees the record's old values and `after()` the new.
The example announces the old title before an Edit saves and the new title after it, and the prebuilt "Saved" notification follows.

<Example name="actions/actions/before-after" record="Post" />

<UtilityInjection set="action" />

The preview binds the table to the blog's posts, and a saved title stays until the page reloads.

The action also dispatches an `ActionCalling` event right before `before()` and an `ActionCalled` event after `after()`, through the dispatcher of Symfony's [Events and Event Listeners](https://symfony.com/doc/current/event_dispatcher.html).
Each event holds the action, which `getAction()` returns.
The example logs the name of every action a listener sees start and finish.

<Example name="actions/actions/lifecycle-events" no-preview />

### Passing arguments to the action

`arguments()` sets values the action's closures read as `$arguments`.
A host merges the arguments of its own call over them, as [Rendering actions in a Live Component](../live-components/actions.md#passing-arguments-to-an-action) explains for the template.
A request can send arguments of its own, which the host merges over these.
So treat `$arguments` as input from the user and never as a trusted record key.
The example names the channel in an argument, and a click shows "Published to the newsletter channel".

<Example name="actions/actions/arguments" />

<UtilityInjection set="action" />

### Dispatching a Live Component event

`dispatch()` makes a click emit an event to the Live Components of the page, in place of running the action.
Each Live Component that has a `#[LiveListener]` method for the event runs it, with the event's data as its arguments.
That is Symfony UX's own event, which [Live Components](https://symfony.com/bundles/ux-live-component/current/index.html#communication-between-components-emitting-events) explains, and not a DOM event.
The data crosses the browser as JSON.
An action in a [Notification](../notifications/notification.md#adding-actions-to-a-notification) dispatches the same way.
The example emits `postPublished` with the channel as data.

<Example name="actions/actions/dispatch" no-preview />

A Live Component receives the event in a `#[LiveListener]` method.
The example is a Live Component whose `onPostPublished()` runs when the event arrives and receives the channel through `#[LiveArg]`.

<Example name="actions/actions/dispatch-listener" no-preview />

> [!WARNING]
> An action that dispatches never mounts, so its `action()` closure, its modal and its notification never run.

| Method | What it does |
| --- | --- |
| `dispatchSelf()` | Emits the event only to the Live Component that holds the action |
| `dispatchTo()` | Emits the event only to the Live Components of the name you pass first, as in `dispatchTo('PostList', 'postPublished')` |
| `eventData()` | Sets the event's data apart from the second argument of `dispatch()`, and must follow the dispatch call, since that call resets the data |

### Closing the modal or the notification

`close()` makes a click close what holds the action.
In a modal it closes the modal as the modal's Cancel button does, without running the action, and in a notification it closes the toast.
`extraModalFooterActions()` adds actions to a modal's footer, as [Modals](modals.md#adding-actions-to-the-footer) explains.
The example adds a Remind me later button to the footer of a confirmation, and a click on it closes the modal.

<Example name="actions/actions/close" />

### Submitting a form

`submit()` draws the action's trigger as a submit button, and a click submits the form around the button in place of mounting the action.
The action's own `action()` closure, modal and notification never run then.
`formId()` gives the button the `id` of the form to submit, so the button can sit outside that form, as [Button](../support/button.md#submitting-a-form) explains.
The example draws a Save post button that submits the form whose `id` is `post-form`.

<Example name="actions/actions/submit" no-preview />

### Binding an action to a record

`recordClass()` names the class of the records the action works on.
An action in a table over a query takes the table's class.
`CreateAction` throws without one when neither its table, its schema nor its Live Component names a class.
The class also gives the record label in words, so `Post` reads "post" and `BlogPost` reads "blog post".
[Rendering actions in a Live Component](../live-components/actions.md#binding-a-record-to-the-components-actions) explains how a Live Component of your own binds a record.
The user must fill the title and the publication date.
The example gives `CreateAction` the class `Post`, so its button reads "New post" and its modal "Create Post".

<Example name="actions/actions/record-class" />

The preview creates the post in its own database, and the post stays until the page reloads.

| Method | What it does |
| --- | --- |
| `record()` | Binds the record the action's closures receive as `$record`, so name that parameter `$record`, and a table binds each row's record to its row actions |

### Labeling the records

`recordLabel()` names one record and `pluralRecordLabel()` names several.
The prebuilt actions use them in their labels and modal headings.
Without them, an action takes the labels of its table, which [Table](../tables/table.md#labeling-the-records) explains, and the action's own label wins.
The plural is the English plural of the label, so give `pluralRecordLabel()` a label in another language.
The user must fill the title and the publication date.
The example gives the table's Create action the label "article", so it reads "New article" and its modal "Create Article".

<Example name="actions/actions/record-label" record="Post" />

The preview binds the table to the blog's posts, and a created post stays until the page reloads.

A bulk action names several records, as in "Delete selected Articles".
The example gives the bulk Delete action the plural label "articles".
Tick a post, open Bulk actions and click Delete selected, and the modal reads "Delete selected Articles".

<Example name="actions/actions/plural-record-label" record="Post" />

The preview binds the table to the blog's posts, and deleted posts stay gone until the page reloads.

### Naming each record by its title

A record action's modal heading names the record by its title.
`recordTitle()` computes the title in a closure, and `recordTitleAttribute()` names the property that holds it, and a dotted path such as `author.name` works.
The closure wins over the property, and both win over the table's title.
Without a title, the record label names the record.
The example makes the Delete heading read "Delete Getting started with Symfony by Ada Lovelace" for the first post.

<Example name="actions/actions/record-title" record="Post" />

<UtilityInjection set="action" extras="Action::recordTitle" />

The preview binds the table to the blog's posts, and a deleted post stays gone until the page reloads.

The example makes the Edit heading read "Edit Getting started with Symfony" for the first post.

<Example name="actions/actions/record-title-attribute" record="Post" />

The preview binds the table to the blog's posts, and a saved title stays until the page reloads.

### Running the action in a database transaction

`databaseTransaction()` wraps the run in a Doctrine transaction.
The transaction covers the form's validation, hooks and mutation, `before()`, `action()`, `after()`, the notification and the redirect, and not the filling of the form.
It commits at the end, and rolls back on any exception, a failed validation included.
`halt()` and `cancel()` commit what ran before them, unless you call them with `shouldRollBackDatabaseTransaction: true`, which rolls the transaction back.
The transaction runs on the connection of the table's query, else of the manager that maps the record class, else of the default manager.
Doctrine's [Transactions and Concurrency](https://www.doctrine-project.org/projects/doctrine-orm/en/current/reference/transactions-and-concurrency.html) explains transactions.
The example has no preview, since it writes through the entity manager the Live Component takes in its constructor.
The example is a Live Component, as [Rendering actions in a Live Component](../live-components/actions.md#declaring-the-components-actions) explains.
It adds a tag, and cancels with a rollback when the blog then holds more than five.

<Example name="actions/actions/database-transaction" no-preview />

| Method | What it does |
| --- | --- |
| `Halt::rollBackDatabaseTransaction()` | Makes a `Halt` you throw yourself roll the transaction back, as `halt(shouldRollBackDatabaseTransaction: true)` does, and `Cancel` has the same method |

## Using your own code in place of the default

`using()` replaces the step that does the work of a prebuilt action:

- `CreateAction` creates the record, as [Create action](create-action.md) explains.
- `EditAction` writes the form's values onto the record, as [Edit action](edit-action.md) explains.
- `DeleteAction` deletes the record, as [Delete action](delete-action.md) explains.
- `DeleteBulkAction` deletes the selected records, as [Delete bulk action](delete-bulk-action.md) explains.
- `ReplicateAction` makes the copy, as [Replicate action](replicate-action.md) explains.
- `AttachAction` attaches the picked records, as [Attach action](attach-action.md) explains.
- `AssociateAction` associates the picked records, as [Associate action](associate-action.md) explains.
- `DetachAction` detaches the record, as [Detach action](detach-action.md) explains.
- `DetachBulkAction` detaches the selected records, as [Detach bulk action](detach-bulk-action.md) explains.
- `DissociateAction` dissociates the record, as [Dissociate action](dissociate-action.md) explains.
- `DissociateBulkAction` dissociates the selected records, as [Dissociate bulk action](dissociate-bulk-action.md) explains.

The closure runs inside the action's own `action()`, after the validation and `before()`, and before `after()` and the notification.
What it returns matters for two actions.
`CreateAction` needs the created record, and throws a `LogicException` when the closure returns anything else.
`DeleteAction` reads a falsy return as a failed delete, so a closure that returns nothing reports a "Failed to delete" notification.
The other actions ignore the return value.
The example has no preview, since it saves through the entity manager the Live Component takes in its constructor.
The example is a Live Component, as [Rendering a table in a Live Component](../live-components/tables.md) explains.
The example makes a Delete action archive a post: the closure sets its status to `archived` and returns `true`.
The label, the heading and the notification title say so.

<Example name="actions/actions/using" no-preview />

<UtilityInjection set="action" />

`DeleteAction`, `DetachAction`, `DissociateAction` and the three bulk actions hand the closure only the names every action's closure has.
`$records` holds the selected records of a bulk action.
The other actions add names of their own.

`CreateAction` adds the class of the record to create and the schema of the modal's form.

<UtilityInjection set="action" extras="CreateAction::using" />

`EditAction` adds the record and the schema of the modal's form.

<UtilityInjection set="action" extras="EditAction::using" />

`ReplicateAction` adds the record to copy and the schema of the modal's form, which is `null` when the action has no form.

<UtilityInjection set="action" extras="ReplicateAction::using" />

`AttachAction` adds the relationship and the records the user picked.

<UtilityInjection set="action" extras="AttachAction::using" />

`AssociateAction` adds the relationship, and runs the closure once for each record the user picked, which `$record` holds.

<UtilityInjection set="action" extras="AssociateAction::using" />

## Mutating the record data before the form is filled

`EditAction`, `ViewAction` and `ReplicateAction` take `mutateRecordDataUsing()`, which changes the values the modal's form is filled with.
The closure receives the record's values as `$data`, keyed by field name and read through the form's own fields.
It returns the array that fills the form.
It runs when the modal opens and changes only what the form shows, so saving writes what the form then holds.
On a `ReplicateAction` without a form, it changes the values written onto the copy instead.
`mutateDataUsing()` changes the submitted values instead, as [Modals](modals.md#mutating-the-form-data) explains.
`fillForm()` replaces the fill and this hook with it, as [Modals](modals.md#filling-the-form) explains.
Every author of the blog has no editor, so the Edit modal fills its Editor field with "Grace Hopper".

<Example name="actions/actions/mutate-record-data" record="Author" />

<UtilityInjection set="action" extras="EditAction::mutateRecordDataUsing" />

The preview binds the table to the blog's authors, and a saved change stays until the page reloads.
