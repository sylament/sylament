---
title: Testing
description: Assert the state of a Live Component's schemas in a PHPUnit test, and choose the schema the helpers test.
---

The schemas package (`sylament/schemas`) adds two methods to the tester a PHPUnit test drives a Live Component through.
`assertSchemaStateSet()` asserts the state of one of the component's schemas, and `assertSchemaExists()` that the component builds a schema of a name.
The actions package's [Testing](../actions/testing.md#creating-a-live-component-in-a-test) page explains how a test creates the tester with `createLiveComponent()`.

The example tests the `QuoteRequest` component of [Rendering a schema in a Live Component](../live-components/schemas.md#declaring-the-components-schemas).
It fills the name field with `fillForm()`, which the forms package's [Testing](../forms/testing.md#filling-a-form) page explains.
It then asserts that the contact schema holds that name and an empty email.

<Example name="schemas/testing/quote-request" no-preview />

## Asserting the state of a schema

`assertSchemaStateSet()` asserts the state of one schema of the component, from an array keyed by component key.
It compares each value with the state of the component of that key, after the component's casts, with PHPUnit's `assertEquals()`.
A hidden component counts, so a test also asserts a value the user never sees.
A closure in place of the array receives the schema's raw state and returns the array to compare.

A key that names no component of the schema reads the Live Component's own property at that path under the schema's state path.
A path the component does not hold reads as `null`.

A key with a typo, asserted as `null`, therefore passes, because `'emial' => null` names no component and no path.
Assert a value that is not `null` where you can, so a misspelled key fails.

A key that names a component fails with a message naming the key, the schema and the Live Component's class.
PHPUnit then adds its own message about the two values.
For the `feedback` key of `FeedbackForm`, the first message is `Failed asserting that a component [feedback] has the expected state in the [form] schema on the [App\Twig\Components\FeedbackForm] component.`
A key that reads a path fails with PHPUnit's message alone, such as `Failed asserting that null matches expected 'Lyon'.`

The example tests the `FeedbackForm` component of [Rendering a schema in a Live Component](../live-components/schemas.md#getting-the-state).
It fills the feedback and calls the component's `submit()` live action with `call()`, which the actions package's [Testing](../actions/testing.md#calling-a-live-action-and-setting-a-property) page explains.
It asserts the state before the call, which holds the feedback, and after it, which is empty, since `submit()` fills the schema again.

<Example name="schemas/testing/feedback-form" no-preview />

## Choosing the schema a helper tests

`schema:` names the schema `assertSchemaStateSet()` tests, and `form:` names it for the forms package's helpers.
A helper that is not given a name tests the schema of the mounted action.
`mountAction()` mounts one, as the actions package's [Testing](../actions/testing.md#mounting-an-action-without-calling-it) page explains.
With no action mounted, it tests the component's default schema.

`getDefaultTestingSchemaName()` returns that default, and a component overrides it to name another of its schemas.
Without an override, it returns the first name `schemas()` lists.
An action that has completed is no longer mounted, so the next helper that is not given a name tests the default again.

A component that hosts no schema has no default: its `schemas()` returns an empty list, or it does not implement `InteractsWithSchemas`.
A helper that is not given a name then fails with a `LogicException` unless an action is mounted.
For `PostFeedback`, its message is `The [App\Twig\Components\PostFeedback] component declares no schema to test.`

`assertFormSet()` is the exception: it tests the schema named `form` unless `form:` names another, as the forms package's [Testing](../forms/testing.md#asserting-the-forms-state) page explains.

The pages and relation managers of the panels package override `getDefaultTestingSchemaName()` with defaults of their own.

The example tests the `BillingForm` component of [Rendering a schema in a Live Component](../live-components/schemas.md#keeping-the-state-in-a-property), whose first schema is `billing`.
Without a name, the helpers test `billing`, so the example fills and asserts the second schema, `shipping`, by naming it with `form:` and `schema:`.

<Example name="schemas/testing/billing-form" no-preview />

The example tests the `PostFeedback` component of [Rendering actions in a Live Component](../live-components/actions.md#declaring-the-components-actions), which lists no schema.
It mounts the `report` action, so `fillForm()` and `assertSchemaStateSet()` test the form of its modal, with no name.

<Example name="schemas/testing/post-feedback" no-preview />

The example shows `DeliveryForm`, a component with a billing schema and a shipping schema whose city defaults to `'Lyon'`, and whose `getDefaultTestingSchemaName()` returns `shipping`.

<Example name="schemas/testing/delivery-form" no-preview />

The test asserts that city without naming a schema, which tests the default.

<Example name="schemas/testing/delivery-form-default" no-preview />

## All testing methods

| Method | What it does |
| --- | --- |
| `assertSchemaStateSet()` | Asserts the state of the schema `schema:` names, else the mounted action's or the default, from an array keyed by component key or a closure |
| `getDefaultTestingSchemaName()` | Returns the schema the helpers test when a call names none and no action is mounted: the first `schemas()` lists, unless your component overrides it |
| `assertSchemaExists()` | Asserts that the component builds a schema of the name you pass, which `assertSchemaStateSet()` checks first |
