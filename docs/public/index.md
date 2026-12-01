---
title: Sylament
description: Filament's components, ported to Symfony.
---

Sylament brings Filament's forms, layouts, tables, actions and panels to Symfony applications.
You configure a component in PHP, as you would in Filament, and Sylament renders it with Twig and keeps it live with Symfony UX Live Components.

Every preview in these pages is rendered by Sylament from the code shown beneath it.
The previews run against a live Sylament backend, so what needs a round-trip to the server works in them as it does in an application: opening an action's modal and confirming it, for one, and the notification the action sends appears in the corner of the page.
A preview holds no data of its own, so where the code shown would save or delete a record, the preview changes nothing, and the page says what the code does in an application.

## Start with a component

- [Text input](forms/text-input.md): a single-line field for text, email addresses and passwords.
- [Layout](schemas/layout.md): sections and tabs that group the fields of a form.
- [Table columns](tables/columns.md): a table of records with text columns, badges and formatted prices.
- [Modals](actions/modals.md): an action that asks for confirmation before it runs.
- [Pages](panels/pages.md): a page of your own inside a panel, with its place in the sidebar.
