---
title: Testing
description: Create a Live Component in a PHPUnit test, call its actions and assert their notifications and redirects.
---

The actions package (`sylament/actions`) provides the tester a PHPUnit test drives a Live Component through.
The test creates the component with `createLiveComponent()`, calls its actions as the user's clicks do, and asserts what they changed.
The forms and schemas packages add methods of their own to this tester, each explained on its package's Testing page.

The tester runs on Symfony's test client, so your application needs Symfony's test tools, which [Testing](https://symfony.com/doc/current/testing.html) in Symfony's documentation explains.
Its `test` environment must turn [`framework.test`](https://symfony.com/doc/current/reference/configuration/framework.html#test) on.

```console
composer require --dev symfony/test-pack
```

The pack installs PHPUnit, the test client and `symfony/css-selector`, which the tester filters each response with; without the last, every request after the creation of the component throws.

A test case is a `KernelTestCase` that uses the `InteractsWithLiveComponents` trait.
The example tests the `PostPublisher` component of [Rendering actions in a Live Component](../live-components/actions.md).
It creates the component for the post with ID 6, calls its `publish` action, and reads the post back to assert its new status.

<Example name="actions/testing/post-publisher" no-preview />

The example expects post 6 to be a draft in your test database, as the blog's fixtures seed it.

## Creating a Live Component in a test

`createLiveComponent()` takes the component's class or its name, and the values to create it with.
Each value is keyed by the name of a `mount()` argument or a `#[LiveProp]`.
The method returns the tester, whose every method returns it again, so a test chains its calls.
A test case that drives the tables package's helpers uses `Sylament\Tables\Testing\InteractsWithLiveComponents` in place of this trait.
It then gets a tester of its own, as the tables package's [Testing](../tables/testing.md) page explains.

The example creates the `PostPublisher` component by its name, with the post ID its `postId` property takes.
It asserts that the component's template shows the post's title.

<Example name="actions/testing/creating" no-preview />

A key that names neither a `mount()` argument nor a `#[LiveProp]` becomes an HTML attribute of the component's root element.
No error tells you, and the component keeps its default.

Each method that calls or writes to the component sends its request through Symfony's test client, as the browser sends it.
A constraint that fails answers with the component rendered again with its errors, so the test goes on to assert them.
Any other exception the component throws fails the test with that exception.

The requests read and write the database of your `test` environment.
[Databases and the Doctrine ORM](https://symfony.com/doc/current/testing.html#databases-and-the-doctrine-orm) in Symfony's documentation explains how to set it up and reset it between tests.
Fetch the entity manager after the call whose writes you assert.
The test client boots the kernel again before each request after its first, and each boot brings a new entity manager.

## Calling an action

`callAction()` runs an action as the user's click does: it mounts the action, opens its modal when it has one, and calls it.
Calling it runs the closure given to the action's `action()`, which [Action features](actions.md#running-code-when-the-action-is-clicked) explains.
It first asserts that the action is visible, as `assertActionVisible()` does.

`callAction()` takes the action's name, the class of a prebuilt action, a dotted path to a nested action or a `TestAction`.
A class names the action by its default name, so `DeleteAction::class` reaches the action named `delete`, as [Delete action](delete-action.md) explains.
A subclass of `Action` with no default name throws a `LogicException`.
[Overriding a component](../customization/components.md#giving-a-class-of-your-own-a-default-name) explains how a class gets one.
Most tests name the action by its name.

An action with no modal runs while it mounts, so `callAction()` stops there and fills no form with `data:`.

> [!WARNING]
> `callAction()` passes without running an action that is visible but disabled, because the host refuses to mount it.
> `callMountedAction()` also passes when no action is mounted, and sends no request.
> Assert the effect an action has, as the examples do, never the call alone.

The example tests the `PostReview` component of [Rendering actions in a Live Component](../live-components/actions.md#binding-a-record-to-the-components-actions).
It calls the Delete action of post 6 by its class and asserts that the post is gone.

<Example name="actions/testing/delete-action" no-preview />

The example expects post 6 in your test database, as the blog's fixtures seed it.

## Filling the action's form

`data:` is a map of field values that `callAction()` writes into the form of the action it mounted, with `fillForm()`, before it calls the action.
[Modals](modals.md#adding-a-form-to-the-modal) explains how an action gets its form.
The forms package's [Testing](../forms/testing.md#filling-a-form) page explains how `fillForm()` writes each value.

A form that fails its constraints keeps the action mounted and answers with its errors, so the test goes on.
The forms package's [Testing](../forms/testing.md#asserting-validation-errors) page explains how to assert them.
The test then fills the fields again and calls the mounted action.

`assertSchemaStateSet()` asserts the values the action's form holds, as the schemas package's [Testing](../schemas/testing.md#asserting-the-state-of-a-schema) page explains.

The example tests the `PostFeedback` component of [Rendering actions in a Live Component](../live-components/actions.md#declaring-the-components-actions).
It calls its `report` action with a message and reads the message back from the `ContactInbox` service.

<Example name="actions/testing/action-data" no-preview />

## Asserting a notification

`assertNotified()` asserts that the requests since the last notification assertion sent a notification.
A string names the notification's title, and a `Notification` matches a sent notification that equals it in every property but its ID.
With no argument, `assertNotified()` asserts that any notification was sent, and `assertNotNotified()` that none was.

The assertions need `sylament/notifications`, which the actions package only suggests, and the `framework.test` setting the opening explains.
An action sends its notification with `successNotificationTitle()`, as [Action features](actions.md#sending-a-success-notification) explains, and [Notification](../notifications/notification.md) explains the notification itself.

> [!WARNING]
> Each notification assertion empties the list it reads, so the next one sees only what later requests sent.
> `assertNotNotified()` after `assertNotified()` therefore passes whatever the requests sent.
> Assert that nothing was sent in a test of its own.

The example is a `PostDesk` component whose `publish` action asks for confirmation, sends the notification `Post published` and redirects to `/posts`.

<Example name="actions/testing/post-desk" no-preview />

The test publishes post 6 and asserts the notification.

<Example name="actions/testing/notified" no-preview />

The example expects a post with ID 6 in your test database.

## Asserting a redirect

`assertRedirect()` asserts that the last response redirected, and with a URL that it redirected there.
An action redirects with `successRedirectUrl()`, as [Action features](actions.md#redirecting-after-the-action) explains.
Without a redirect, `assertRedirect()` fails with `Component did not perform a redirect.`

After a redirect, only `response()` and the redirect and notification assertions can read the component.
Every other method that reads or drives it throws a `LogicException`.
Its message is `A live component action has redirected to [/posts] and you can no longer access the component.`
Assert the redirect and the notifications first, and end the test there.

The example calls the `publish` action of the `PostDesk` component that [Asserting a notification](#asserting-a-notification) shows.
It asserts that the response redirects to `/posts`.

<Example name="actions/testing/redirected" no-preview />

The example expects a post with ID 6 in your test database.

## Calling a live action and setting a property

`call()` calls a method of the component marked `#[LiveAction]`, and `set()` writes one of its `#[LiveProp(writable: true)]` properties.
Each sends a request of its own, and returns the tester.
[Live Components](https://symfony.com/bundles/ux-live-component/current/index.html) explains `#[LiveAction]` and `#[LiveProp]`.

`call()` takes the name of the method and a map of its `#[LiveArg]` values.
`set()` takes the name of the property, or a dotted path to a key of an array property, and the value.
`set()` throws UX's `HydrationException` for a property that is not writable.

The example tests the `FeedbackForm` component of [Rendering a schema in a Live Component](../live-components/schemas.md#getting-the-state).
It writes the `feedback` field with `set()`, calls the component's `submit` live action and reads the feedback back from the `ContactInbox` service.

<Example name="actions/testing/live-action" no-preview />

## Passing arguments to the action

`arguments:` is a map that `callAction()` and `mountAction()` hand to the action.
Its closures receive it as `$arguments`, as [Action features](actions.md#passing-arguments-to-the-action) explains.
For a nested path, key the map by the name of every action on the path to give each level its own arguments.

The example tests the `PostCleanup` component of [Rendering actions in a Live Component](../live-components/actions.md#passing-arguments-to-an-action) for author 2.
It deletes post 6 and asserts that post 10 stays.

<Example name="actions/testing/arguments" no-preview />

The example expects posts 2, 6 and 10 to belong to author 2 in your test database, as the blog's fixtures seed them.

## Asserting that an action is visible

`assertActionVisible()` asserts that the component has the action and that it is visible.
`assertActionExists()` asserts only that the component has it, even when `hidden()` or `visible()` hides it.
[Action features](actions.md#hiding-an-action) explains both.
A hidden action fails `assertActionVisible()`, and so `callAction()`, with `Failed asserting that an action with name [publish] is visible on the [App\Twig\Components\PostReleaseGate] component.`

`checkActionUsing:` is a closure that receives the action and returns whether it has the configuration you expect.
`assertActionExists()` fails when it returns `false`.
Both methods take `arguments:`, the arguments to resolve the action with, for an action whose visibility reads `$arguments`.

The example is a `PostReleaseGate` component whose `publish` action is visible until the post is published.
It halts for a post in review, as [Action features](actions.md#halting-or-canceling-the-action) explains.
Its modal offers an `archive` action, as [Modals](modals.md#adding-actions-to-the-footer) explains.

<Example name="actions/testing/post-release-gate" no-preview />

The test asserts that the action is visible for post 6, a draft, and that it asks for confirmation.

<Example name="actions/testing/visible" no-preview />

The example expects post 6 to be a draft in your test database, as the blog's fixtures seed it.

## Calling an action of a schema component

`TestAction` names an action together with the place it lives in.
`TestAction::make()` takes the action's name or its class.
`schemaComponent()` takes the key of the schema component that holds the action, such as a field with a hint action.
`schema:` names the schema that holds the component.
With no argument, `schemaComponent()` names an action of the schema itself.
The schemas package's [Testing](../schemas/testing.md#choosing-the-schema-a-helper-tests) page explains which schema a helper uses when you name none.

`TestAction` also names an action of a table's rows or of its selected records, with `table()` and `bulk()`.
The tables package's [Testing](../tables/testing.md#calling-a-tables-actions) page explains `table()`, and the tables package's [Testing](../tables/testing.md#calling-a-bulk-action) page explains `bulk()`.

The example is a `PostSlugForm` component whose `slug` field has a `generate` hint action, as [Field features](../forms/fields.md#adding-a-hint) explains.

<Example name="actions/testing/post-slug-form" no-preview />

The test fills the title, calls the hint action and asserts the slug it sets.

<Example name="actions/testing/schema-component" no-preview />

## Mounting an action without calling it

`mountAction()` mounts an action as `callAction()` does, and stops there, so a test can assert the mounted action or fill its form first.
An action with no modal still runs, since it runs while it mounts.
It takes the same names as `callAction()`.
It asserts nothing: a name the component lacks mounts nothing, and `mountAction()` still passes, so follow it with `assertActionMounted()`.

`callMountedAction()` calls the action that is mounted, with the `$arguments` you give it.
It sends no request when nothing is mounted.

`unmountAction()` closes the mounted action, and with no argument also the parents its own `cancelParentActions()` names.
`cancelParentActions:` closes its parents too with `true` and keeps them with `false`.
A parent's name closes every action down to the one of that name, which closes too, as [Modals](modals.md#canceling-the-parent-actions) explains.

The example mounts the `report` action of the `PostFeedback` component that [Filling the action's form](#filling-the-actions-form) calls.
It asserts that the action is mounted, fills its form, calls it and asserts that it closed and that the message arrived.

<Example name="actions/testing/mount" no-preview />

## Asserting the mounted action

`assertActionMounted()` asserts that an action is mounted, and `assertActionNotMounted()` that it is not.
They take the names `callAction()` takes and compare them with the end of the mounted stack.
So `['publish', 'archive']` asserts that `archive` is mounted inside `publish`.
With no argument, they assert that any action is mounted, or that none is.

`assertActionHalted()` is `assertActionMounted()`: an action that halts from its modal stays mounted.
An action with no modal is unmounted after it runs, and so is one that halts while it mounts.
For those, `assertActionHalted()` fails like `assertActionMounted()` does.

The example publishes post 4, which is in review, through the `PostReleaseGate` component that [Asserting that an action is visible](#asserting-that-an-action-is-visible) shows.
The action halts and stays mounted, and the test closes it and asserts that the post is still in review.

<Example name="actions/testing/mounted" no-preview />

The example expects post 4 to be in review in your test database, as the blog's fixtures seed it.

`arguments()` of `TestAction` compares the arguments the action was mounted with.
A map must equal them, and a closure receives them and returns whether they match.
A `TestAction` with no `arguments()` compares none.
The example mounts the `delete` action of `PostCleanup` for post 6 and asserts that its arguments name that post.

<Example name="actions/testing/mounted-arguments" no-preview />

## Calling a nested action

A dotted path names an action nested in the modal of another, such as `'publish.archive'`, and a list names the same path: `['publish', 'archive']`.
A list can also hold `TestAction` objects.
`callAction()` mounts each level in order and calls the last one.

The example calls the `archive` action in the modal of the `publish` action of `PostReleaseGate`, and asserts that the post is archived.

<Example name="actions/testing/nested" no-preview />

The example expects post 6 to be a draft in your test database, as the blog's fixtures seed it.

## Reading the component and its response

`render()` returns the HTML of the last response as UX's `RenderedComponent`, `component()` returns the component hydrated from it, and `response()` returns the response itself.
A constraint that fails answers with the component rendered again and the status 422, so all three keep working and the test goes on.
`component()` returns an `object`, so narrow it with `assertInstanceOf()` before you read a property.

The example calls the `submit` live action of the `FeedbackForm` component with its required field empty.
It asserts the status 422 and that the render shows the constraint's message.

<Example name="actions/testing/response" no-preview />

## Emitting an event to the component

`emit()` sends an event to the component as another component's emit does.
It calls each `#[LiveListener]` method that listens to the event, in one request.
It takes the event's name and a map of the listener's `#[LiveArg]` values.
An event the component has no listener for throws an `InvalidArgumentException`: `Event "postSaved" does not exist on component "PublishedPostLog".`
[Action features](actions.md#dispatching-a-live-component-event) explains how an action sends one.

The example emits `postPublished`, which the `PublishedPostLog` component of Action features listens to, and reads the channel its listener stored.

<Example name="actions/testing/emit" no-preview />

## Asserting the events a component sent

An action of a Live Component sends an event to the other components of the page with `emit()`, and tells the browser with `dispatchBrowserEvent()`.
Symfony UX's [Live Components](https://symfony.com/bundles/ux-live-component/current/index.html#communication-between-components-emitting-events) explains both.
The test case has four assertions for them, which take the tester `createLiveComponent()` returns and read the events of its last response.
`assertComponentEmitEvent()` and `assertComponentNotEmitEvent()` assert an event sent with `emit()`, and `assertComponentDispatchBrowserEvent()` and `assertComponentNotDispatchBrowserEvent()` one sent with `dispatchBrowserEvent()`.
Each takes the tester and the event's name, and fails naming the component when the assertion does not hold.
Each assertion for a sent event returns an object that asserts its data.
`withData()` asserts the whole data, or `withPayload()` the whole payload of a browser event.
`withDataSubset()` and `withPayloadSubset()` assert only the keys you give.

The tester also has `getEmittedEvents()`, `getEmittedEvent()`, `getDispatchedBrowserEvents()` and `getDispatchedBrowserEvent()`.
Each takes the render from `render()`, and the single-event methods take an event's name and return `null` for one the component did not send.
An emitted event is an array with the keys `event` and `data`, and a browser event one with `event` and `payload`.

The example is a `PostAnnouncer` component whose `announce` action emits `postPublished` and dispatches the browser event `post-announced`, each with the channel as its data.

<Example name="actions/testing/post-announcer" no-preview />

The test calls the action and asserts the data of both events, and that the component sent neither `postArchived` nor `post-archived`.

<Example name="actions/testing/announced" no-preview />

## Setting the route's locale

`setRouteLocale()` sends the component's mount request again, and every later request, through the live route of the locale you give.
The route must hold the `{_locale}` placeholder, as [Installation](https://symfony.com/bundles/ux-live-component/current/index.html#installation) in the Live Components documentation explains.
A route without it ignores the locale.
The method sends no request itself: the next call mounts the component again from the values `createLiveComponent()` received, so what earlier requests changed is gone.
Call it before the first call that drives the component.

The example is a `PostLanguage` component that prints the locale of the request it answers.

<Example name="actions/testing/post-language" no-preview />

Its template prints the locale in an element marked `data-locale`.

<Example name="actions/testing/post-language-template" no-preview />

The test renders the component through the `fr` route and asserts that it prints `fr`.

<Example name="actions/testing/set-route-locale" no-preview />

The example expects the live route to hold the `{_locale}` placeholder, as the Live Components documentation's Installation sets it.

## Passing a client with a signed-in user

`createLiveComponent()` takes the test client as its `client:` argument, and the tester sends each request through it.
A client signed in as a user therefore makes every request of the test as that user.
[Logging in Users](https://symfony.com/doc/current/testing.html#logging-in-users-authentication) in Symfony's documentation explains how to sign a client in with `loginUser()`.

`actingAs()` of the tester signs the client in the same way, as the user you pass.
Its second argument names the firewall context, `'main'` by default.
It sends no request, so call it before the first call that drives the component when the component needs a signed-in user to mount.

## Giving the tester methods of your own

`getTestableClass()` names the tester class `createLiveComponent()` builds, so you add helpers of your own by extending `Sylament\Actions\Testing\Testable` and overriding the method in your test case.
Give the class no constructor of its own, because `createLiveComponent()` builds it with the two arguments `Testable` takes.
A method with the name of one `Testable` declares replaces it, so give yours names the tester lacks.

Document the override `@return class-string<BlogTestable>` and the trait `@use InteractsWithLiveComponents<BlogTestable>`, so PHPStan types each `createLiveComponent()` call as your tester and reports a helper it lacks.
A test case without the override fails at the first helper of your own with `Call to undefined method Sylament\Actions\Testing\Testable::assertTitleShown()`.
A tester for a test case that uses the tables package's trait extends `Sylament\Tables\Testing\Testable` instead.

The example gives its test case a tester whose `assertTitleShown()` asserts that the render shows a title.
The test then asserts the title of post 6 on the `PostPublisher` component.

<Example name="actions/testing/blog-tester" no-preview />

The example expects post 6 to be titled as the blog's fixtures seed it.

## All testing methods

| Method | What it does |
| --- | --- |
| `createLiveComponent()` | Creates the tester for a Live Component from its class or name, the values to mount it with and a `client:` |
| `getTestableClass()` | Names the tester class `createLiveComponent()` builds, for a test case that adds helpers of its own |
| `callAction()` | Mounts an action, fills its form with `data:` and calls it, with its `arguments:` |
| `mountAction()` | Mounts an action, with its `arguments:`, and asserts nothing |
| `callMountedAction()` | Calls the mounted action, and sends no request when none is mounted |
| `unmountAction()` | Closes the mounted action, and its parents with `cancelParentActions:` |
| `assertActionExists()` | Asserts that the component has the action; `checkActionUsing:` checks it, `generateMessageUsing:` words the failure, `arguments:` resolves it |
| `assertActionVisible()` | Asserts that the component has the action and that it is visible, with its `arguments:` |
| `assertActionMounted()` | Asserts that the action, or any action, is mounted, with its arguments and context |
| `assertActionNotMounted()` | Asserts that the action, or any action, is not mounted |
| `assertActionHalted()` | Asserts that the action is still mounted after it halted from its modal |
| `TestAction::make()` | Names an action by its name or its class, for a place a plain name cannot reach |
| `schemaComponent()` | Places a `TestAction` on a schema component, with the schema's name as `schema:` |
| `arguments()` | Sets the arguments a `TestAction` expects as a map or a closure that checks them |
| `assertNotified()` | Asserts that a notification, by title or `Notification`, or any notification, was sent since the last assertion |
| `assertNotNotified()` | Asserts that no notification, or no matching one, was sent since the last assertion |
| `assertRedirect()` | Asserts that the last response redirected, to a URL when you give one |
| `assertNoRedirect()` | Asserts that the last response did not redirect |
| `call()` | Calls a live action with its `#[LiveArg]` values, and the uploaded files you give with `files:` |
| `set()` | Writes a writable property, or a key of an array property by its dotted path |
| `refresh()` | Renders the component again from its properties |
| `submitForm()` | Writes several nested values and calls a live action, in one request |
| `emit()` | Sends an event to the component's `#[LiveListener]` methods |
| `actingAs()` | Signs the client in as a user, in a firewall context, and sends no request |
| `assertComponentEmitEvent()` | Asserts that the component emitted the event, and returns an object that asserts its data with `withData()` or `withDataSubset()` |
| `assertComponentNotEmitEvent()` | Asserts that the component did not emit the event |
| `assertComponentDispatchBrowserEvent()` | Asserts that the component dispatched the browser event, and returns an object that asserts its payload with `withPayload()` or `withPayloadSubset()` |
| `assertComponentNotDispatchBrowserEvent()` | Asserts that the component did not dispatch the browser event |
| `getEmittedEvents()` | Returns the events of a render that the component emitted, and `getEmittedEvent()` the one you name, or `null` |
| `getDispatchedBrowserEvents()` | Returns the browser events of a render that the component dispatched, and `getDispatchedBrowserEvent()` the one you name, or `null` |
| `render()` | Returns the HTML of the last response |
| `component()` | Returns the component hydrated from the last response |
| `response()` | Returns the last response |
| `setRouteLocale()` | Mounts the component again and sends later requests through the live route of a locale |
