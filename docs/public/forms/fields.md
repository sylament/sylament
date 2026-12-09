---
title: Field features
description: Labels, placeholders, hints, default values, hiding, live updates, affixes, read-only fields, trimming and the other features form fields share.
---

Every form field shares a set of features, such as a label, helper text, a default value and hiding.
Several fields share others, such as affixes and a read-only mode.

## Common features

Every field has these features, unless a feature names the fields it leaves out.

### Labeling a field

Every field except `Hidden` shows a label, which it takes from its name: `first_name` is labeled "First name".

`label()` sets the text yourself.

The example shows a first-name field labeled from its name and an email field labeled "Work email".

<Example name="forms/fields/label" />

`hiddenLabel()` hides the label from view while screen readers still announce it.
The search field shows only its placeholder.

<Example name="forms/fields/hidden-label" />

| Method | What it does |
| --- | --- |
| `translateLabel()` | Translates the label through your translator, with the label as the message key. |

### Adding a placeholder

Every field takes `placeholder()`, which sets the text a field shows while it holds no value.
A `TextInput`, a `Textarea`, a `Select`, a `TagsInput` and the drop area of a `FileUpload` show it.

The example shows an email field whose empty input reads "name@example.com".

<Example name="forms/fields/placeholder" />

### Adding helper text

Every field except `Hidden` takes `helperText()`, which places a line of help beneath it, and screen readers announce the line with the field.
The example shows a username field with a line that names the characters it accepts.

<Example name="forms/fields/helper-text" />

### Adding a hint

Every field except `Hidden` takes `hint()`, which places a short note at the end of its label.

`hintIcon()` adds an icon with an optional tooltip beside the note.
`hintIconTooltip()` sets the icon's tooltip on its own, which `hintIcon()` also takes as its second argument.

`hintColor()` colors the note and the icon.

`hintAction()` adds an action beside them, such as a link to your help pages, and `hintActions()` adds several.

The example shows an API key field with a note in the warning color, an icon with a tooltip and a link to a guide.

<Example name="forms/fields/hint" />

### Setting a default value

`default()` gives any field a value when the form is filled without a record, such as a form that creates one.
The user can change the value, and the form validates and saves it like a value the user entered.

The example opens with a quantity of 1 and the currency "Euro".
Submit it unchanged, and your code receives `1` and `'eur'`.

<Example name="forms/fields/default" submit />

### Disabling a field

`disabled()` stops the user from changing any field, and leaves the field's value out of what the form saves.

Your server still checks the field's constraints, so a required disabled field needs a value.

You can read the invoice number, which `default()` fills only for the preview, but not change it, and you can type a customer reference.
Submit the form, and your code receives the customer reference without the invoice number.

<Example name="forms/fields/disabled" submit />

| Method | What it does |
| --- | --- |
| `disabledOn()` | Disables the field only when the form creates, edits or views a record, as you name it: `'create'`, `'edit'` or `'view'`. |

### Making a field live

`live()` sends any field's value to your server as soon as the user changes it, and the form renders again with the new value.
Make a field live when another field depends on it, such as a field whose options or visibility follow its value.

On a text input, `live(onBlur: true)` waits until the user leaves the field, and `live(debounce: 500)` until the user stops typing for 500 milliseconds.

The example shows a city field whose options follow the country you choose.

<Example name="forms/fields/live" />

| Method | What it does |
| --- | --- |
| `debounce()` | Makes the field live, sending its value once the user stops typing for the milliseconds you pass, 500 by default. |

### Hiding a field

`hidden()` removes any field from the form while its condition holds, and `visible()` shows a field only while its condition holds.

A hidden field is neither rendered, saved nor validated, so a required field the user cannot see never blocks the submit.

The field the condition reads must be live, or the form shows the change only with the next request.

The example shows a gift message field that appears when you switch the gift toggle on.
Submit with the toggle off, and your code receives `'is_gift' => false` and no gift message.

<Example name="forms/fields/hidden" submit />

| Method | What it does |
| --- | --- |
| `hiddenOn()` | Hides the field only when the form creates, edits or views a record, as you name it. |
| `visibleOn()` | Shows the field only when the form creates, edits or views a record, as you name it. |

### Adding content around a field

Every field except `Hidden` has slots for content around its label and its input.

`aboveLabel()`, `belowLabel()`, `beforeLabel()` and `afterLabel()` place content around the label, and `aboveContent()`, `belowContent()`, `beforeContent()` and `afterContent()` around the input.

A second call to a slot replaces its content, so `afterLabel()` replaces the hint, and the later of `helperText()` and `belowContent()` replaces the other.

The example shows a handle field with a line of help beneath its label and an "@" before its input.

<Example name="forms/fields/content" />

`aboveErrorMessage()` and `belowErrorMessage()` place content around the field's validation messages, and show it only while the field has an error.
Submitting the preview with "123" as the VAT number shows the message and, beneath it, a line on where to find the number.

