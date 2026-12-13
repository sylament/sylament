---
title: Utility injection
description: Name the values a closure needs in its parameters, and Sylament passes them in.
---

Utility injection passes a closure the values it names in its parameters, a mechanism the support package (`sylament/support`) gives every component.

Nearly every method of a component takes a closure in place of a value, and the component calls it each time it needs the value.
Name a parameter after a value the component knows, such as `$state` or `$record`, and the closure receives that value.
The parameters can come in any order, and the closure names only the values it uses.

The example counts the characters of a title in its helper text, which follows the field's `$state` as the user types.

<Example name="support/utility-injection/state" />

Each context passes its own names, which [What each context passes](#what-each-context-passes) lists.

## Asking for a value by its type

A parameter typed with a class receives the value of that class the component knows, whatever the parameter's name.

The component itself arrives through its own class or one it extends, such as `TextInput $field`.
A form's record arrives through its class, such as `Post $post`, and so does an action's.
`Get` and `Set`, which read and write other fields, arrive through their classes too.
An action receives its table through `Table`.
A bulk action, or another action that calls `accessSelectedRecords()`, receives the query of its selected records through `QueryBuilder`, as [Bulk actions](../actions/bulk-actions.md#reading-the-selected-records) explains.

A parameter that neither its name nor its type fills receives its default value, or `null` when it is nullable, untyped or `mixed`.
A misspelled name therefore receives `null`.
Otherwise the component throws a `RuntimeException` that names the parameter, before the closure runs.

The example types the field as a `TextInput` and reads its maximum length into its helper text.

<Example name="support/utility-injection/type" />

## Getting another field's state

`$get` reads the state of another field of the form, by the field's name.

A name is read relative to the state path of the field's container.
A layout component such as a section adds nothing to that path, while a repeater item adds the repeater's name and the item's key.
Each `../` before the name removes one segment, so `$get('../../title')` reads a field beside the repeater from inside one of its items.

A path that starts with `/`, or one you pass with `isAbsolute: true`, is a full state path.
It is read from the root of the [Live Component](https://symfony.com/bundles/ux-live-component/current/index.html) that holds the form, such as `/data.title` in a form whose state path is `data`.
`statePath()` on a schema sets that path, as [Rendering a schema in a Live Component](../live-components/schemas.md#keeping-the-state-in-a-property) shows.
A path that no field owns reads the Live Component's property at that path.

Make the field you read live, as `live()` does, so that each change renders the form again and your closure runs with the new state.
[Reactive fields](../forms/reactive-fields.md) explains `live()`.
The example shows the title as the placeholder of an SEO title field, and the placeholder follows the title as the user types it.

<Example name="support/utility-injection/get" />

`$get` also reads a state as one type:

| Method | What it does |
| --- | --- |
| `string()`, `integer()`, `float()` | Reads the state cast to that type, `null` as `''`, `0` or `0.0`, and throws for an array or an object that is not `Stringable`; with `isNullable: true`, a blank state reads as `null` |
| `boolean()` | Reads the state cast to a `bool`; with `isNullable: true`, a blank state reads as `null` |
| `array()` | Reads the state as an array, `[]` when it is `null`; with `isNullable: true`, a state that is no array reads as `null` |
| `date()` | Reads the state as a `DateTimeImmutable`, parsing a string and reading `null` as the current time; with `isNullable: true`, a blank state reads as `null` |
| `enum()` | Reads the state as the case of the enum class its second argument names whose backing value it holds, `null` when no case has it, and throws for a string that is no integer on an int-backed enum; with `isNullable: true`, a blank state reads as `null` |
| `filled()`, `blank()` | Tells whether the state holds a value |
| `value()` | Reads the state as calling `$get` does, for a Twig template, which cannot call an object |
| `skipComponentsChildSchemasWhileSearching(false)` | Also searches the components nested inside the one whose closure runs, which `$get` and `$set` skip by default, reading or writing such a component's raw state instead |

## Setting another field's state

`$set` writes the state of another field of the form, by a path it reads as `$get` does.

The example copies the title into the SEO title field each time the user changes the title, through `afterStateUpdated()`, which [Reactive fields](../forms/reactive-fields.md#running-code-when-a-field-changes) explains.

<Example name="support/utility-injection/set" />

`$set` also takes a closure as the value, which it evaluates before writing the result.

Writing a field runs its own `afterStateUpdated()` closures only when you pass `shouldCallUpdatedHooks: true`.

## Using a service in a closure

A closure reaches a service of your application through the class that defines it.
Inject the service into the class's constructor, and call it through `$this` in the closure.

A closure parameter typed with a service receives it only when the service is [public](https://symfony.com/doc/current/service_container.html#public-versus-private-services).
A private service, which most of an application's services are, never reaches the closure.
When the component can tell the service exists, it throws a `LogicException` that names this route.

The example lists the reviewers a post can have from a `StaffDirectory` service, which the resource takes in its constructor, as [Resources](../panels/resources.md) explains.

<Example name="support/utility-injection/service" />

## What each context passes

Each kind of component passes its closures a set of names.
A method whose closure receives a name of its own shows that name in its section.

<UtilityInjection set="field" />

<UtilityInjection set="layout" />

<UtilityInjection set="schema" />

<UtilityInjection set="action" />

<UtilityInjection set="action-group" />

<UtilityInjection set="table" />

<UtilityInjection set="column" />

<UtilityInjection set="filter" />

<UtilityInjection set="group" />

<UtilityInjection set="summarizer" />
