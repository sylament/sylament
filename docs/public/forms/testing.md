---
title: Testing
description: Fill a form and assert its state and its validation errors in a PHPUnit test of your Live Component.
---

The forms package (`sylament/forms`) adds four methods to the tester a PHPUnit test drives a Live Component through.
`fillForm()` fills a form as the user types into it, and `assertFormSet()`, `assertHasFormErrors()` and `assertHasNoFormErrors()` assert its state and its validation errors.
The actions package's [Testing](../actions/testing.md#creating-a-live-component-in-a-test) page explains how a test creates the tester with `createLiveComponent()`.

The example tests the `ContactForm` component of [Rendering a schema in a Live Component](../live-components/schemas.md).
It fills the three fields and calls the component's `submit()` live action.
It then asserts that no field failed its constraints, and reads the message back from the `ContactInbox` service the component hands it to.

<Example name="forms/testing/contact-form" no-preview />

## Filling a form

`fillForm()` writes each value you give it into the field of that name, one request per field in the order you list them.
Each field's `afterStateUpdated()` hook then runs as when the user types the value.
A field you leave out keeps its value, and a dotted key names a field nested under a key of its own, such as `'author.name'`.

`fillForm()` fills the form an action has open, else the component's first schema, as the schemas package's [Testing](../schemas/testing.md#choosing-the-schema-a-helper-tests) page explains.
`form:` names another of the component's schemas.

The example fills both schemas of the `QuoteRequest` component of [Rendering a schema in a Live Component](../live-components/schemas.md#declaring-the-components-schemas): its first schema, `contact`, then `project`.
After its `submit()` live action, the component has sent one message holding the three values.

<Example name="forms/testing/filling" no-preview />

## Asserting validation errors

`assertHasFormErrors()` asserts that each field you name shows an error, and `assertHasNoFormErrors()` that it shows none.
A field's key alone asserts any error.
A key with a value asserts that the field fails that constraint class or shows that message, such as `'email' => 'This value should not be blank.'`.
With no keys, `assertHasFormErrors()` asserts that some field shows an error and `assertHasNoFormErrors()` that none does.

The example leaves the contact form's email empty and calls `submit()`.
The email field fails its `RequiredValue` constraint, which `required()` adds, while the name and the message pass.

<Example name="forms/testing/errors" no-preview />

The errors are those of the request the test sent last.
A request that redirects leaves none, so `assertHasNoFormErrors()` passes after it and `assertHasFormErrors()` fails.

## Asserting the form's state

`assertFormSet()` asserts the value of each field you name, after the field's casts, so an enum field holds its case.
It asserts the schema named `form`, and `form:` names another.
A schema of any other name, or the form of an open action, is asserted with `assertSchemaStateSet()`, which the schemas package's [Testing](../schemas/testing.md#asserting-the-state-of-a-schema) page explains.

The example creates the `NewsletterSignup` component of [Rendering a schema in a Live Component](../live-components/schemas.md#filling-the-schema) with an email for its `mount()`.
It asserts that the form holds that email and an empty name.

<Example name="forms/testing/state" no-preview />

## Naming repeater items by position

`Repeater::fake()` makes every repeater the component builds key its items by position (`0`, `1`) instead of a random key.
A test can then name an item by its index: `'members.0.name'`.
An item that `fillForm()` writes keeps the key you give it, so only the items the repeater adds itself, its defaults among them, need it.

Call `Repeater::fake()` after `self::bootKernel()` and before `createLiveComponent()`, because a fake made before the kernel boots can be lost when the kernel builds its container.
The fake lasts until the test ends.

With the items keyed by position, `fillForm()` removes each item whose position its values leave out.
A test that changes one item therefore names every item it keeps.

The example tests a `TeamForm` component whose repeater starts with two members.

<Example name="forms/testing/team-form" no-preview />

The test asserts the name of each member by its position.

<Example name="forms/testing/repeater" no-preview />

## All testing methods

| Method | What it does |
| --- | --- |
| `fillForm()` | Writes each value into the field of that name, one request per field, in the form an action has open or the component's first schema, or the schema `form:` names |
| `assertFormSet()` | Asserts the value of each field you name, in the schema named `form` or the one `form:` names |
| `assertHasFormErrors()` | Asserts that each field you name shows an error, the constraint class or the message you give, or with no keys that some field does |
| `assertHasNoFormErrors()` | Asserts that each field you name shows no error, or not that constraint or message, or with no keys that no field does |
| `Repeater::fake()` | Keys the items of every repeater by position until the test ends |
