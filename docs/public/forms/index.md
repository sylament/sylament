---
title: Forms
description: Fields that collect and validate what the user enters, in a panel, an action's modal or a Live Component of your own.
---

The forms package (`sylament/forms`) lets you build forms that collect and validate what the user enters.
Its fields range from text inputs and selects to file uploads and repeaters.

Create a field with its class's `make()` method and the name of the value it holds, then configure it with chained methods.

A field is a schema component: it sits in a schema, the list of components a form renders, beside the sections, tabs and other components of [Schemas](../schemas/index.md).

The example shows a contact form as an application builds it, in a section of two columns with an icon beside its heading.
Its fields are text inputs for the name, email address and company, a select for the topic and a textarea for the message.
Submitting it empty shows an error beneath each required field.
Fill it in and submit, and your code receives one array that holds each field's value under its name.

<Example name="forms/index/contact" submit />

## Where a form lives

A form lives in a Live Component, which keeps the fields' values between requests and checks their constraints on submit.
Sylament provides four places for one:

- the create and edit pages of a resource, the panel pages that list, create and edit one Doctrine entity;
- a page of your own in a panel, as [Pages](../panels/pages.md#adding-a-form-to-the-page) shows;
- an action's modal, as [Modals](../actions/modals.md#adding-a-form-to-the-modal) shows;
- a Live Component of your own, outside a panel, as [Rendering a schema in a Live Component](../live-components/schemas.md) shows.

## Pages of the forms package

- [Validation](validation.md): the constraints a field checks, such as a required value or a length.
- [Reactive fields](reactive-fields.md): fields that send their value as the user changes it, and the code that runs when they do.
- [Field lifecycle](field-lifecycle.md): where a field's state is filled, changed and handed to your code.
- [Saving relationships](saving-relationships.md): fields that write into the records related to the one a form edits.
- [Field features](fields.md): the label, helper text, default value and other features fields share.
- [Text input](text-input.md): a single-line field for text, email addresses, numbers and passwords.
- [Select](select.md): a field for choosing one or several options from a list.
- [Checkbox](checkbox.md): a field the user checks to say yes.
- [Toggle](toggle.md): a switch the user turns on or off.
- [Textarea](textarea.md): a multi-line field for longer text such as messages and notes.
- [Date-time picker](date-time-picker.md): fields for picking a date, a time, or both.
- [Radio](radio.md): a field for choosing one option from a list of radio buttons.
- [Checkbox list](checkbox-list.md): a field for choosing several options from a list of checkboxes.
- [File upload](file-upload.md): a field for uploading files and images to a storage.
- [Repeater](repeater.md): a field that repeats a group of fields as a list of items.
- [Tags input](tags-input.md): a field for entering a list of tags.
- [Toggle buttons](toggle-buttons.md): a field for choosing one or several options by clicking buttons.
- [Key-value](key-value.md): a field for editing a map of keys and values.
- [Hidden](hidden.md): a field that holds a value without showing it.
- [Fused group](fused-group.md): several fields fused into one bordered box under one label.
- [Custom fields](custom-fields.md): a form field of your own, a class and a Twig template.
- [Testing](testing.md): PHPUnit tests that fill a form and assert its state and its validation errors.
