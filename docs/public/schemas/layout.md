---
title: Layout
description: Group a form's fields in sections and tabs.
---

Layout components hold other components.
Pass the components a layout holds to its `components()` method.

## Sections

A `Section` frames its components under a heading.
Give the heading to `Section::make()`, and add a line of explanation with `description()`.

<Example name="schemas/layout/section" />

`columns(2)` lays the section's components out in two columns once the viewport reaches the `lg` breakpoint.

`collapsible()` lets the reader fold the section away by its heading, and `collapsed()` starts it folded.
Try it in the preview: folding happens in the browser, with no request to your server.

## Tabs

`Tabs` shows one group of components at a time.
Each group is a `Tab`, created with the label of its button and listed in `tabs()`.

<Example name="schemas/layout/tabs" />

A tab can show an `icon()` and a `badge()` beside its label.
Switching tabs happens in the browser, with no request to your server.

The fields in these examples are [text inputs](../forms/text-input.md).
