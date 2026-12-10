---
title: Checkbox
description: A field the user checks to say yes.
component: Sylament\Forms\Components\Checkbox
---

`Checkbox` is a form field that holds a boolean, and the forms package (`sylament/forms`) provides it.

Create one with `Checkbox::make()` and the name of the state it holds.
The state is `true` while the box is checked and `false` otherwise, and a new checkbox starts unchecked.
The example shows a checkbox labeled "Newsletter", taken from its name.
Submit it checked, and your code receives `true`.
Submit it unchecked, and your code receives `false`.

<Example name="forms/checkbox/simple" submit />

## Requiring the checkbox to be checked

`required()` requires the user to check the box.
It marks the label with an asterisk and sets the native `required` attribute on the input.
Your server checks Symfony's `NotBlank` constraint, which rejects an unchecked box.
The example shows a checkbox for the terms of service, marked with an asterisk.
Submit it unchecked, and the preview shows "This value should not be blank." beneath it.

<Example name="forms/checkbox/required" submit />

A resource's create and edit pages draw a `<form>` element, so the browser stops the submit of an unchecked box there.
The preview has no `<form>` element, so its submit reaches your server.

`accepted()` is the other way to require the box, as [Validation](validation.md#requiring-acceptance) explains.

A checkbox bound to a record whose property does not accept `null` stays optional until you call `required()`.

| Method | What it does |
| --- | --- |
| `fixIndistinctState()` | Inside a repeater, unchecks the box in the other items when the user checks it in one, as [Repeater](repeater.md#keeping-each-value-distinct-across-items) explains |

## Placing the checkbox inline

`inline()` places the box beside the text of its label, which is how a checkbox sits by default.
`inline(false)` places the box beneath the label instead.
The example shows the "Newsletter" checkbox beside its label and the "Digest" checkbox beneath its label.

<Example name="forms/checkbox/inline" />
