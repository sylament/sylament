---
title: Fused group
description: Fuse several fields into one bordered box under one label.
---

`FusedGroup` is a form component that fuses several fields into one bordered box under a single label, and the forms package (`sylament/forms`) provides it.

Create one with `FusedGroup::make()` and the list of fields it fuses.

The group draws one label, one line of helper text and one list of validation messages for all its fields.

Each fused field draws only its input, and screen readers announce its label, so give each a placeholder that tells the user what it holds.

`columns()` sets the number of columns, as [Layout](../schemas/layout.md#setting-the-columns-per-breakpoint) explains.
The example fuses a city input and a country select into one box, side by side in two columns at every viewport width.

<Example name="forms/fused-group/simple" />

The group shows an asterisk after its label while a fused field is required or marked as required.
[Validation](validation.md#requiring-a-value) explains both, and `markAsRequired()` on the group itself shows the asterisk as well.

The group lists the messages of the first fused field that has any, as one list for the whole box.

The example labels the group "Delivery address" and requires both fields.
The label shows an asterisk from the start, and submitting the preview empty shows one message beneath the box, the city field's.
Submit it filled, and your code receives `city` and `country`.

<Example name="forms/fused-group/required" submit />

A resource's create and edit pages draw a `<form>` element, so the browser stops the submit of an empty required input there.
The preview has no `<form>` element, so its submit reaches your server.

`extraAttributes()` and `extraFieldWrapperAttributes()` add attributes to the element that wraps the group, as [Field features](fields.md#adding-attributes-to-a-field) explains.

> [!WARNING]
> A `Checkbox` or a `Toggle` in a group shows no control while its label is stacked, and nothing reports it.
> Both draw their control inside their label while `inline()` is on, which is the default, and a fused field draws no visible label.
> An [inline label](fields.md#placing-the-label-beside-the-field) switches `inline()` off, so the control shows.

## Labeling the group

`label()` sets the heading the group shows above its box, as [Field features](fields.md#labeling-a-field) explains for a field.
A group has no name to take a label from, so it shows none until you call `label()`.
The group links its label to the box for screen readers only when the group has an id, which `key()` or `id()` sets.
The example shows a group labeled "Delivery address" and keyed `delivery_address`.

<Example name="forms/fused-group/label" />

`hiddenLabel()` hides the group's label as it hides a field's, and screen readers still announce it while the group has an id.
The example hides the label of the same group, so the user reads the placeholders alone.

<Example name="forms/fused-group/hidden-label" />

## Adding helper text to the group

`helperText()` places a line of help beneath the group's box, as [Field features](fields.md#adding-helper-text) explains for a field.
Screen readers announce the line with the group only when the group has an id, set by `key()` or `id()`.
`helperText()` fills the slot `belowContent()` fills, so the later of the two calls replaces the other.
The example shows a delivery group with a line that names where the shop delivers.

<Example name="forms/fused-group/helper-text" />

## Adding content around the group

A group has a slot for content before, after, above and below its label, and the same four around its box.

`aboveLabel()`, `belowLabel()`, `beforeLabel()` and `afterLabel()` fill the slots around the label, and `aboveContent()`, `belowContent()`, `beforeContent()` and `afterContent()` the slots around the box.
Each also takes a schema component or an action in place of text, and a field placed in a slot draws only its input.
A second call to a slot replaces its content.
The example shows a line of help beneath the label and the text "EU only" after the box.

<Example name="forms/fused-group/content" />

`aboveErrorMessage()` and `belowErrorMessage()` fill the slots around the group's validation messages, and show their content only while a fused field has a message.
Submit the preview with "1234" as the postcode.
The group shows its message and, beneath it, a line on what a postcode looks like.
Submit it with "81101", and your code receives `postcode` and `city`.

<Example name="forms/fused-group/error-content" submit />
