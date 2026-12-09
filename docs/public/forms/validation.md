---
title: Validation
description: The constraints a form field checks on your server, such as a required value, a length, a number range or a count of items.
---

Each form field turns the rules its methods set into constraints of Symfony's validator, which Symfony's [Validation](https://symfony.com/doc/current/validation.html) describes.

Your server checks the constraints when the form is submitted.
The form shows each violation beneath its field, in the message of the constraint that failed.

## Common constraints

Every field takes these constraints.

### Requiring a value

Every field takes `required()`, which marks its label with an asterisk.

Every field but `Checkbox` and `Toggle` then rejects an empty value, and text of only spaces counts as empty.

On a form bound to an entity, those fields are required without `required()` when their property does not accept `null`.
`required(false)` makes such a field optional again.

The full name is required, and submitting the preview empty shows "This value should not be blank." beneath the field.

<Example name="forms/validation/required" submit />

In an application, the browser stops the submit of an empty text input before it reaches your server, because the input carries the `required` attribute.

`markAsRequired()` shows the asterisk without a constraint on your server, for a value your own code checks.
It also sets the `required` attribute on an input that takes it, such as a text input or a native select.

`markAsRequired(false)` drops both from a `required()` field, whose value your server still requires.

The company field shows the asterisk, but your server checks nothing, so submitting the preview empty shows no message and your code receives `null`.

<Example name="forms/validation/marked-as-required" submit />

In an application, the browser still stops the submit of the empty input, because the input carries the `required` attribute.

## Limiting the length

`TextInput` and `Textarea` take `minLength()` and `maxLength()`, which limit the number of characters the value holds, and `length()`, which requires an exact number.

The browser receives the matching `minlength` and `maxlength` attributes, and stops the user typing past the maximum.

Your server counts the characters of the submitted value.

The username must hold 3 to 20 characters, and submitting the preview with one or two shows a message beneath the field.

<Example name="forms/validation/length" submit />

## Limiting the value

`TextInput` takes `minValue()` and `maxValue()`, which set the smallest and the largest number the field accepts.

The browser receives them as the `min` and `max` attributes.

Your server compares the submitted value with both bounds.

Use them on a field marked `numeric()` or `integer()`, because other text is compared character by character.

The quantity must lie between 1 and 20, and a value outside the bounds shows a message beneath the field when the form is submitted.

<Example name="forms/validation/value-bounds" submit />

## Limiting the number of items

`CheckboxList`, `Repeater` and `Select` take `minItems()` and `maxItems()`, which set the fewest and the most items the field accepts.

A `Select` counts its options only with `multiple()`, and its dropdown control refuses a choice past the maximum.

Your server counts the items of the submitted list.

The tags field accepts two or three tags, and submitting the preview with one shows a message beneath the field.

<Example name="forms/validation/item-limits" submit />

## Validating each value

`CheckboxList`, `FileUpload`, `Select`, `TagsInput` and `ToggleButtons` take `nestedRecursiveConstraint()`, which adds a Symfony constraint that each value of the field's list must satisfy.
`nestedRecursiveConstraints()` adds several.

A value that fails shows the constraint's message beneath the field.

Each keyword holds at most 20 characters, and submitting the preview with a longer one shows a message beneath the field.

<Example name="forms/validation/each-value" submit />
