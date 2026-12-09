---
title: Forms
description: Fields that collect and validate what the user enters, in a panel, an action's modal or a Live Component of your own.
---

The forms package (`sylament/forms`) provides fields that collect and validate what the user enters, from text inputs and selects to file uploads.
Create a field with its class's `make()` method and the name of the value it holds, then configure it with chained methods.
A field is a schema component: it sits in a schema, the list of components a form renders, beside the sections and tabs of [Layout](../schemas/layout.md).
The example shows a contact form as an application builds it, in a section of two columns with an icon beside its heading.
Its fields are [text inputs](text-input.md) for the name, email address and company, a [select](select.md) for the topic and a [textarea](textarea.md) for the message.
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
- [Field features](fields.md): the label, helper text, default value and other features fields share.
- [Text input](text-input.md): a single-line field for text, email addresses, URLs and passwords.
- [Select](select.md): a field for choosing one or several options from a list.
- [Textarea](textarea.md): a multi-line field for longer text such as messages and notes.
