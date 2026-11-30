---
title: Pages
description: Add a page of your own to a panel.
---

A panel is the frame of an admin area: a sidebar of pages, a top bar and the page you are on.
A page of your own is a class that extends `Sylament\Panels\Pages\Page`.

<Example name="panels/pages/notes" />

## The class

Mark the class with `#[AsLiveComponent]`, with no arguments: the panel names the live component itself.
The example declares it in the `App\Panels\Pages` namespace.

## Title and navigation

`$title` is the page's title, shown as its heading and in the browser's tab.
`$subheading` adds a line under the heading.

A page appears in the panel's sidebar once the panel names it: `$panel->pages([Notes::class])`.
`$navigationIcon` sets the icon beside its entry, and the entry's label is the page's title unless you set `$navigationLabel`.

## Content

`content()` receives the page's schema and returns it with the components the page shows.
Here it holds a [section](../schemas/layout.md) of text; form fields and actions fit there as well.

Actions in the page's header come from `getHeaderActions()`; see [modals](../actions/modals.md) for an action that asks before it runs.
