---
title: Sylament
description: Filament's components, ported to Symfony.
---

Sylament brings Filament's forms, layouts, tables, actions and panels to Symfony applications.
You configure a component in PHP, as you would in Filament, and Sylament renders it with Twig and keeps it live with Symfony UX Live Components.

Every preview in these pages is rendered by Sylament from the code shown beneath it.
The previews are static copies of that output: what happens in the browser alone, such as revealing a password, collapsing a section or switching tabs, works in them, while anything that needs a round-trip to your server, such as validation, sorting or saving, works only in a running application.
Opening an action's modal is one of those round-trips: a preview can show a modal already open, and the reader can dismiss it, but cannot open it again.

## Start with a component

- [Text input](forms/text-input.md): a single-line field for text, email addresses and passwords.
- [Layout](schemas/layout.md): sections and tabs that group the fields of a form.
- [Table columns](tables/columns.md): a table of records with text columns, badges and formatted prices.
- [Modals](actions/modals.md): an action that asks for confirmation before it runs.
- [Pages](panels/pages.md): a page of your own inside a panel, with its place in the sidebar.
