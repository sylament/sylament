---
title: Forms
description: Fields that collect and validate what the user enters, in panel pages and action modals.
---

The forms package (`sylament/forms`) provides the fields of a form, such as text inputs, selects, checkboxes, date pickers and file uploads.
Create a field with its class's `make()` method and the name of the value it holds, then configure it with chained methods.
A field is a schema component: it sits in a schema, the list of components a form renders, beside the sections and tabs of [Layout](../schemas/layout.md).
The example shows a contact form as an application builds it, in a section of two columns with an icon beside its heading.
Its fields are [text inputs](text-input.md) for the name, email address and company, a [select](select.md) for the topic and a [textarea](textarea.md) for the message.
Submitting it empty shows an error beneath each required field.
Fill it in and submit, and your code receives one array that holds each field's value under its name.

<Example name="forms/index/contact" submit />

## Where a form lives

A form can live on a resource's create and edit pages or in an action's modal.
Both are parts of a panel, the admin area of your application.
A resource is the set of panel pages that list, create and edit one Doctrine entity.
Its `form()` method returns the fields of the create and edit pages, which validate the submitted values and save them to the entity.
An action's `schema()` method places fields in its modal, and its `action()` closure receives the validated values.
Each field turns the rules its methods set, such as `required()` or `email()`, into constraints of Symfony's validator, which [Validation](validation.md) explains.
The form shows each violation beneath its field.

## Fields

The fields of the forms package, and the features and constraints they share, have these pages:

- [Field features](fields.md): the label, helper text, default value and other features fields share.
- [Text input](text-input.md): a single-line field for text, email addresses, URLs and passwords.
- [Select](select.md): a field for choosing one or several options from a list.
- [Textarea](textarea.md): a multi-line field for longer text such as messages and notes.
- [Validation](validation.md): the constraints a field checks, such as a required value or a length.
