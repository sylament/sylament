---
title: Text input
description: A single-line field for text, email addresses, URLs and passwords.
component: Sylament\Forms\Components\TextInput
---

`TextInput` is a single-line form field for text, email addresses, URLs, phone numbers and passwords, and the forms package (`sylament/forms`) provides it.
Create one with `TextInput::make()` and the name of the state it holds.
The example shows a required full-name field with a placeholder, and an email field with an envelope icon and a line of help beneath it.

<Example name="forms/text-input/simple" />

## Choosing the kind of input

`email()`, `url()`, `tel()`, `numeric()` and `integer()` set the input's type, so the browser offers a fitting keyboard.
Each also adds the matching validation constraint, which your server checks.
Submitting the preview with "ada" as the email shows a message beneath the field, and the quantity field shows the arrows of a number input.

<Example name="forms/text-input/kinds" submit />

In an application, the browser checks the address first and stops the submit of "ada" before it reaches your server.

## Hiding a password

`password()` hides what the user types.
`revealable()` adds a button that shows the password and hides it again.
The example shows a password field with that button at its end.

<Example name="forms/text-input/password" />
