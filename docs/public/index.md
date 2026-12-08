---
title: Introduction
description: Forms, tables, actions and admin panels for Symfony, described in PHP.
---

Sylament is a server-driven UI framework for Symfony.
You describe a screen as PHP objects (a form and its fields, a table and its columns, an action and its modal), and Sylament renders it with Twig and keeps it live with Symfony UX Live Components.
Sylament is still under active development: until 1.0, any API may change between releases.

Every preview is rendered by Sylament from the code shown beneath it.
The previews run against a live Sylament backend, so anything that needs the server works in them as in an application.
For example, you can open an action's modal and confirm it, and the notification the action sends appears in the corner of the page.
A preview holds no data of its own, so where the code would save or delete a record, the preview changes nothing.
Its page then says what the code does in an application.

Read [Installation](getting-started/installation.md) to add Sylament to an application.
If you know Filament, read [Coming from Filament](getting-started/coming-from-filament.md).

## Components and guides

- [Forms](forms/index.md): the fields of a form, and where a form lives in a panel.
- [Field features](forms/fields.md): the label, helper text, default value and other features form fields share.
- [Text input](forms/text-input.md): a single-line field for text, email addresses and passwords.
- [Select](forms/select.md): a field for choosing one or several options from a list.
- [Textarea](forms/textarea.md): a multi-line field for longer text such as messages and notes.
- [Validation](forms/validation.md): the constraints a field checks, such as a required value or a length.
- [Layout](schemas/layout.md): sections and tabs that group the fields of a form.
- [Table columns](tables/columns.md): a table of records with text columns, badges and formatted prices.
- [Modals](actions/modals.md): an action that asks for confirmation before it runs.
- [Pages](panels/pages.md): a page of your own inside a panel, with its place in the sidebar.
- [Colors](styling/colors.md): the palettes components paint with, for the whole application or for one panel.
