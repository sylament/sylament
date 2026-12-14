---
title: Testing
description: Fill a form and assert its state and its validation errors in a PHPUnit test of your Live Component.
---

The forms package (`sylament/forms`) adds four methods to the tester a PHPUnit test drives a Live Component through.
`fillForm()` fills a form as the user types into it, and `assertFormSet()`, `assertHasFormErrors()` and `assertHasNoFormErrors()` assert its state and its validation errors.
The actions package's [Testing](../actions/testing.md#creating-a-live-component-in-a-test) page explains how a test creates the tester with `createLiveComponent()`.

The example tests the `ContactForm` component of [Rendering a schema in a Live Component](../live-components/schemas.md).
It fills the three fields and calls the component's `submit()` live action.
It then asserts that no field failed its constraints, and that the `ContactInbox` service the component hands the values to received one message.

<Example name="forms/testing/contact-form" no-preview />

## Filling a form

`fillForm()` writes each value you give it into the field of that name, one request per field in the order you list them.
Each field's `afterStateUpdated()` hook then runs as when the user types the value, as [Reactive fields](reactive-fields.md#running-code-when-a-field-changes) explains.
A field you leave out keeps its value, and a dotted key names a field nested under a key of its own, such as `'author.name'`.

`fillForm()` takes each field's name, where `set()` takes the property's path, such as `data.name`.
It submits nothing: the test then calls the live action that does, such as `call('submit')`.

`fillForm()` fills the form of the mounted action, else the component's default schema, as the schemas package's [Testing](../schemas/testing.md#choosing-the-schema-a-helper-tests) page explains.
`form:` names another of the component's schemas.

The example fills both schemas of the `QuoteRequest` component of [Rendering a schema in a Live Component](../live-components/schemas.md#declaring-the-components-schemas): its first schema, `contact`, then `project`.
After its `submit()` live action, the component has sent one message holding the three values.

<Example name="forms/testing/filling" no-preview />

## Asserting validation errors

`assertHasFormErrors()` asserts that each field you name shows an error, and `assertHasNoFormErrors()` that it shows none.
Both read the form `fillForm()` fills, and `form:` names another.

A field's key alone asserts any error.
A key with a value asserts that the field fails that constraint class or shows that message.
For a message, the key reads `'email' => 'This value should not be blank.'`.
A dotted key names a nested field here too, such as `'author.name'` or `'members.0.name'`.
With no keys, `assertHasFormErrors()` asserts that some field shows an error and `assertHasNoFormErrors()` that none does.

The errors are those of the request the test sent last.
A request that redirects leaves none, so `assertHasNoFormErrors()` passes after it and `assertHasFormErrors()` fails.

The example leaves the email of the `ContactForm` component empty and calls `submit()`.
The email field fails `RequiredValue`, the constraint `required()` adds, as [Validation](validation.md#requiring-a-value) explains, while the name and the message pass.

<Example name="forms/testing/errors" no-preview />

## Asserting the form's state

`assertFormSet()` asserts the value of each field you name, after the field's casts, so an enum field holds its case.
It asserts the schema named `form`, and `form:` names another.
Without `form:`, it never tests the mounted action's form or a default schema of another name.
`assertSchemaStateSet()` does, as the schemas package's [Testing](../schemas/testing.md#asserting-the-state-of-a-schema) page explains.

The example creates the `NewsletterSignup` component of [Rendering a schema in a Live Component](../live-components/schemas.md#filling-the-schema) with an email for its `mount()`.
It asserts that the form holds that email and an empty name.

<Example name="forms/testing/state" no-preview />

## Naming repeater items by position

`Repeater::fake()` makes every repeater the component builds key its items by position (`0`, `1`) instead of a random UUID.
A test can then name an item by its index: `'members.0.name'`.
An item that `fillForm()` writes keeps the key you give it.
Only the items the form fills, its defaults among them, and those the user adds need the fake.

Call `Repeater::fake()` before `createLiveComponent()`, before or after `self::bootKernel()`.
A fake made before the kernel boots is kept when the kernel builds its container, as one made after it is.
The fake lasts until the test ends or the test client boots the kernel again, whichever comes first.
The tester's first request renders the component, and the client boots the kernel again before every later request.
The fake is therefore gone from the test's first `fillForm()`, `set()`, `call()` or `callAction()` on.

A test whose call makes the repeater key an item, through its add action for example, calls `disableReboot()` on `self::getContainer()->get('test.client')`.
It passes that client to `createLiveComponent()` as `client:`, which the actions package's [Testing](../actions/testing.md#passing-a-client-with-a-signed-in-user) page explains.

With the items keyed by position, `fillForm()` removes each item whose position its values leave out.
A test that changes one item therefore names every item it keeps.

The example shows a `TeamForm` component whose repeater starts with two members.

<Example name="forms/testing/team-form" no-preview />

The test asserts the name of each member by its position.

<Example name="forms/testing/repeater" no-preview />

## All testing methods

| Method | What it does |
| --- | --- |
| `fillForm()` | Writes each value into the field of that name, one request per field, in the mounted action's form, the default schema or the one `form:` names |
| `assertFormSet()` | Asserts the value of each field you name, in the schema named `form` or the one `form:` names |
| `assertHasFormErrors()` | Asserts that each field you name shows an error, that constraint class or that message, in the form `fillForm()` fills or the one `form:` names |
| `assertHasNoFormErrors()` | Asserts that each field you name shows no error, or not that constraint or message, in the form `fillForm()` fills or the one `form:` names |
| `Repeater::fake()` | Keys the items of every repeater by position until the test ends or the test client boots the kernel again |