<Example name="forms/fields/error-content" submit />

| Method | What it does |
| --- | --- |
| `extraFieldWrapperAttributes()` | Adds HTML attributes to the element that wraps a field, its label and its messages, on every field except `Hidden`. |

### Focusing a field on load

Every field except `FileUpload`, `Hidden`, `KeyValue` and `Repeater` takes `autofocus()`, which focuses its input when the page loads, so the user can type at once.

Give it to one field per page, because the browser focuses only the first that asks.

The example focuses the title field when the page loads.

<Example name="forms/fields/autofocus" no-preview />

### Casting the value to an enum

`enum()` gives any field a backed enum, so your code reads and writes the field's value as an enum case.
The browser receives the case's backing value.

A field with options lists the enum's cases when you give it no `options()`.

The status field lists the three cases of an `OrderStatus` enum, "Pending", "Shipped" and "Delivered", and starts on "Pending", set as the case `OrderStatus::Pending`.
Submit it, and your code receives the case `OrderStatus::Pending`, not the string `'pending'`.

<Example name="forms/fields/enum" submit />

## Adding affixes

`DatePicker`, `DateTimePicker`, `Select`, `TagsInput`, `TextInput` and `TimePicker` take `prefix()` and `suffix()`, which place text at the start and the end of the input.

`prefixIcon()` and `suffixIcon()` place an icon there, and `prefixIconColor()` and `suffixIconColor()` color it.

Each affix sits in a box of its own beside the input.

The example shows a price field with "€" before it and "per unit" after it.
Its email field has an envelope icon in the primary color.

<Example name="forms/fields/affixes" />

`inlinePrefix()` places the prefix inside the input's border, and `inlineSuffix()` the suffix, as the `isInline` argument of `prefix()`, `prefixIcon()` and `prefixAction()` does.

Call it after those methods on its side, which each reset it.

The domain field shows "https://" inside its input.

<Example name="forms/fields/inline-affix" />

`prefixAction()` places an action as an icon button at the start of the input, and `suffixAction()` at its end.
`prefixActions()` and `suffixActions()` place several.

The website field has a button before its input that opens example.com in a new tab.

<Example name="forms/fields/affix-action" />

## Making a field read-only

`DatePicker`, `DateTimePicker`, `Textarea`, `TextInput` and `TimePicker` take `readOnly()`, which shows the value and stops the user from changing it.

A read-only field is still saved, unlike a disabled one.

The example shows an order number, which `default()` fills only for the preview, that you can select and cannot edit.
Submit the form, and your code still receives `'SY-2041'`.

<Example name="forms/fields/read-only" submit />

| Method | What it does |
| --- | --- |
| `readOnlyOn()` | Makes the field read-only only when the form creates, edits or views a record, as you name it. |

> [!WARNING]
> The `readonly` attribute holds back only the browser.
> A crafted request can still change a read-only field's value, and your code then receives the changed value.
> Check on your server any value that must never change.

## Trimming the value

`TagsInput`, `Textarea` and `TextInput` take `trim()`, which removes the whitespace around the value, and `stripCharacters()`, which removes the characters you pass from anywhere in it.

Both act on your server, before the value is validated and saved.

The example checks each value with `regex()` once the spaces are removed.
Submit `ada_l` with spaces around it as the username and `811 01` as the postcode, and your code receives `'ada_l'` and `'81101'`.

<Example name="forms/fields/trimming" submit />

## Suggesting values

`DatePicker`, `DateTimePicker`, `TextInput` and `TimePicker` take `datalist()`, which suggests the values you pass as the user types.
The user can still enter any other value.

`Textarea` and `TextInput` take `autocomplete()`, which tells the browser what the field holds, such as `given-name`, so it can offer a value the user saved.
`autocomplete(false)` asks the browser to offer none.

The example shows a city field that suggests four cities, and a first-name field your browser can fill in.

<Example name="forms/fields/suggestions" />

## Setting the step

`DatePicker`, `DateTimePicker`, `TextInput` and `TimePicker` take `step()`, which sets the interval between the values the browser accepts.

On a number, the step is the increment of the input's arrows, and on a time, a number of seconds.

Call `step()` after `numeric()` or `integer()`, which set a step of their own.

Only the browser checks the step, so check the value on your server when it matters.

The example shows a rating field whose arrows move by 0.5.

<Example name="forms/fields/step" />

## Adding attributes to the input

Every Sylament field except `Hidden`, `KeyValue`, `Repeater` and `ViewField` takes `extraInputAttributes()`, which adds HTML attributes to its input.

The attributes win over those the field sets itself, and a second call replaces the first unless you pass `merge: true`.

A `Select` that uses the dropdown control keeps the attributes on its hidden `<select>` element.

The example shows a license key field in which the browser marks no spelling mistakes.

<Example name="forms/fields/input-attributes" />
