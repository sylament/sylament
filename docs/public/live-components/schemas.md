---
title: Rendering a schema in a Live Component
description: Render a schema of form fields and layout components in a Live Component of your own, outside a panel.
---

A Live Component of your own can render a schema from the schemas package (`sylament/schemas`), so a form sits in your pages without a panel.
A schema, `Sylament\Schemas\Schema`, holds the form fields and layout components a form renders.

Mark the class with `#[AsLiveComponent]`, give it Symfony UX's `DefaultActionTrait`, implement `InteractsWithSchemas` and use the `HasSchemas` trait, which supplies every method of the interface.
[Live Components](https://symfony.com/bundles/ux-live-component/current/index.html) explains the rest of the component.
The example is a contact form whose `submit()` action checks the three fields and hands their values to a `ContactInbox` service.

<Example name="live-components/schemas/component" no-preview />

## Declaring the component's schemas

`schemas()` lists the names of the component's schemas, and the method of each name builds that schema with `components()`.
The method is `<name>()`, such as `contact()` for `contact`, or `<name>Schema()`, such as `contactSchema()`, when the component has no method of the bare name.
It receives an empty schema and returns it with its components.

`schemas()` returns `['schema']` unless you override it.
A component with no `schema()` or `schemaSchema()` method must override `schemas()`, or its first render throws a `RuntimeException`.

List every schema the component renders.
The component builds each listed schema on every request, which runs the `afterStateUpdated()` hooks of the fields whose value changed, as [Reactive fields](../forms/reactive-fields.md#running-code-when-a-field-changes) explains.
It also checks a schema that failed validation again, so each message clears as the user fixes its field.
A schema the list leaves out gets neither.

A schema that holds an action needs the component to host actions as well, as [Rendering actions in a Live Component](actions.md) explains.
Implement `InteractsWithActions` and use the `HasActions` trait, both from `sylament/actions`.

`getSchema()` returns the schema of a name, in `mount()` or an action, and builds it once per request.
The example holds a contact schema and a project schema, each with its own property, and `submit()` merges their states.

<Example name="live-components/schemas/declaring" no-preview />

| Method | What it does |
| --- | --- |
| `operation()` | Sets the operation the schema runs under, a string such as `Operation::Edit->value`. The `disabledOn()` and `hiddenOn()` of its fields read it, as [Field features](../forms/fields.md#disabling-a-field) explains. |
| `disabled()` | Disables every component of the schema. `getState()` on a disabled schema still checks the constraints but returns an empty array. |
| `rootHeadingLevel()` | Sets the HTML level of the schema's top headings, `2` by default. A heading inside a section takes the next level, and past `6` renders a `<p>`. |
| `modifyActionsUsing()` | Takes a closure that receives each `Action` placed directly in the schema's `components()` and changes it. `modifyActionGroupsUsing()` does the same for an `ActionGroup`, which [Action group](../actions/action-group.md) explains. |
| `Schema::make()` | Makes an empty schema bound to the Live Component you pass. The method of a name already receives one made for its component. |

## Keeping the state in a property

`statePath()` on a schema keeps its fields' values in a property of the component.
The property must be a public array marked `#[LiveProp(writable: true)]`, because the browser writes each value the user types into it.

A path with a dot, such as `data.billing`, keeps the values under a key of the property, so several schemas share one property.
`getState()` of a schema returns only its own part.
`statePath()` on a layout component nests the fields inside it further, as [Field lifecycle](../forms/field-lifecycle.md#nesting-the-state-under-a-key) explains.
The example keeps a billing schema and a shipping schema in one `$data` property.

<Example name="live-components/schemas/state" no-preview />

## Rendering the schema in the template

`sy_render_schema()` renders the schema of the name you pass in the component's template, and the schema named `schema` when you pass none.
The template of `App\Twig\Components\ContactForm` is `templates/components/ContactForm.html.twig`, by Symfony UX's convention.

The `<form>` element is the component's root, so it prints `attributes`, which Symfony UX requires on a Live Component's root element.
`live_action()` calls the `submit()` action when the user clicks "Send", and its `:prevent` option stops the browser from submitting the form itself.
The browser checks what it knows, such as a required field, before it sends the form, and your server then checks every constraint again.
The example renders the contact form's `form` schema followed by a "Send" button.

<Example name="live-components/schemas/template" no-preview />

Render the component in any template of your application with `<twig:ContactForm />`.

The page needs Sylament's stylesheet and JavaScript, as [Installation](../getting-started/installation.md#installing-sylament-without-a-panel) shows.
`sylament_styles()` links the stylesheet, as [Themes](../styling/themes.md#linking-sylaments-styles-outside-a-panel) explains.

Call `sy_render_schema()` outside the body of a `<twig:>` tag.
Inside the body, `this` is the tag's component and not yours, so the function throws a `RuntimeException`.
Capture the schema into a variable before the tag and print the variable in the body.
The example draws a Contact us button that opens a modal holding the captured schema, whose Send button calls `submit()`, as [Modal](../support/modal.md#submitting-a-form-in-the-modal) explains.

<Example name="live-components/schemas/template-in-tag" no-preview />

## Filling the schema

`fill()` on a schema writes its starting state, and a component calls it in `mount()`, which runs once.
Without it, the property has no key for a field, and the browser cannot write the first value the user types.
Calling it again replaces what the user typed.

`fill()` without an argument applies each field's `default()`, as [Field features](../forms/fields.md#setting-a-default-value) explains.
An array sets the state and applies no `default()`, so a field the array lacks starts as `null`.
A record fills the fields from it, as [binding the schema to a record](#binding-the-schema-to-a-record) shows.
The example fills the email field from the address the page passes to the component, and leaves the name empty.

<Example name="live-components/schemas/fill" no-preview />

| Method | What it does |
| --- | --- |
| `$this->fill()` | Fills the schema named `schema`. Call `getSchema('form')->fill()` for a schema of another name. |
| `dispatchClientSideStateReset()` | Call it after you fill the schema again to start over. It returns the schema's tabs and wizard to the tab and step they start on, and focuses its first visible `autofocus` field. |

## Getting the state

`getState()` on a schema checks its fields' constraints and returns its dehydrated state, the values your code receives.
[Field lifecycle](../forms/field-lifecycle.md) explains how a field changes them.
The state holds each field's value under its name, without the schema's state path around it.
It holds only the values of the fields your schema declares, so a value the browser writes under any other key never reaches your code.

When a constraint fails, `getState()` throws `Sylament\Schemas\Exceptions\ValidationException`, so the code after the call does not run.
The component renders again with each message beneath its field.
After a valid state, the example hands it to the inbox, fills the schema again and calls `dispatchClientSideStateReset()`, so the form starts over.

<Example name="live-components/schemas/submit" no-preview />

> [!WARNING]
> Every action of a Live Component, `submit()` included, is a request to the live route under `/_components`.
> An `access_control` rule on your page's path does not cover it.
> A rule on `/_components` covers every Live Component of your own that keeps that route.
> A component inside the pages of a panel opts into the panel's live route to fall under its page's rule, as [Installation](../getting-started/installation.md#opening-your-own-live-components-to-the-panels-rules) explains.
> Add `#[IsGranted]`, which Symfony's [Security](https://symfony.com/doc/current/security.html) explains, to the class or the action of a component that only some users may use.

| Method | What it does |
| --- | --- |
| `validate()` | Checks the constraints and, on a violation, throws `ValidationException` as `getState()` does. |

## Binding the schema to a record

`record()` on a schema binds it to the record the form edits, or to the name of a class whose new instance the form creates.
`fill($record)` fills the fields from it, and `getData()` checks the constraints, writes the state onto the record and returns it.
A layout component can bind the fields inside it to another record, as [Component features](../schemas/components.md#binding-a-component-to-another-record) explains.

Call `record()` in the method that builds the schema, which runs on every request.
`fill($record)` does not bind the record, so an edit component writes both.
`fill($record)` reads the paths of the schema's fields from the record, and applies no `default()`.

`getData()` then checks the constraints of the record's class, such as `#[Assert\NotBlank]` on a property, and throws `ValidationException` when one fails.
The record already holds the values by then, so flush it only after `getData()` returns.
It persists and flushes nothing, so your code persists a new record and flushes.
Pass `getData()` an array to map it as it is, when your code has already validated and changed the state.
The example edits a post: `fill()` loads its title and status, and `save()` writes them back and flushes.

<Example name="live-components/schemas/record" no-preview />

With the name of a class, `getData()` builds the record with `new`, and refuses a class whose constructor requires arguments.
[Saving relationships](../forms/saving-relationships.md) explains how to save a related record with it.

| Method | What it does |
| --- | --- |
| `validateRecordKey()` | Checks, in `getData()`, that a new record's key field is not blank and that no other record holds its key. The check is on by default, and `validateRecordKey(false)` turns it off. |
| `getStateFromRecord()` | Returns what `fill($record)` would write, as an array, so your code can change it before it calls `fill()` with the array. |
