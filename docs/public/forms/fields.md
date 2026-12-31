---
title: Field features
description: The features every form field has, and those several fields share.
---

Every form field shares features such as a label, helper text, a default value and hiding.
Several fields share others, such as affixes and a read-only mode.

## Common features

Every field has these features, `ViewField` included, except that `Hidden` draws only its input, so it shows no label or content around it.

### Labeling a field

`label()` sets the text a field shows as its label.
A field without one takes its label from its name, so `first_name` is labeled "First name".
The example shows a first-name field labeled from its name and an email field labeled "Work email".

<Example name="forms/fields/label" />

`hiddenLabel()` removes the label from view, and screen readers still announce it.
The example shows a search field with no visible label, which the user reads from its placeholder.

<Example name="forms/fields/hidden-label" />

| Method | What it does |
| --- | --- |
| `translateLabel()` | Translates the label you give, or the one taken from the name, as a key of the `messages` domain, as [Text](../support/text.md#translating-a-text) explains. |

### Placing the label beside the field

`inlineLabel()` places a field's label in a column beside the field, on a screen at least 640px wide, and above it on a narrower one.
Call it on a schema or on a layout component to place the labels of every field inside it, at any depth, and `inlineLabel(false)` on a field or a layout component inside keeps the labels there above.
A `Checkbox` or a `Toggle` then draws its control in the field's column rather than beside its label, whatever `inline()` says.
The fields in a `FusedGroup` show no labels, so only the group's label moves.
The fields of a `Repeater`'s items keep their labels above them, unless you call `inlineLabel()` on a field or a layout component of the item.
The example places the labels of a name and an email field beside them, and keeps the label of the bio field above it.

<Example name="forms/fields/inline-label" />

<UtilityInjection set="field" />

### Adding a placeholder

`placeholder()` sets the text that `TextInput`, `Textarea`, `Select` and `TagsInput` show while their input is empty, and that `FileUpload` shows in its drop area.
The example shows an email field whose empty input reads "name@example.com".

<Example name="forms/fields/placeholder" />

### Adding helper text

`helperText()` places a line of help beneath a field, and screen readers announce the line with the field.
The example shows a username field with a line that names the characters it accepts.

<Example name="forms/fields/helper-text" />

### Adding a hint

`hint()` places a short note at the end of a field's label.
`hintColor()` colors the note and the hint icon with a color name, as [Colors](../styling/colors.md#what-a-color-can-be) describes.
The example shows an API key field with a note in the warning color.

<Example name="forms/fields/hint" />

`hintIcon()` places an icon there, named as [Icons](../styling/icons.md#naming-an-icon) describes, and takes the icon's tooltip as its second argument, which `hintIconTooltip()` sets on its own.
The example shows an information icon whose tooltip tells the user what to do when the key is lost.

<Example name="forms/fields/hint-icon" />

`hintAction()` places an action there, such as a link to your help pages, and `hintActions()` places several, each built as [Action features](../actions/actions.md) explains.
The example shows a link to a guide.

<Example name="forms/fields/hint-action" />

### Setting a default value

`default()` gives a field a value when the form is filled without a record, such as a form that creates one.
The user can change the value, and the form validates and saves it like a value the user entered.
The example opens with a quantity of 1 and the currency "Euro".
Submit it unchanged, and your code receives `1` and `'eur'`.

<Example name="forms/fields/default" submit />

### Disabling a field

`disabled()` stops the user from changing a field and leaves the field's value out of the state your code receives.
The form still validates the field, so a required disabled field needs a value.
[Field lifecycle](field-lifecycle.md#leaving-a-field-out-of-the-dehydrated-state) explains how to leave a field out of that state or keep it.
The user can read the invoice number, which `default()` fills only for the preview, but not change it, and can type a customer reference.
Submit the form, and your code receives the customer reference without the invoice number.

<Example name="forms/fields/disabled" submit />

| Method | What it does |
| --- | --- |
| `disabledOn()` | Disables the field only on the operation you pass, `Operation::Create`, `Operation::Edit` or `Operation::View`. |

### Hiding a field

`hidden()` removes a field from the form while its condition holds, and `visible()` shows a field only while its condition holds.
A hidden field is neither validated nor in the state your code receives, so a required field the user cannot see never blocks the submit.
`dehydratedWhenHidden()` keeps it in both, as [Field lifecycle](field-lifecycle.md#keeping-a-hidden-fields-state) explains.
The form shows the change at once only when the field the condition reads is live, as `live()` makes it and [Reactive fields](reactive-fields.md) explains.
Otherwise it shows the change with the next request.
The example shows a gift message field that appears while the gift toggle is on.
Submit with the toggle off, and your code receives `'is_gift' => false` and no gift message.

<Example name="forms/fields/hidden" submit />

<UtilityInjection set="field" />

| Method | What it does |
| --- | --- |
| `hiddenOn()` | Hides the field only on the operation you pass, as `disabledOn()` takes it. |
| `visibleOn()` | Shows the field only on the operation you pass, as `disabledOn()` takes it. |

### Adding content around a field

A field has a slot for content before, after, above and below its label, and the same four around its input.

`aboveLabel()`, `belowLabel()`, `beforeLabel()` and `afterLabel()` fill the slots around the label, and `aboveContent()`, `belowContent()`, `beforeContent()` and `afterContent()` the slots around the input.
Each also takes a schema component or an action in place of text.

A second call to a slot replaces its content, so `afterLabel()` replaces the hint, and the later of `helperText()` and `belowContent()` replaces the other.
The example shows a handle field with a line of help beneath its label and an "@" before its input.

<Example name="forms/fields/content" />

`aboveErrorMessage()` and `belowErrorMessage()` fill the slots around the field's validation messages, and show their content only while the field has an error.
Submit the preview with "123" as the VAT number.
The field shows its message and, beneath it, a line on where to find the number.

<Example name="forms/fields/error-content" submit />

`Schema::start()`, `Schema::center()`, `Schema::end()` and `Schema::between()` take a slot's content as a list and align it in the slot.
The first three place it at the start, in the center or at the end, and `Schema::between()` spreads it to both ends.
`afterLabel()` places its content at the end of its slot, and `Schema::start()` moves it beside the label.
The example shows a bio field with a line of help at the start of the slot beneath its input and its length limit at the end.

<Example name="forms/fields/aligned-content" />

### Focusing a field on load

`autofocus()` focuses a field's input when the page loads, so the user can type at once, on every field but `FileUpload`, `Hidden`, `KeyValue` and `Repeater`.

Give it to one field per page, because the browser focuses only the first that asks.
The example focuses the title field when the page loads.

<Example name="forms/fields/autofocus" no-preview />

### Casting the value to an enum

`enum()` gives a field a backed enum, so your code reads and writes the field's value as an enum case.
The browser receives the case's backing value.
A field with options lists the enum's cases when you give it no `options()`, as [Select](select.md#taking-the-options-from-an-enum) explains.
The status field lists the three cases of an `OrderStatus` enum, "Pending", "Shipped" and "Delivered".
It starts on "Pending", which `default()` sets as the case `OrderStatus::Pending`.
Submit it, and your code receives the case `OrderStatus::Pending`, not the string `'pending'`.

<Example name="forms/fields/enum" submit />

[Enums](../support/enums.md) explains how to give the cases labels, colors and icons.

### Adding attributes to a field

`extraAttributes()` adds HTML attributes to the element that wraps a field, or to the input of a `Hidden` field, which has no wrapper.
A second call replaces the first unless you pass `merge: true`.
The example narrows the wrapper of a postcode field with a `style` attribute.

<Example name="forms/fields/extra-attributes" />

| Method | What it does |
| --- | --- |
| `extraFieldWrapperAttributes()` | Adds HTML attributes to the same wrapper element, and loses to `extraAttributes()` when both set one attribute; takes `merge: true` as `extraAttributes()` does. |
| `id()` | Sets the `id` of the field's input and the `for` of its label, which otherwise follow the field's key. |
| `key()` | Sets the key that identifies the field, its state path by default. |

### Binding a field to another record

`record()` gives a field a record of its own in place of the form's.
The field's closures receive that record as `$record`, or `null` when you pass a class name.
`unique()` and `exists()` that name no entity, which [Validation](validation.md#checking-the-database) explains, take it from the record's class.
That class is the one of an entity or an object, or the class name you pass.
The example checks the author's email against the `Author` entity, though the form binds no record.
Submit `ada@example.com`, the email of a seeded author, and the field shows an error.
Submit another address, and your code receives it.

<Example name="forms/fields/record" submit />

The preview binds its form to no record, so the field's own binding supplies the class.

## Adding affixes

`DatePicker`, `DateTimePicker`, `Select`, `TagsInput`, `TextInput` and `TimePicker` take `prefix()` and `suffix()`, which place text at the start and the end of the input.

`prefixIcon()` and `suffixIcon()` place an icon there, and `prefixIconColor()` and `suffixIconColor()` color it.

The prefix and the suffix each sit in a box of their own beside the input.
The box holds the side's text, icon and actions, as [Input wrapper](../support/input-wrapper.md) draws it.
The example shows a price field with "€" before it and "per unit" after it.
Its email field has an envelope icon in the primary color.

<Example name="forms/fields/affixes" />

`inlinePrefix()` drops the line between the prefix and the input, and `inlineSuffix()` the line before the suffix.
The `isInline` argument of `prefix()`, `prefixIcon()` and `prefixAction()` does the same.

Call `inlinePrefix()` or `inlineSuffix()` after those methods, and `inlineSuffix()` after a text input's [`revealable()`](text-input.md#hiding-a-password) and [`copyable()`](text-input.md#copying-the-value), since each resets it.
The domain field shows "https://" beside the text the user types, with no line between them.

<Example name="forms/fields/inline-affix" />

`prefixAction()` places an action as an icon button at the start of the input, and `suffixAction()` at its end.
`prefixActions()` and `suffixActions()` place several, and each call adds to the actions of the calls before it.
The website field has a button before its input that opens example.com in a new tab.

<Example name="forms/fields/affix-action" />

## Making a field read-only

`DatePicker`, `DateTimePicker`, `Textarea`, `TextInput` and `TimePicker` take `readOnly()`, which shows the value and stops the user from changing it.

A read-only field is still saved, unlike a disabled one.
The example shows an order number, which `default()` fills only for the preview, that the user can select and cannot edit.
Submit the form, and your code still receives `'SY-2041'`.

<Example name="forms/fields/read-only" submit />

> [!WARNING]
> The `readonly` attribute holds back only the browser.
> A crafted request can still change a read-only field's value, and your code then receives the changed value.
> Check on your server any value that must never change.

| Method | What it does |
| --- | --- |
| `readOnlyOn()` | Makes the field read-only only on the operation you pass, as `disabledOn()` takes it. |

## Trimming the value

`TagsInput`, `Textarea` and `TextInput` take `trim()`, which removes the whitespace around the value, and `stripCharacters()`, which removes the characters you pass from anywhere in it.

Both act on your server before the value is validated, and `TagsInput` applies them to each tag.
The example checks each value with [`regex()`](validation.md#matching-a-regex) once the spaces are removed.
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

`numeric()` and `integer()` set a step of their own, as [Text input](text-input.md#choosing-the-kind-of-input) explains, so call `step()` after them.

Only the browser checks the step, so add `multipleOf()` when your server must check it too, as [Validation](validation.md#restricting-the-allowed-values) explains.
The example shows a rating field whose arrows move by 0.5.

<Example name="forms/fields/step" />

## Adding attributes to the input

Every Sylament field except `Hidden`, `KeyValue`, `Repeater` and `ViewField` takes `extraInputAttributes()`, which adds HTML attributes to its input.

The attributes win over those the field sets itself, except that a `class` or `style` adds to the field's own.
A second call replaces the first unless you pass `merge: true`.

A `Select` that uses the JavaScript control keeps the attributes on its hidden `<select>` element.
The example shows a license key field in which the browser marks no spelling mistakes.

<Example name="forms/fields/input-attributes" />

## Timing the reorder animation

`KeyValue`, `Repeater` and `TagsInput` take `reorderAnimationDuration()`, which sets in milliseconds how long the items move when the user reorders them.
The default is 300, and 100 on a `TagsInput`.
The example makes the tags of a keywords field, which `default()` fills only for the preview, take a second to move.
Drag a tag to a new place, and the others slide aside slowly.

<Example name="forms/fields/reorder-animation" />
