---
title: Global settings
description: Configure every component of a class once, for the whole application.
---

A global setting configures every component of a class at once, through the class's static `configureUsing()` method, which the support package (`sylament/support`) gives every component.

Call `configureUsing()` in a service of your application that implements `ConfiguresDefaults`, from its `configureDefaults()` method.
Sylament runs that method once each time the kernel boots, before any request, so the setting holds for every request the kernel then handles.
The example gives every text input of the application a maximum length of 255 characters.

<Example name="support/global-settings/defaults" no-preview />

Symfony's autoconfiguration tags the service, because it implements `ConfiguresDefaults`, and Sylament runs every service with that tag.
Several such services run from the highest priority to the lowest, which `#[AsTaggedItem(priority: …)]` on the class sets, as [Service Tags](https://symfony.com/doc/current/service_container/tags.html#tagged-services-with-priority) describes.

A setting runs when a component is made, before the calls your code chains after `make()`.
A call in your code therefore wins over any global setting.

Never call `configureUsing()` while a request is handled outside a panel's `bootUsing()`, such as in a controller.
A worker process would otherwise add the setting again on every request.

Pass `configureUsing()` a closure as `during:`, and the setting applies only while that closure runs, and `configureUsing()` returns the closure's result.
Without `during:`, `configureUsing()` returns a closure that removes the setting when you call it.

## Configuring a class and its subclasses

`configureUsing()` on a class also configures every class that extends it, such as `Column::configureUsing()` for every column of every table.
The example lets the user hide every column of every table, with the `toggleable()` that [Column features](../tables/columns.md#letting-the-user-toggle-a-column) explains.

<Example name="support/global-settings/subclasses" no-preview />

A parent class's settings run before the defaults a subclass sets itself and before the subclass's own settings, so what the subclass sets wins.

Pass `isImportant: true`, and the setting runs after every setting made without it, so it wins over what the subclass sets.

## Configuring components for one panel

A `configureUsing()` called in a panel's `bootUsing()` closure, which [Panel](../panels/panel.md#running-code-when-the-panel-boots) explains, applies to every component built for that panel's request, and to that request only.
The tables of every other panel keep their page sizes.
The example gives the tables of the reports panel the page sizes 50 and 100, with the `paginationPageOptions()` that [Records](../tables/records.md#paginating-the-records) explains.

<Example name="support/global-settings/panel" no-preview />
