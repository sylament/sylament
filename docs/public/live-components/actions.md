---
title: Rendering actions in a Live Component
description: Render actions and their modals in a Live Component of your own, outside a panel.
---

A Live Component of your own can render actions from the actions package (`sylament/actions`).
A button that runs your code and the modal it opens then sit in your pages without a panel.
An action, `Sylament\Actions\Action`, is a button or a link that runs a closure of yours on the server when the user clicks it.

Mark the class with `#[AsLiveComponent]`, give it Symfony UX's `DefaultActionTrait`, implement `InteractsWithActions` and use the `HasActions` trait, which supplies every method of the interface.
[Live Components](https://symfony.com/bundles/ux-live-component/current/index.html) explains the rest of the component.
A component that also renders a schema or a table implements their interfaces as well.
[Rendering a schema in a Live Component](schemas.md) and [Rendering a table in a Live Component](tables.md#hosting-filters-and-actions) explain how.
The example is a post component whose `publishAction()` asks the user to confirm and then publishes the post.

<Example name="live-components/actions/component" no-preview />

> [!WARNING]
> Every step of an action, from its click to its call, is a request to the live route under `/_components`.
> An `access_control` rule on your page's path does not cover it.
> A rule on `/_components` covers every Live Component of your own that keeps that route.
> A component inside the pages of a panel opts into the panel's live route to fall under its page's rule, as [Installation](../getting-started/installation.md#opening-your-own-live-components-to-the-panels-rules) explains.
> Add `#[IsGranted]`, which Symfony's [Security](https://symfony.com/doc/current/security.html) explains, to a component that only some users may use.

## Declaring the component's actions

A method of the component declares an action: `<name>Action()` returns the action named `<name>`, such as `publishAction()` for `Action::make('publish')`.
A component with no `publishAction()` can declare the same action in a method named `publish()`.
Give `make()` the name of the method, without the `Action` suffix.

The method must declare `Action`, or a subclass of it such as `DeleteAction`, as its return type.
The browser names the action it mounts, so the component calls only a method that returns one.
A closure of the action reaches the component's services through `$this`, which the constructor fills.
[Action features](../actions/actions.md) explains the names every action has.

An action that holds a form in its modal needs the component to host schemas: implement `InteractsWithSchemas` and use the `HasSchemas` trait, both from `sylament/schemas`.
Without them, mounting that action throws a `LogicException`.
A component with no schema of its own must override `schemas()` to return `[]`.
The default list names a schema the component does not build.
[Rendering a schema in a Live Component](schemas.md#declaring-the-components-schemas) explains the list.
A component whose actions only ask for confirmation needs none of this.
The example is a component whose `reportAction()` opens a modal with a message field, as [Modals](../actions/modals.md#adding-a-form-to-the-modal) explains, and hands the message to an inbox.

<Example name="live-components/actions/declaring" no-preview />

## Rendering an action in the template

`sy_render_action()` renders the action of the name you pass in the component's template.
An action that `hidden()` or `visible()` hides renders nothing, as [Action features](../actions/actions.md#hiding-an-action) explains.
A name the component has no action for throws a `RuntimeException`.
An action with `url()` and `requiresConfirmation()` throws a `LogicException` when it renders, because a link never opens the modal that would ask.
The template of `App\Twig\Components\PostPublisher` is `templates/components/PostPublisher.html.twig`, by Symfony UX's convention.
The root element prints `attributes`, which Symfony UX requires on a Live Component's root element.

An action that sends a notification, such as one with `successNotificationTitle()` as [Action features](../actions/actions.md#sending-a-success-notification) explains, needs the notifications tag on the page, as [Notification](../notifications/notification.md#showing-notifications-on-a-page) explains.

`<twig:SylamentActions:Modals />` draws the modal of the action the user mounts, so an action that opens a modal needs it.
Without it, mounting such an action throws a `LogicException`.
Write it once in the template, because a second tag draws every modal again with the same ids.
The tag finds the component it sits in, also inside the body of a `<twig:>` tag.
The example renders the post's title, the Publish action and the tag.

<Example name="live-components/actions/template" no-preview />

Render the component in any template of your application with `<twig:PostPublisher :postId="post.id" />`.

The page needs Sylament's stylesheet and JavaScript, as [Installation](../getting-started/installation.md#installing-sylament-without-a-panel) shows.
`sylament_styles()` links the stylesheet, as [Themes](../styling/themes.md#linking-sylaments-styles-outside-a-panel) explains.

Call `sy_render_action()` outside the body of a `<twig:>` tag.
Inside the body, `this` is the tag's component and not yours, so the function throws a `RuntimeException`.
Capture the action into a variable before the tag and print the variable in the body.
The example draws the Publish action in a Publishing section, as [Section](../support/section.md) explains.

<Example name="live-components/actions/template-in-tag" no-preview />

| Prop | What it does |
| --- | --- |
| `liveComponent` | Names the component whose modals the tag draws, as `:liveComponent="this"`. The tag takes the component it sits in unless you pass one. |

## Passing arguments to an action

`sy_render_action()` takes the action's arguments as its second argument, a map such as `{post: post.id}`, so one action serves every item of a list.
Each call renders a copy of the action bound to the arguments, and the action's closures receive them as `$arguments`, as [Action features](../actions/actions.md#passing-arguments-to-the-action) explains.
The example is a component that lists the posts of an author, whose `deleteAction()` removes the post that `$arguments['post']` names.

<Example name="live-components/actions/arguments" no-preview />

The template of that component draws a Delete action for each post, with the post's key as the argument.
The `Modals` tag follows the list.

<Example name="live-components/actions/arguments-template" no-preview />

> [!CAUTION]
> The browser sends an action's arguments back with each click, so a user can change them.
> Look up the record an argument names among the records the user may reach, as the example does, and never trust the key alone.

## Binding a record to the component's actions

`getDefaultActionRecord()` answers the record the component's actions work on.
An action with no record of its own takes it, so `EditAction` fills its form from it and `DeleteAction` deletes it.
Neither needs a call to `record()`, which [Action features](../actions/actions.md#binding-an-action-to-a-record) explains.
Override the method in the component: it receives the action and returns the record itself, never its key.
It runs for every action of the component, so return `null` for an action that works on no record.
The example keeps the post's key in `$postId`, a `#[LiveProp]` that the browser cannot change, and its Delete action deletes that post.

<Example name="live-components/actions/record" no-preview />

An action that binds a record with `record()` in its own method keeps that record when the user clicks, because the component calls the method again.

| Method | What it does |
| --- | --- |
| `getDefaultActionRecordClass()` | Answers the class of the action's records when the action, its table and its record name none, such as the class a `CreateAction` creates. |
| `getDefaultActionRecordLabel()` | Answers the label of the records, which [Action features](../actions/actions.md#labeling-the-records) explains, when neither the action nor its table labels them and their class is unknown or the default one. It can answer a `t()` message. |
| `getDefaultActionRecordTitle()` | Answers the record's title, which a prebuilt action's modal heading names, when neither the action nor its table titles it, as [Action features](../actions/actions.md#naming-each-record-by-its-title) explains. It can answer a `t()` message. |
| `getDefaultActionRelationship()` | Answers the `Relationship` a `CreateAction` joins its new record to when the action and its table name none, as [Create action](../actions/create-action.md#creating-the-record-in-a-relationship) explains. [Records](../tables/records.md#listing-a-relationships-records) explains `Relationship`. |
| `getDefaultActionSchemaResolver()` | Answers a closure that builds the modal's form for an action with no `schema()`. It takes the names `schema()`'s closure takes. |

An action outside a table binds no record from the key the browser sends.
Its record is the component's `getDefaultActionRecord()`, or the one its own `record()` finds.
A closure given to `record()` receives the click's `$arguments` and returns the record.
An action for one item of a list therefore finds that item through the component's own query, among the records the user may reach.
A request that names a record key the resolved action does not yield is refused.

## Setting the URLs of the component's actions

`getDefaultActionSuccessRedirectUrl()` answers the URL the user goes to after an action succeeds.
An action's own `successRedirectUrl()` or a `redirect()` call in its closure takes its place, as [Action features](../actions/actions.md#redirecting-after-the-action) explains.
Every action the component runs reaches the method, so it receives the action: return `null` for each one that stays on the page.
The example sends the user to a review queue after the Approve action and leaves every other action on the page.

<Example name="live-components/actions/success-url" no-preview />

| Method | What it does |
| --- | --- |
| `getDefaultActionFailureRedirectUrl()` | Answers the URL after an action whose closure called `failure()`, unless the action sets its own `failureRedirectUrl()` or its closure calls `redirect()`. |
| `getDefaultActionUrl()` | Answers the URL an action with no `url()` and no `modal()` links to, as [Action features](../actions/actions.md#opening-a-url) explains. The action then draws as a link and never mounts, so `requiresConfirmation()` opens nothing. Answer only for the actions that link. |

## Authorizing the component's actions

`getDefaultActionAuthorizationResponse()` answers whether an action that has no `authorize()` call is allowed.
Override it in the component: it receives the action and returns an `AccessDecision`, or `null` to allow the action.
An action with its own `authorize()`, `authorize(true)` included, never asks it.
`getDefaultActionIndividualRecordAuthorizationResponseResolver()` answers the closure that decides for each selected record.
A bulk action asks it when it calls `authorizeIndividualRecords()` with no argument, as [Bulk actions](../actions/bulk-actions.md#authorizing-each-record) explains.
It receives the action, and its closure receives the record as `$record`.
The example allows the actions of a draft post and denies those of any other.
The denial carries a message that the tooltip of its Approve action shows.

<Example name="live-components/actions/authorization" no-preview />

## Replacing the mounted action

`replaceMountedAction()` closes every open modal of the component and mounts the action you name in their place.
Call it in the closure of a running action.
The new action's modal opens next, or the action runs at once when it has none.
The method takes the action's name, then `arguments:` for its `$arguments`.
Call it on `$this` in the component, because the `$liveComponent` that a closure receives is typed with `InteractsWithActions`, which lacks the method.
The example's Submit action marks the post in review and then opens the Publish confirmation in place of its own.

<Example name="live-components/actions/replace" no-preview />

## Running code after each action

`afterActionCalled()` runs after every action the component runs, the actions of its table and its schemas included.
Override it in the component: it receives the action and returns nothing.

It runs after the action's closure and its `after()` hooks, as [Action features](../actions/actions.md#running-code-before-and-after-the-action) explains.
It runs inside the action's database transaction when the action uses one, as [Action features](../actions/actions.md#running-the-action-in-a-database-transaction) explains, and before the action's notification and redirect.
An action that halts, cancels, fails validation or throws skips it, and an action whose closure called `failure()` does not.
The example writes the name of each action to the log.

<Example name="live-components/actions/after" no-preview />
