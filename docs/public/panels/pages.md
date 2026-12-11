---
title: Pages
description: Add a page of your own to a panel.
---

A page is a screen of a panel, and the panels package (`sylament/panels`) provides its base class, `Sylament\Panels\Pages\Page`.

A panel is the frame of an admin area: a sidebar of pages, a top bar and the page the user is on.

Create a page of your own as a class that extends `Page`.
The example shows a page titled "Team notes", with a line under its heading and a section of two notes.

<Example name="panels/pages/notes" />

The preview is only as wide as the docs column, so the panel shows its mobile layout.
Its sidebar starts hidden and opens through its toggle.

## Declaring the page class

Mark the class with `#[AsLiveComponent]`, with no arguments: the panel names the live component itself.

The example declares it in the `App\Sylament\Pages` namespace.

## Titling the page

`$title` sets the page's title, shown as its heading and in the browser's tab.
`$subheading` adds a line under the heading.

Override `getTitle()` or `getSubheading()` instead for a value your page computes when it renders.

The sidebar reads `$title` from a static method that never sees the page.
A page that overrides `getTitle()` therefore also sets `$navigationLabel`, or overrides `getNavigationLabel()`.

## Listing the page in the sidebar

A panel lists a page in its sidebar once its provider passes the class to `pages()`: `$panel->pages([Notes::class])`.

`$navigationIcon` sets the icon beside the page's entry, and an override of the static `getNavigationIcon()` returns one your code chooses.

The entry's label is the page's title unless you set `$navigationLabel`.
For a translated label, override the static `getNavigationLabel()` and return the label through Symfony's `t()`, which makes one of Symfony's [translatable objects](https://symfony.com/doc/current/translation.html#translatable-objects).

## Filling the page

`content()` receives the page's schema and returns it with the components the page shows.

The example's schema holds a [Section](../schemas/section.md) of [Text](../schemas/text.md) components; form fields and actions fit there as well.

`getHeaderActions()` returns the actions in the page's header, such as one that asks for confirmation as [Modals](../actions/modals.md) shows.

## Adding a form to the page

Form fields in `content()` make the page a form.
`statePath('data')` keeps their values in the page's `$data` property, which must be writable, because the browser writes into it each value the user types.

`mount()` fills the schema once with `getSchema('content')->fill()`, which gives `$data` a key for each field and applies their defaults.

A header action reads the values with `$this->getSchema('content')->getState()`.
The call checks the fields' constraints, shows each violation beneath its field, and returns the values when they pass.

`successNotificationTitle()` titles the notification the action sends once its closure returns, as [Action features](../actions/actions.md#sending-a-success-notification) explains.
The example shows a "Settings" page with two fields, whose "Save" button stores their values and shows a "Settings saved" notification.

<Example name="panels/pages/settings" />

In the preview, `SiteSettings` stores nothing beyond the request that saves the values.
