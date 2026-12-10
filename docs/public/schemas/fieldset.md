---
title: Fieldset
description: Frame a schema's components in a bordered fieldset under a legend, with a required mark, a hidden legend and no container.
---

`Fieldset` is a schema component of the schemas package (`sylament/schemas`) that groups components in a bordered box under a legend.
The [Fieldset](../support/fieldset.md) Twig component draws it.

Create one with `Fieldset::make()` and the text of its legend, and list the components inside it with `components()`.
`label()` sets the same legend after you create the fieldset.
A fieldset lays its components out in two columns from the `lg` breakpoint and in one column below it.
The example draws a Shipping address fieldset around two fields, side by side from the `lg` breakpoint.

<Example name="schemas/fieldset/simple" />

The preview shows two columns once your browser window reaches the `lg` breakpoint.

[Layout](layout.md) explains `columns()`, which changes the columns of the components inside a fieldset.

A fieldset with no label, or a blank one, draws no legend.
The legend names the group for screen readers.

`statePath()` nests the state of the fields inside a fieldset under a key, as [Field lifecycle](../forms/field-lifecycle.md#nesting-the-state-under-a-key) explains.
[Saving relationships](../forms/saving-relationships.md#saving-a-related-record-through-a-group) explains `relationship()`, which saves those fields into a related record.
[Component features](components.md) explains the names every schema component has, such as `hidden()`, `disabled()`, `record()` and `extraAttributes()`.

## Marking the fieldset as required

`markAsRequired()` draws an asterisk at the end of the legend.
The example draws a Shipping address fieldset whose legend ends in an asterisk.

<Example name="schemas/fieldset/required" />

The asterisk is only a mark, and it adds no constraint to the fields inside.
A fieldset never takes it from its fields, so a required field inside leaves the legend plain.
A fieldset with no label draws no asterisk, since it has no legend.
[Validation](../forms/validation.md#requiring-a-value) explains a field's own `required()`.

## Hiding the label

`hiddenLabel()` hides the legend on the screen and keeps it for screen readers.
The example draws the Shipping address fieldset with no visible legend.

<Example name="schemas/fieldset/hidden-label" />

| Method | What it does |
| --- | --- |
| `translateLabel()` | Takes a string label as a translation key of the `messages` domain, as [Text](../support/text.md#translating-a-text) explains |

## Removing the container

`contained()` sets whether the fieldset has a border and padding, which it has by default.
`contained(false)` drops both, and keeps the legend and the space above the components.
The example draws the Shipping address fieldset with no border.

<Example name="schemas/fieldset/contained" />
