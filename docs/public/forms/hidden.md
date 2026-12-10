---
title: Hidden
description: A field that holds a value without showing it.
component: Sylament\Forms\Components\Hidden
---

`Hidden` is a form field that holds a value without showing one, and the forms package (`sylament/forms`) provides it.

Create one with `Hidden::make()` and the name of the state it holds.
The example holds the value `'newsletter'` in a field named `source`, and its preview shows only the submit button.
`default()` gives the field that value, as [Field features](fields.md#setting-a-default-value) explains, so the preview has one to send.
Submit the form, and your code receives `'source' => 'newsletter'`.

<Example name="forms/hidden/simple" submit />

The field draws a single `<input type="hidden">`: no label, no wrapper and no error message.
Its column in the schema's grid is hidden, so it adds no gap beside the visible fields.

| Method | What it does |
| --- | --- |
| `extraAttributes()` | Adds HTML attributes to the `<input>` itself, since the field has no wrapper, as [Field features](fields.md#adding-attributes-to-a-field) explains. |

> [!WARNING]
> A hidden field hides its value only from view.
> The value is in the page the browser receives, and the user can change what the form sends back.
> Check the value in the code that receives it before you trust it, and never hold a secret in it.
> A constraint on a `Hidden` field still blocks the submit, but its message shows nowhere, because the field draws no wrapper.
