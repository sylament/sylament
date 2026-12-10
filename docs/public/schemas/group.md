---
title: Group
description: Keep several components together in one cell of the grid around them, with no frame.
---

`Group` is a schema component of the schemas package (`sylament/schemas`) that keeps components together in one cell of the grid around it.

Create one with `Group::make()` and the components it holds, which `components()` also sets.
A group has no label, and draws no border or heading around its components.
It sets no columns of its own, so the components inside it stack in one column at every width.
The example puts the name fields in one group and the contact fields in another, in a two-column grid.
Each group fills one cell, and its fields stack.

<Example name="schemas/group/simple" />

The preview shows the two columns once your browser window reaches the `lg` breakpoint.

`columns()` gives a group columns of its own, and it then lays its components out as a [Grid](grid.md) does.
[Layout](layout.md) explains `columns()`.
[Component features](components.md) explains the names every schema component has, such as `hidden()`, `disabled()`, `record()` and `extraAttributes()`.

[Field lifecycle](../forms/field-lifecycle.md#nesting-the-state-under-a-key) explains `statePath()`, which nests the state of the fields inside a group under a key.
[Saving relationships](../forms/saving-relationships.md#saving-no-related-record-when-its-fields-are-blank) explains `nullWhenBlank()`, which makes `getData()` write `null` to that key's property while every field inside is blank.
[Saving relationships](../forms/saving-relationships.md#saving-a-related-record-through-a-group) explains `relationship()`, which saves the fields inside a group into a related record.
