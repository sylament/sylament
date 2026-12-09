---
title: Layout
description: Group a form's fields in sections and tabs.
---

Layout components group the fields and other components of a schema, and the schemas package (`sylament/schemas`) provides them.

A schema is the list of components that a form or a page renders.

Pass the components a layout holds to its `components()` method.

## Grouping fields in a section

A `Section` frames its components under a heading.

Give the heading to `Section::make()`, and add a line of explanation with `description()`.

`columns(2)` lays the section's components out in two columns once the viewport reaches the `lg` breakpoint.

`collapsible()` lets the user fold the section away by its heading.

The example shows a "Shipping address" section of four fields in two columns, which folds when you click its heading.

<Example name="schemas/layout/section" />

`collapsed()` starts the section folded.

Folding happens in the browser, with no request to your server.

## Splitting fields into tabs

`Tabs` shows one group of components at a time.

Each group is a `Tab`, created with the label of its button and listed in `tabs()`.

A tab can show an `icon()` and a `badge()` beside its label.

Switching tabs happens in the browser, with no request to your server.

The example shows a "Profile" tab with a user icon and a "Security" tab with a "New" badge, each holding its own fields.

<Example name="schemas/layout/tabs" />
