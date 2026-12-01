---
title: Text input
description: A single-line field for text, email addresses, URLs and passwords.
---

`TextInput` is the field you reach for most often.
Create one with `TextInput::make()` and the name of the state it holds.

<Example name="forms/text-input/simple" />

## Label, placeholder and helper text

Without a `label()`, the field shows its name in a readable form: `email` is labelled "Email".
`placeholder()` shows a hint inside the empty field, and `helperText()` a line of help beneath it.

`prefixIcon()` places an icon at the start of the input; `suffixIcon()` places one at the end.

## Kinds of input

`email()`, `url()`, `tel()`, `numeric()` and `integer()` set the input's type, so the browser offers a fitting keyboard, and each adds the matching validation constraint.

## Validation

`required()` marks the label with an asterisk and rejects an empty value.
`maxLength()` and `minLength()` limit the length of the text, and the browser receives the matching `maxlength` and `minlength` attributes.
The constraints are checked on your server when the form is validated.
Submit the preview below empty, or with fewer than three characters, and the message appears beneath the field.

<Example name="forms/text-input/validated" submit />

## Passwords

`password()` hides what is typed.
Add `revealable()` and the field gets a button that shows the password and hides it again.

<Example name="forms/text-input/password" />

To lay several fields out together, put them in a [section or tabs](../schemas/layout.md).
