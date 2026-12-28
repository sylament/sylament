---
title: Text input
description: A single-line field for text, email addresses, numbers and passwords.
component: Sylament\Forms\Components\TextInput
---

`TextInput` is a single-line form field for text, email addresses, URLs, phone numbers, numbers and passwords, and the forms package (`sylament/forms`) provides it.

Create one with `TextInput::make()` and the name of the state it holds.

The example shows a name field: the label "Name", taken from the field's name, above a single-line input.

<Example name="forms/text-input/simple" />

## Choosing the kind of input

`email()`, `url()`, `tel()`, `numeric()` and `integer()` set the input's type, so the browser offers a fitting keyboard.
Each also adds the matching validation constraint, which your server checks.
`email()` and `url()` add Symfony's `Email` and `Url` constraints.
`email()` also refuses an address with a dot first, last or doubled before the `@`, such as `ada..l@example.com`, because Symfony's mailer cannot send to it.
`url()` accepts a value with an `http` or `https` scheme and a domain with a top-level domain, so `example.com` shows a message.
`numeric()` adds a check for a number, and `integer()` a check for an optional sign followed by digits.

The example shows an email field, a quantity field and a website field.
Submit `ada` as the email, `1.5` as the quantity and `example.com` as the website, and the preview shows a validation message beneath each field.

<Example name="forms/text-input/kinds" submit />

Inside a `<form>`, such as a panel's, the browser checks each value first and stops an invalid submit before it reaches your server.

`numeric()` makes the input a number input that accepts decimals, and `integer()` makes it step by 1.

The example shows a price field as a number input.

<Example name="forms/text-input/numeric" />

`tel()` makes the input a telephone input and checks the value against a pattern.
The default pattern allows a leading `+`, digits, spaces, dashes, dots, slashes and parentheses around the first digits, as in `+421 2 1234 5678`.
`telRegex()` replaces the pattern.

The example accepts only a Slovak number written as `+421` and nine digits.
Submit `+421 900 123 456` as the phone, and the field shows a validation message because of the spaces.

<Example name="forms/text-input/tel" submit />

`type()` sets the input's `type` attribute to the value you give, and wins over the type that `email()`, `url()`, `tel()`, `numeric()`, `integer()` and `password()` set.

The example shows a color input, which draws a swatch the user clicks to pick a color.

<Example name="forms/text-input/type" />

| Method | What it does |
| --- | --- |
| `autocapitalize()` | Sets the `autocapitalize` attribute that on-screen keyboards read: `true` writes `on`, `false` writes `off`, and a string such as `'words'` is written as it is |

## Hiding a password

`password()` makes the input a password input, which hides what the user types.

On a form that edits a record, a `password()` field starts empty, so the stored password never reaches the browser.
Leaving the field blank keeps the stored password.

`revealable()` adds a button at the end of the input that shows the password and, once shown, a button that hides it again.
On a field that is not a `password()`, `revealable()` throws a `LogicException` when the field renders.

The example shows a password field with that button at its end.

<Example name="forms/text-input/password" />

## Checking the current password

`currentPassword()` checks the value against the password of the signed-in user, through Symfony's [`UserPassword` constraint](https://symfony.com/doc/current/reference/constraints/UserPassword.html).

It needs `symfony/security-bundle` and a configured firewall, as [Symfony's security documentation](https://symfony.com/doc/current/security.html) describes.
Without that package, validating the field throws a `LogicException` that names it.

Only a submit checks the password, so a message about a wrong one disappears at the next live update of the form.
A user who guesses must submit each guess, where a rate limit can count it.

The example asks for the signed-in user's current password, and any other value shows a validation message.

<Example name="forms/text-input/current-password" no-preview />

The example has no preview, since the documentation site has no signed-in user.

## Copying the value

`copyable()` adds a button at the end of the input that copies the input's current value to the clipboard.
Copying needs a page served over HTTPS or from `localhost`, and the button does nothing on any other page.

After a copy the field shows the message "Copied" for 2000 milliseconds.

The example shows a key field that starts with a key `default()` seeds for the preview.
Its button copies the key and shows "Key copied" for 1.5 seconds, because the example passes `copyMessage:` and `copyMessageDuration:`, in milliseconds.

<Example name="forms/text-input/copyable" />

