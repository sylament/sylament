---
title: Grid
description: Lay a schema's components out in equal columns, with no frame around them.
---

`Grid` is a schema component of the schemas package (`sylament/schemas`) that lays the components inside it out in equal columns.
It draws no card, border or heading around them.

Create one with `Grid::make()` and its number of columns, and list the components inside it with `components()`.
The example lays a city, a region and a postcode out in three columns from the `lg` breakpoint.

<Example name="schemas/grid/simple" />

The preview shows the three columns once your browser window reaches the `lg` breakpoint.

`Grid::make()` with no argument has two columns from the `lg` breakpoint and one column below it.
`Grid::make(null)` has one column at every width.
Its argument is the one `columns()` takes, so an array sets the columns per breakpoint, as [Layout](layout.md#setting-the-columns-per-breakpoint) explains.

A `Grid` takes one cell of the grid around it, and `columnSpanFull()` makes it span the whole row, as [Layout](layout.md#spanning-several-columns) explains.

Pick a `Grid` for components that share equal columns.
A [Group](group.md) stacks its components in one column unless it sets `columns()`.
A [Flex](flex.md) places its components side by side in one row.

[Field lifecycle](../forms/field-lifecycle.md#nesting-the-state-under-a-key) explains `statePath()`, which nests the state of the fields inside a grid under a key.
[Saving relationships](../forms/saving-relationships.md#saving-a-related-record-through-a-group) explains `relationship()`, which saves those fields into a related record.
[Component features](components.md) explains the names every schema component has, such as `hidden()`, `disabled()`, `record()` and `extraAttributes()`.
