---
title: Introduction
description: Forms, tables, actions and admin panels for Symfony, described in PHP.
---

Sylament is a server-driven UI framework for Symfony.
You describe forms, tables, actions and admin panels as PHP objects.
Sylament renders them with Twig and keeps them live with Symfony UX Live Components.

To add it to an application, read [Installation](getting-started/installation.md).
To build a first form, follow the [Quickstart](getting-started/quickstart.md).
If you have used Filament, [Coming from Filament](getting-started/coming-from-filament.md) lists what carries over, what Symfony provides instead and the names that differ.

## How Sylament works

A screen is a tree of PHP objects that you configure with fluent methods.
A form holds its fields, a table its columns, and an action the modal it opens.

Each object renders through a [Twig](https://twig.symfony.com/) template, so the browser receives HTML that your server built.

The objects live inside a [Live Component](https://symfony.com/bundles/ux-live-component/current/index.html), which keeps their state between requests.
When the user types into a live field, sorts a table or clicks an action, the browser sends a request to that component.
Your server runs the change, and the page updates with the new HTML.
A live field is a field with `live()` set, which sends its value as the user changes it, as [Reactive fields](forms/reactive-fields.md) explains.

Validation therefore runs on your server, through Symfony's [Validator](https://symfony.com/doc/current/validation.html), and an action's code runs there as well.

What must happen in the browser alone, such as opening a dropdown or previewing an upload, is a [Stimulus](https://stimulus.hotwired.dev/) controller, which [StimulusBundle](https://symfony.com/bundles/StimulusBundle) registers.
The JavaScript and stylesheets reach the browser through [AssetMapper](https://symfony.com/doc/current/frontend/asset_mapper.html).

Forms and tables work with [Doctrine ORM](https://www.doctrine-project.org/projects/doctrine-orm/en/current/index.html) entities: a table queries them, and a form reads an entity's properties and writes them back.

## Using Sylament with or without a panel

A panel is a complete admin area, with a sidebar, a top bar and pages of your own.
Its resources list, create and edit your entities.
It serves its pages under its own path, such as `/admin`, and you configure it in one PHP class, its panel provider, as [Panel](panels/panel.md) explains.

Choose a panel for a back office or an internal tool, where the panel's layout and navigation are what the screens need.
[Installation](getting-started/installation.md#installing-sylament-with-a-panel) shows how to install one.

Without a panel, Sylament's forms, tables and actions render in your own templates and Live Components.
Your application then keeps its own layout, routing and security, and Sylament adds only the components you place.

Choose it for a form or a table that belongs to one of your own pages, such as a contact form or an account page.
[Installation](getting-started/installation.md#installing-sylament-without-a-panel) shows how to install Sylament without one.

One application can have both: a panel for its staff, and forms of its own on its public pages.

## When to use Sylament

Sylament fits an application whose screens are mostly forms, tables and actions over Doctrine entities, built by a team that prefers PHP.
Each screen is PHP configuration on your server, beside the entities and the constraints it works with.

Every change to a screen's state is a request to your server, so the design fits less where a screen must react without one.
A drawing canvas, a screen that works offline, or a document that several users edit at once needs a JavaScript application in the browser.

A user on a slow connection also waits for each round trip, where a JavaScript application answers at once.

## Packages

Sylament is split into packages, each one a Symfony bundle that Composer installs.

- [Panels](panels/index.md) (`sylament/panels`): admin areas with navigation, pages of your own and resources over your entities.
- [Forms](forms/index.md) (`sylament/forms`): fields that collect and validate what the user enters, from text inputs and selects to file uploads.
- [Tables](tables/index.md) (`sylament/tables`): tables of records with columns, sorting, searching, filters and pagination, and columns of your own.
- Infolists (`sylament/infolists`): entries that show the values of a record under their labels in any schema, with nothing to edit, and entries of your own.
- [Schemas](schemas/index.md) (`sylament/schemas`): the components that arrange fields and content in sections, tabs, steps and grids, and schema components of your own.
- [Actions](actions/index.md) (`sylament/actions`): buttons that run your code on your server, with a confirmation or a form in a modal, and prebuilt actions.
- Notifications (`sylament/notifications`): short messages in a corner of the page, such as the one an action sends when it is done, starting with [Notification](notifications/notification.md).
- Support (`sylament/support`): what every package shares, such as the values a closure receives, enums, text, global settings and Twig components, starting with [Utility injection](support/utility-injection.md).

These guides cross the packages:

- Live Components, starting with [Rendering a schema in a Live Component](live-components/schemas.md): forms, tables and actions in your own Live Component, without a panel.
- Styling, starting with [Colors](styling/colors.md): the colors, icons, themes and dark mode of every component, for the whole application or for one panel.
- Customization, starting with [CSS classes and tokens](customization/css.md): changing what Sylament draws with your own CSS, texts, templates, render hooks, components, controllers and color policies.
