---
title: Text input
description: A single-line field for text, email addresses, URLs and passwords.
---

`TextInput` is a single-line form field for text, email addresses, URLs, phone numbers and passwords, and the forms package (`sylament/forms`) provides it.
Create one with `TextInput::make()` and the name of the state it holds.
The example shows a required full-name field with a placeholder, and an email field with an envelope icon and a line of help beneath it.

<Example name="forms/text-input/simple" />

## Labeling the field

`label()` sets the text that names the field.
Without a label, the field shows its name in a readable form: `email` is labeled "Email".
`placeholder()` shows a hint inside the empty field, and `helperText()` a line of help beneath it.

## Choosing the kind of input

`email()`, `url()`, `tel()`, `numeric()` and `integer()` set the input's type, so the browser offers a fitting keyboard.
Each also adds the matching validation constraint, which your server checks.

## Validating the value

`required()` marks the label with an asterisk and rejects an empty value.
`minLength()` and `maxLength()` limit the length of the text, and the browser receives the matching `minlength` and `maxlength` attributes.
Your server checks the constraints when the form is validated.
The full name must hold 3 to 100 characters, and submitting the preview empty or with fewer than 3 shows a message beneath the field.

<Example name="forms/text-input/validated" submit />

## Limiting the value

`minValue()` and `maxValue()` set the smallest and the largest number the field accepts, and the browser receives them as the `min` and `max` attributes.
Your server compares the submitted value with both bounds when the form is validated.
Use them on a field marked `numeric()` or `integer()`, because other text is compared character by character.
The quantity must lie between 1 and 20, and a value outside the bounds shows a message beneath the field when the form is submitted.

<Example name="forms/text-input/value-bounds" submit />

## Hiding a password

`password()` hides what the user types.
`revealable()` adds a button that shows the password and hides it again.
The example shows a password field with that button at its end.

<Example name="forms/text-input/password" />

## More options

| Method | What it does |
| --- | --- |
| `prefixIcon()` | Places an icon at the start of the input. |
| `suffixIcon()` | Places an icon at the end of the input. |
